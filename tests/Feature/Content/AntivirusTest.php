<?php

declare(strict_types=1);

namespace Tests\Feature\Content;

use App\Modules\Content\Models\MediaAsset;
use App\Modules\Content\Services\ClamAvMediaScanner;
use App\Modules\Content\Services\MediaScanner;
use App\Modules\Content\Services\MediaScanUnavailable;
use App\Modules\Content\Services\MediaStorage;
use App\Modules\Content\Services\StructuralMediaScanner;
use App\Modules\Content\Services\UnconfiguredAntivirusScanner;
use App\Support\Audit\AuditLog;
use App\Support\Audit\AuditLogger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\Support\BuildsContent;
use Tests\TestCase;

/** The antivirus seam: ClamAV protocol, fail-closed behaviour and the production "required" default. */
final class AntivirusTest extends TestCase
{
    use BuildsContent, RefreshDatabase;

    /** @var resource|null the "clamd" end of the in-memory connection */
    private $peer = null;

    /** A scanner wired to an in-memory "clamd" that answers with $reply (null = unreachable). */
    private function scanner(?string $reply): ClamAvMediaScanner
    {
        return new ClamAvMediaScanner(new StructuralMediaScanner, app(AuditLogger::class), function () use ($reply) {
            if ($reply === null) {
                return false;
            }

            [$client, $server] = stream_socket_pair(STREAM_PF_UNIX, STREAM_SOCK_STREAM, STREAM_IPPROTO_IP);
            fwrite($server, $reply."\0");
            $this->peer = $server;

            return $client;
        });
    }

    public function test_a_clean_verdict_passes_and_the_protocol_framing_is_correct(): void
    {
        $scanner = $this->scanner('stream: OK');

        $this->assertTrue($scanner->isClean($this->wavBytes(), 'audio', 'audio/wav'));

        $this->assertIsResource($this->peer);
        $wire = (string) stream_get_contents($this->peer);
        $this->assertStringStartsWith("zINSTREAM\0", $wire);
        $this->assertSame(pack('N', strlen($this->wavBytes())).$this->wavBytes().pack('N', 0), substr($wire, strlen("zINSTREAM\0")), 'Length-prefixed chunk, then a zero-length terminator.');
    }

    public function test_a_found_verdict_rejects_the_file_and_is_audited_without_the_file(): void
    {
        $scanner = $this->scanner('stream: Eicar-Test-Signature FOUND');

        $this->assertFalse($scanner->isClean($this->wavBytes(), 'audio', 'audio/wav'));

        $entry = AuditLog::query()->where('action', 'media.rejected_malware')->firstOrFail();
        $this->assertSame(hash('sha256', $this->wavBytes()), $entry->changes['sha256']);
        $this->assertSame('Eicar-Test-Signature', $entry->changes['signature']);
    }

    public function test_every_failure_to_get_an_answer_fails_closed(): void
    {
        foreach ([null, '', 'stream: INSTREAM size limit exceeded. ERROR', 'something unexpected'] as $reply) {
            try {
                $this->scanner($reply)->isClean($this->wavBytes(), 'audio', 'audio/wav');
                $this->fail('A scanner that gave no usable answer must not pass the file. Reply: '.var_export($reply, true));
            } catch (MediaScanUnavailable) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_a_mislabelled_file_is_rejected_before_the_antivirus_is_even_asked(): void
    {
        $this->assertFalse($this->scanner(null)->isClean('not really ogg', 'audio', 'audio/wav'));
    }

    public function test_storage_refuses_the_file_and_leaves_no_trace_when_the_scanner_is_down(): void
    {
        Storage::fake('local');
        $this->app->instance(MediaScanner::class, $this->scanner(null));

        try {
            app(MediaStorage::class)->store($this->author(), $this->wavBytes(), 'voice.wav');
            $this->fail('Must refuse.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString(__('content.media.scan_unavailable'), implode(' ', $e->errors()['file']));
        }

        $this->assertSame(0, MediaAsset::query()->count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_storage_refuses_a_file_the_antivirus_flags(): void
    {
        Storage::fake('local');
        $this->app->instance(MediaScanner::class, $this->scanner('stream: Win.Test.EICAR_HDB-1 FOUND'));

        $this->expectException(ValidationException::class);
        app(MediaStorage::class)->store($this->author(), $this->wavBytes(), 'voice.wav');
    }

    public function test_in_production_without_a_scanner_uploads_are_refused_not_accepted_unscanned(): void
    {
        config(['akabago.media.scanner' => 'structural', 'akabago.media.require_antivirus' => true]);
        $this->app->forgetInstance(MediaScanner::class);
        $this->assertInstanceOf(UnconfiguredAntivirusScanner::class, app(MediaScanner::class));

        Storage::fake('local');
        $this->expectException(ValidationException::class);
        app(MediaStorage::class)->store($this->author(), $this->wavBytes(), 'voice.wav');
    }

    public function test_the_configuration_selects_the_scanner(): void
    {
        config(['akabago.media.scanner' => 'structural', 'akabago.media.require_antivirus' => false]);
        $this->app->forgetInstance(MediaScanner::class);
        $this->assertInstanceOf(StructuralMediaScanner::class, app(MediaScanner::class));

        config(['akabago.media.scanner' => 'clamav']);
        $this->app->forgetInstance(MediaScanner::class);
        $this->assertInstanceOf(ClamAvMediaScanner::class, app(MediaScanner::class));
    }

    public function test_the_check_command_reports_when_clamav_is_not_active(): void
    {
        config(['akabago.media.scanner' => 'structural', 'akabago.media.require_antivirus' => true]);
        $this->app->forgetInstance(MediaScanner::class);

        $this->artisan('akabago:media-scan-check')->assertExitCode(1);
    }
}
