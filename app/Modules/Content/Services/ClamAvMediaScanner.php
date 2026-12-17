<?php

declare(strict_types=1);

namespace App\Modules\Content\Services;

use App\Support\Audit\AuditLogger;
use Closure;

/**
 * Antivirus through a ClamAV daemon (clamd), using its INSTREAM protocol over a unix or TCP socket. No extra
 * packages: the bytes are streamed in length-prefixed chunks and the verdict is read back.
 *
 * Order: the structural check runs first (cheap, rejects mislabelled files), then the antivirus.
 * FAIL CLOSED: if clamd cannot be reached or answers with an error, {@see MediaScanUnavailable} is thrown and
 * the file is NOT stored. A file is never waved through because the scanner was down.
 */
final class ClamAvMediaScanner implements MediaScanner
{
    private const CHUNK = 65536;

    /** @param  Closure(): mixed  $connect  returns a connected stream (or false); injectable for tests */
    public function __construct(
        private readonly StructuralMediaScanner $structural,
        private readonly AuditLogger $audit,
        private readonly Closure $connect,
    ) {}

    public static function forAddress(string $address, int $timeoutSeconds, StructuralMediaScanner $structural, AuditLogger $audit): self
    {
        return new self($structural, $audit, static function () use ($address, $timeoutSeconds) {
            $stream = @stream_socket_client($address, $errno, $errstr, $timeoutSeconds);

            if ($stream !== false) {
                stream_set_timeout($stream, $timeoutSeconds);
            }

            return $stream;
        });
    }

    public function isClean(string $bytes, string $kind, string $mime): bool
    {
        if (! $this->structural->isClean($bytes, $kind, $mime)) {
            return false;
        }

        $verdict = $this->scan($bytes);

        if (str_ends_with($verdict, 'OK')) {
            return true;
        }

        if (str_ends_with($verdict, 'FOUND')) {
            // The signature name is public information about the malware; the file's hash identifies the upload.
            $this->audit->record('media.rejected_malware', changes: [
                'sha256' => hash('sha256', $bytes),
                'signature' => trim(substr($verdict, (int) strpos($verdict, ':') + 1, -5)),
                'kind' => $kind,
            ]);

            return false;
        }

        throw new MediaScanUnavailable('The antivirus returned an error.');
    }

    /** @return string the raw clamd reply, e.g. "stream: OK" or "stream: Eicar-Signature FOUND" */
    public function scan(string $bytes): string
    {
        $stream = ($this->connect)();

        if (! is_resource($stream)) {
            throw new MediaScanUnavailable('The antivirus could not be reached.');
        }

        try {
            $this->write($stream, "zINSTREAM\0");

            foreach (str_split($bytes, self::CHUNK) as $chunk) {
                $this->write($stream, pack('N', strlen($chunk)).$chunk);
            }

            $this->write($stream, pack('N', 0));

            $reply = '';
            while (! feof($stream)) {
                $part = fread($stream, 4096);

                if ($part === false || $part === '') {
                    break;
                }

                $reply .= $part;

                if (str_contains($reply, "\0")) {
                    break;
                }
            }
        } finally {
            fclose($stream);
        }

        $reply = trim(str_replace("\0", '', $reply));

        if ($reply === '') {
            throw new MediaScanUnavailable('The antivirus gave no answer.');
        }

        return $reply;
    }

    /** @param  resource  $stream */
    private function write($stream, string $data): void
    {
        $length = strlen($data);

        for ($written = 0; $written < $length;) {
            $n = @fwrite($stream, substr($data, $written));

            if ($n === false || $n === 0) {
                throw new MediaScanUnavailable('The connection to the antivirus was lost.');
            }

            $written += $n;
        }
    }
}
