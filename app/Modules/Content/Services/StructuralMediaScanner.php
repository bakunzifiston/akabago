<?php

declare(strict_types=1);

namespace App\Modules\Content\Services;

/**
 * Structural checks only: the file's leading bytes must match its declared type. This is NOT an antivirus.
 * Images never reach this check un-sanitised, because they are decoded and re-encoded first.
 */
final class StructuralMediaScanner implements MediaScanner
{
    public function isClean(string $bytes, string $kind, string $mime): bool
    {
        if ($bytes === '') {
            return false;
        }

        return match ($mime) {
            'audio/mpeg' => str_starts_with($bytes, 'ID3') || (strlen($bytes) > 2 && ord($bytes[0]) === 0xFF && (ord($bytes[1]) & 0xE0) === 0xE0),
            'audio/ogg' => str_starts_with($bytes, 'OggS'),
            'audio/wav' => str_starts_with($bytes, 'RIFF') && substr($bytes, 8, 4) === 'WAVE',
            'audio/mp4' => substr($bytes, 4, 4) === 'ftyp',
            'image/webp' => str_starts_with($bytes, 'RIFF') && substr($bytes, 8, 4) === 'WEBP',
            default => false,
        };
    }
}
