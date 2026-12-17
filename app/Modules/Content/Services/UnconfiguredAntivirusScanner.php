<?php

declare(strict_types=1);

namespace App\Modules\Content\Services;

/**
 * Used when antivirus is REQUIRED (the production default) but no scanner is configured: every upload is
 * refused with a clear message instead of silently accepting unscanned files.
 */
final class UnconfiguredAntivirusScanner implements MediaScanner
{
    public function isClean(string $bytes, string $kind, string $mime): bool
    {
        throw new MediaScanUnavailable('Antivirus is required but not configured.');
    }
}
