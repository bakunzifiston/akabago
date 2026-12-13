<?php

declare(strict_types=1);

namespace App\Modules\Identity\Enums;

/** Roles that apply across the whole platform rather than inside one school. */
enum PlatformRole: string
{
    case SuperAdmin = 'super_admin';
    case PlatformAdmin = 'platform_admin';
    case ContentAdmin = 'content_admin';

    /** Roles allowed to onboard and support schools. */
    public function isPlatformStaff(): bool
    {
        return $this === self::SuperAdmin || $this === self::PlatformAdmin;
    }
}
