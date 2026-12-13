<?php

declare(strict_types=1);

namespace App\Modules\People\Actions;

use App\Modules\Identity\Models\User;
use App\Modules\People\Models\Guardianship;
use App\Modules\People\Models\Learner;
use App\Modules\People\Models\LearnerEnrollment;
use App\Support\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Erases a child profile for good, on the guardian's request. Everything that identifies the child is
 * deleted. Consent records are kept as proof of what was agreed, but they no longer point to a child.
 * The audit trail keeps only the numeric id, never a name.
 */
final class DeleteLearner
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function handle(User $guardian, Learner $learner): void
    {
        Gate::forUser($guardian)->authorize('delete', $learner);

        $learnerId = $learner->id;

        DB::transaction(function () use ($guardian, $learner, $learnerId): void {
            LearnerEnrollment::query()->withoutGlobalScopes()->where('learner_id', $learnerId)->delete();
            Guardianship::query()->where('learner_id', $learnerId)->delete();
            $learner->delete();   // consent_records.learner_id is set to null by the foreign key

            $this->audit->record('learner.deleted', null, actorUserId: $guardian->id, learnerId: $learnerId);
        });
    }
}
