<?php

declare(strict_types=1);

namespace App\Modules\People\Actions;

use App\Modules\Identity\Models\User;
use App\Modules\People\Models\ConsentRecord;
use App\Modules\People\Models\Learner;
use App\Modules\People\Models\LearnerEnrollment;
use App\Support\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * A guardian withdraws consent. The profile is archived, the child leaves every class immediately and
 * staff lose all access. The guardian can still see the profile and can delete it for good.
 */
final class WithdrawConsent
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function handle(User $guardian, Learner $learner): void
    {
        Gate::forUser($guardian)->authorize('withdrawConsent', $learner);

        DB::transaction(function () use ($guardian, $learner): void {
            ConsentRecord::query()->where('learner_id', $learner->id)->where('status', ConsentRecord::STATUS_GRANTED)
                ->update(['status' => ConsentRecord::STATUS_WITHDRAWN, 'withdrawn_at' => now()]);

            // Withdrawal ends school access immediately. Raw query: this must work whatever the active school is.
            LearnerEnrollment::query()->withoutGlobalScopes()->where('learner_id', $learner->id)->where('status', LearnerEnrollment::STATUS_ACTIVE)
                ->update(['status' => LearnerEnrollment::STATUS_LEFT, 'left_on' => now(config('akabago.display_timezone'))->toDateString()]);

            $learner->forceFill(['status' => Learner::STATUS_ARCHIVED])->save();

            $this->audit->record('learner.consent_withdrawn', $learner, actorUserId: $guardian->id, learnerId: $learner->id);
        });
    }
}
