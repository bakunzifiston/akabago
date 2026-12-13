<?php

declare(strict_types=1);

namespace App\Modules\Content\Services;

/**
 * Decides whether stored bytes may be served. The default implementation only checks structure. Swap in a
 * ClamAV-backed implementation when the hosting allows one (docs/phase3/security notes).
 */
interface MediaScanner
{
    public function isClean(string $bytes, string $kind, string $mime): bool;
}
