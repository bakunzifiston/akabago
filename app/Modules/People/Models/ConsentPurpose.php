<?php

declare(strict_types=1);

namespace App\Modules\People\Models;

use Illuminate\Database\Eloquent\Model;

/** What a guardian can agree to. Reference data, seeded in every environment. */
final class ConsentPurpose extends Model
{
    public const LEARNER_PROFILE = 'learner_profile';

    public const SCHOOL_ENROLMENT = 'school_enrolment';

    /** @var list<string> */
    protected $fillable = ['code', 'required'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['required' => 'boolean'];
    }
}
