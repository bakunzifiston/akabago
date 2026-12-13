<?php

declare(strict_types=1);

namespace App\Modules\Schools\Enums;

enum TeacherRole: string
{
    case Main = 'main';
    case Assistant = 'assistant';
    case Subject = 'subject';
}
