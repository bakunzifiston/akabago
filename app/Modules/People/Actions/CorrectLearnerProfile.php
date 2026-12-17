<?php

declare(strict_types=1);

namespace App\Modules\People\Actions;

use App\Modules\Identity\Models\User;
use App\Modules\People\Models\Learner;
use App\Support\Audit\AuditLogger;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;

/**
 * A guardian corrects their own child's profile (right to rectification).
 *
 * The profile is adult-managed, so the guardian fixes it directly: there is no request queue and no
 * school involvement. Only the display name and the birth year/month can change (the same fields that
 * were given at activation, with the same limits). The audit entry records WHICH fields changed,
 * never the old or new values, so the log holds no child data.
 */
final class CorrectLearnerProfile
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @param  array<string, mixed>  $input  display_name, birth_year, birth_month
     * @return list<string> the fields that actually changed
     */
    public function handle(User $guardian, Learner $learner, array $input): array
    {
        Gate::forUser($guardian)->authorize('correctProfile', $learner);

        $year = (int) now(config('akabago.display_timezone'))->format('Y');

        $data = Validator::make($input, [
            'display_name' => ['required', 'string', 'min:1', 'max:100'],
            'birth_year' => ['nullable', 'integer', 'between:'.($year - 12).','.$year, 'required_with:birth_month'],
            'birth_month' => ['nullable', 'integer', 'between:1,12', 'required_with:birth_year'],
        ])->validate();

        $new = [
            'display_name' => trim($data['display_name']),
            'birth_year' => $data['birth_year'] ?? null,
            'birth_month' => $data['birth_month'] ?? null,
        ];

        $learner->fill($new);
        $changed = array_keys($learner->getDirty());

        if ($changed !== []) {
            $learner->save();
            $this->audit->record('learner.profile_corrected', $learner, actorUserId: $guardian->id, learnerId: $learner->id, changes: ['fields' => $changed]);
        }

        return $changed;
    }
}
