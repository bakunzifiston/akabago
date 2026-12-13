<?php

declare(strict_types=1);

namespace App\Modules\Schools\Actions;

use App\Modules\Identity\Models\User;
use App\Modules\Schools\Models\School;
use App\Support\Audit\AuditLogger;
use App\Support\Locale\LanguageRegistry;
use App\Support\Locale\LanguageRole;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/** Onboards a school. Platform staff only. Re-checks authorisation itself, not only in the UI. */
final class CreateSchool
{
    public const TYPES = ['public', 'government_aided', 'private', 'community', 'other'];

    public function __construct(private readonly AuditLogger $audit, private readonly LanguageRegistry $languages) {}

    /** @param  array<string, mixed>  $input */
    public function handle(User $actor, array $input): School
    {
        Gate::forUser($actor)->authorize('create', School::class);

        $data = Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::in(self::TYPES)],
            'school_code' => ['nullable', 'string', 'max:50', Rule::unique('schools', 'school_code')],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:20'],
            'default_locale' => ['nullable', Rule::in($this->languages->codes(LanguageRole::Interface))],
        ])->validate();

        return DB::transaction(function () use ($actor, $data): School {
            $school = School::query()->create([...$data, 'status' => School::STATUS_ACTIVE]);

            $this->audit->record('school.created', $school, actorUserId: $actor->id, schoolId: $school->id, actorRole: 'platform_staff', changes: ['name' => $school->name]);

            return $school;
        });
    }
}
