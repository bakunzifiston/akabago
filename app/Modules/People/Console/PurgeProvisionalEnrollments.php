<?php

declare(strict_types=1);

namespace App\Modules\People\Console;

use App\Modules\People\Models\CaregiverInvitation;
use App\Modules\People\Models\ProvisionalEnrollment;
use App\Support\Audit\AuditLogger;
use Illuminate\Console\Command;

/**
 * Retention for invitations (docs/phase0/03 §3.8):
 *   1. invitations past their expiry are closed and the guardian's contact is erased;
 *   2. closed rows are deleted a month later.
 * The same two steps apply to caregiver invitations (the invited adult's address is erased at expiry).
 * Runs daily from the scheduler.
 */
final class PurgeProvisionalEnrollments extends Command
{
    protected $signature = 'akabago:purge-provisional {--keep-days=30 : How long closed rows are kept before deletion}';

    protected $description = 'Expire old invitations, erase guardian contacts, and delete long-closed invitations';

    public function handle(AuditLogger $audit): int
    {
        $expired = 0;

        ProvisionalEnrollment::query()->withoutGlobalScopes()
            ->where('status', ProvisionalEnrollment::STATUS_INVITED)->where('expires_at', '<=', now())
            ->each(function (ProvisionalEnrollment $row) use (&$expired): void {
                $row->forceFill([
                    'status' => ProvisionalEnrollment::STATUS_EXPIRED,
                    'closed_at' => now(),
                    'guardian_email' => '[removed]',
                    'guardian_email_hash' => hash('sha256', $row->public_id),
                ])->save();
                $expired++;
            });

        $deleted = ProvisionalEnrollment::query()->withoutGlobalScopes()
            ->whereNotNull('closed_at')->where('closed_at', '<=', now()->subDays((int) $this->option('keep-days')))
            ->delete();

        $caregiversExpired = 0;
        CaregiverInvitation::query()->where('status', CaregiverInvitation::STATUS_INVITED)->where('expires_at', '<=', now())
            ->each(function (CaregiverInvitation $row) use (&$caregiversExpired): void {
                $row->close(CaregiverInvitation::STATUS_EXPIRED);
                $caregiversExpired++;
            });
        $caregiversDeleted = CaregiverInvitation::query()->whereNotNull('closed_at')->where('closed_at', '<=', now()->subDays((int) $this->option('keep-days')))->delete();
        $expired += $caregiversExpired;
        $deleted += $caregiversDeleted;

        if ($expired > 0 || $deleted > 0) {
            $audit->record('provisional_enrollment.purged', null, actorRole: 'console', changes: ['expired' => $expired, 'deleted' => $deleted]);
        }

        $this->components->info("Expired {$expired}, deleted {$deleted}.");

        return self::SUCCESS;
    }
}
