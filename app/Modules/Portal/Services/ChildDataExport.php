<?php

declare(strict_types=1);

namespace App\Modules\Portal\Services;

use App\Modules\Identity\Models\User;
use App\Modules\People\Models\Guardianship;
use App\Modules\People\Models\Learner;
use App\Support\Audit\AuditLogger;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

/**
 * Everything AkabaGO holds about ONE child, for that child's guardian (a data-access request, in the guardian's hands).
 *
 * Deliberately limited: other adults are not named (only counted), no internal ids are exposed, and nothing is
 * included that the guardian could not already see about this child on screen, except the practice records.
 * Lives in Portal because it joins People, Schools and Activities data, which those modules must not do among themselves.
 */
final class ChildDataExport
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @return array<string, mixed>
     *
     * @throws ModelNotFoundException when this user is not an active guardian of the child
     */
    public function build(User $guardian, string $learnerPublicId): array
    {
        $learner = Learner::query()->where('public_id', $learnerPublicId)
            ->whereIn('learners.id', Guardianship::query()->where('user_id', $guardian->id)->effective()->where('can_consent', true)->select('learner_id'))
            ->firstOrFail();

        $enrolments = DB::table('learner_enrollments as e')
            ->join('school_classes as c', 'c.id', '=', 'e.school_class_id')
            ->join('schools as s', 's.id', '=', 'e.school_id')
            ->where('e.learner_id', $learner->id)->orderBy('e.enrolled_on')
            ->get(['s.name as school', 'c.name as class', 'e.status', 'e.source', 'e.enrolled_on', 'e.left_on'])
            ->map(fn (object $r): array => (array) $r)->all();

        // Additional adults who confirmed they had read the privacy notice before their access started (no names).
        $acknowledgements = DB::table('notice_acknowledgements as a')
            ->join('policy_documents as d', 'd.id', '=', 'a.policy_document_id')
            ->where('a.learner_id', $learner->id)->orderBy('a.acknowledged_at')
            ->get(['d.version as privacy_notice_version', 'a.context', 'a.acknowledged_at'])
            ->map(fn (object $r): array => (array) $r)->all();

        $consents = DB::table('consent_records as r')
            ->join('consent_purposes as p', 'p.id', '=', 'r.consent_purpose_id')
            ->join('policy_documents as d', 'd.id', '=', 'r.policy_document_id')
            ->where('r.learner_id', $learner->id)->orderBy('r.granted_at')
            ->get(['p.code as purpose', 'd.version as privacy_notice_version', 'r.status', 'r.basis', 'r.granted_at', 'r.withdrawn_at'])
            ->map(fn (object $r): array => (array) $r)->all();

        $attempts = DB::table('activity_attempts as a')
            ->where('a.learner_id', $learner->id)->orderBy('a.occurred_at')
            ->get(['a.id', 'a.activity_version_id', 'a.content_locale', 'a.occurred_at', 'a.duration_seconds', 'a.outcome', 'a.questions_total', 'a.questions_correct']);
        $titles = DB::table('activity_version_translations')->whereIn('activity_version_id', $attempts->pluck('activity_version_id')->unique())
            ->get(['activity_version_id', 'locale', 'title'])->groupBy('activity_version_id');

        $practice = $attempts->map(fn (object $a): array => [
            'activity' => $titles->get($a->activity_version_id)?->firstWhere('locale', $a->content_locale)?->title,
            'language' => $a->content_locale, 'played_at' => $a->occurred_at, 'seconds' => $a->duration_seconds,
            'outcome' => $a->outcome, 'questions' => $a->questions_total, 'correct' => $a->questions_correct,
        ])->all();

        $this->audit->record('learner.exported', $learner, actorUserId: $guardian->id, learnerId: $learner->id);

        return [
            'about' => 'Everything AkabaGO holds about this child, prepared for their guardian. Other adults are not named.',
            'generated_at' => now()->toIso8601String(),
            'child' => ['display_name' => $learner->display_name, 'birth_year' => $learner->birth_year, 'birth_month' => $learner->birth_month, 'status' => $learner->status, 'profile_created' => $learner->created_at?->toIso8601String()],
            'guardians_on_record' => Guardianship::query()->where('learner_id', $learner->id)->where('status', Guardianship::STATUS_ACTIVE)->count(),
            'school_enrolments' => $enrolments,
            'consents' => $consents,
            'additional_adult_notice_acknowledgements' => $acknowledgements,
            'practice' => $practice,
        ];
    }
}
