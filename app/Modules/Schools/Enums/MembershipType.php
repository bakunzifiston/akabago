<?php

declare(strict_types=1);

namespace App\Modules\Schools\Enums;

enum MembershipType: string
{
    case SchoolAdmin = 'school_admin';
    case Teacher = 'teacher';
}
