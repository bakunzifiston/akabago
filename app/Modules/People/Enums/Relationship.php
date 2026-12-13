<?php

declare(strict_types=1);

namespace App\Modules\People\Enums;

enum Relationship: string
{
    case Mother = 'mother';
    case Father = 'father';
    case Grandparent = 'grandparent';
    case Guardian = 'guardian';
    case Other = 'other';
}
