<?php

declare(strict_types=1);

namespace App\Modules\Content\Services;

use RuntimeException;

/** The antivirus could not give an answer (not configured, not reachable, or it errored). Nothing is stored. */
final class MediaScanUnavailable extends RuntimeException {}
