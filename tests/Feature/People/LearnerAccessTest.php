<?php

declare(strict_types=1);

namespace Tests\Feature\People;

use App\Modules\Identity\Enums\PlatformRole;
use App\Modules\Identity\Models\User;
use App\Modules\People\Models\ConsentPurpose;
use App\Modules\People\Models\ConsentRecord;
use App\Modules\People\Models\Guardianship;
use App\Modules\People\Models\Learner;
use App\Modules\People\Models\LearnerEnrollment;
use App\Modules\People\Models\PolicyDocument;
use App\Modules\Schools\Models\ClassTeacherAssignment;
use App\Modules\Schools\Models\SchoolMembership;
use App\Support\Tenancy\CurrentSchool;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Tests\Support\BuildsPeople;
use Tests\Support\BuildsTenants;
use Tests\TestCase;

/**
 * Every sanctioned path to a child, and every path that must NOT work.
 * `Learner::visibleTo()` is the only way application code finds learners.
 */
final class LearnerAccessTest extends TestCase
{
    use BuildsPeople, BuildsTenants, RefreshDatabase;

    /** @return list<string> display names visible to $user, acting for $school (or nobody when null) */
    private function visible(User $user, ?int $schoolId): array
    {
        $run = fn () => Learner::query()->visibleTo($user)->orderBy('display_name')->pluck('display_name')->all();

        return $schoolId === null ? $run() : app(CurrentSchool::class)->runAs($schoolId, $run);
    }

    public function test_the_full_access_matrix(): void
    {
        $a = $this->makeSchool('A');
        $b = $this->makeSchool('B');

        $kanyana = $this->makeChildInClass($a['assignedClass'], 'Kanyana (A assigned)');
        $this->makeChildInClass($a['unassignedClass'], 'Murenzi (A unassigned)');
        $this->makeChildInClass($b['assignedClass'], 'Uwase (B)');
        $homeOnly = Learner::factory()->create(['display_name' => 'Home child']);
        Guardianship::factory()->create(['learner_id' => $homeOnly->id, 'user_id' => $kanyana['guardian']->id]);

        $A = $a['school']->id;
        $B = $b['school']->id;

        // Guardians: their own children only, in any school context, including home-only children.
        $this->assertSame(['Home child', 'Kanyana (A assigned)'], $this->visible($kanyana['guardian'], null));
        $this->assertSame(['Home child', 'Kanyana (A assigned)'], $this->visible($kanyana['guardian'], $B), 'School context must not widen a guardian\'s view.');

        // School admins: every ACTIVE learner enrolled in THEIR school only.
        $this->assertSame(['Kanyana (A assigned)', 'Murenzi (A unassigned)'], $this->visible($a['admin'], $A));
        $this->assertSame(['Uwase (B)'], $this->visible($b['admin'], $B));
        $this->assertSame([], $this->visible($a['admin'], null), 'No active school means no staff access.');
        $this->assertSame([], $this->visible($a['admin'], $B), 'Admin of A acting in B has no membership there.');

        // Teachers: only classes they currently teach.
        $this->assertSame(['Kanyana (A assigned)'], $this->visible($a['teacher'], $A));
        $this->assertSame([], $this->visible($a['otherTeacher'], $A));
        $this->assertSame([], $this->visible($a['teacher'], $B));

        // Everyone else: nothing.
        $this->assertSame([], $this->visible($this->platformAdmin(), $A), 'Platform staff get no learner access in Phase 2B.');
        $this->assertSame([], $this->visible($this->platformAdmin(PlatformRole::SuperAdmin), $A));
        $this->assertSame([], $this->visible($this->platformAdmin(PlatformRole::ContentAdmin), $A));
        $this->assertSame([], $this->visible(User::factory()->create(), $A));
        $this->assertSame([], $this->visible(User::factory()->suspended()->create(), $A));
    }

    public function test_a_guardian_of_one_child_cannot_see_another_familys_child(): void
    {
        $a = $this->makeSchool('A');
        $one = $this->makeChildInClass($a['assignedClass'], 'Child One');
        $two = $this->makeChildInClass($a['assignedClass'], 'Child Two');

        $this->assertSame(['Child One'], $this->visible($one['guardian'], null));
        $this->assertSame(['Child Two'], $this->visible($two['guardian'], null));
        $this->assertFalse(Gate::forUser($one['guardian'])->allows('view', $two['learner']));
        $this->assertFalse(Gate::forUser($one['guardian'])->allows('delete', $two['learner']));
        $this->assertFalse(Gate::forUser($one['guardian'])->allows('withdrawConsent', $two['learner']));
    }

    public function test_a_revoked_guardianship_gives_no_access(): void
    {
        $a = $this->makeSchool('A');
        $child = $this->makeChildInClass($a['assignedClass'], 'Child');
        Guardianship::query()->where('learner_id', $child['learner']->id)->update(['status' => 'revoked', 'revoked_at' => now()]);

        $this->assertSame([], $this->visible($child['guardian'], null));
    }

    public function test_a_guardian_without_the_permission_cannot_delete_or_withdraw(): void
    {
        $a = $this->makeSchool('A');
        $child = $this->makeChildInClass($a['assignedClass'], 'Child');
        $limited = User::factory()->create();
        Guardianship::factory()->create(['learner_id' => $child['learner']->id, 'user_id' => $limited->id, 'is_primary' => false, 'can_consent' => false, 'can_manage_profile' => false]);

        $this->assertTrue(Gate::forUser($limited)->allows('view', $child['learner']));
        $this->assertFalse(Gate::forUser($limited)->allows('delete', $child['learner']));
        $this->assertFalse(Gate::forUser($limited)->allows('withdrawConsent', $child['learner']));
    }

    public function test_archived_children_are_hidden_from_staff_but_not_from_their_guardian(): void
    {
        $a = $this->makeSchool('A');
        $child = $this->makeChildInClass($a['assignedClass'], 'Archived child');
        $child['learner']->forceFill(['status' => 'archived'])->save();

        $this->assertSame([], $this->visible($a['admin'], $a['school']->id));
        $this->assertSame([], $this->visible($a['teacher'], $a['school']->id));
        $this->assertSame(['Archived child'], $this->visible($child['guardian'], null));
    }

    public function test_leaving_a_class_or_an_ended_assignment_removes_staff_access(): void
    {
        $a = $this->makeSchool('A');
        $child = $this->makeChildInClass($a['assignedClass'], 'Child');
        $A = $a['school']->id;

        $this->assertSame(['Child'], $this->visible($a['teacher'], $A));

        app(CurrentSchool::class)->runAs($A, fn () => ClassTeacherAssignment::query()->update(['ends_on' => now()->subDay()->toDateString()]));
        $this->assertSame([], $this->visible($a['teacher'], $A), 'Ended assignment');
        $this->assertSame(['Child'], $this->visible($a['admin'], $A));

        LearnerEnrollment::query()->withoutGlobalScopes()->update(['status' => 'left']);
        $this->assertSame([], $this->visible($a['admin'], $A), 'Left the class');
        $this->assertSame(['Child'], $this->visible($child['guardian'], null));
    }

    public function test_an_ended_staff_membership_loses_learner_access(): void
    {
        $a = $this->makeSchool('A');
        $this->makeChildInClass($a['assignedClass'], 'Child');

        SchoolMembership::query()->where('user_id', $a['admin']->id)->update(['status' => 'ended', 'ended_on' => now()->subDay()->toDateString()]);

        $this->assertSame([], $this->visible($a['admin'], $a['school']->id));
    }

    public function test_a_suspended_school_gives_its_staff_no_learner_access(): void
    {
        $a = $this->makeSchool('A');
        $this->makeChildInClass($a['assignedClass'], 'Child');
        $a['school']->forceFill(['status' => 'suspended'])->save();

        $this->assertSame([], $this->visible($a['admin'], $a['school']->id));
    }

    public function test_someone_who_is_both_staff_and_a_guardian_sees_only_the_union_of_their_legitimate_paths(): void
    {
        $a = $this->makeSchool('A');
        $b = $this->makeSchool('B');
        $this->makeChildInClass($a['assignedClass'], 'Child in A');
        $this->makeChildInClass($a['unassignedClass'], 'Other child in A');
        $own = $this->makeChildInClass($b['assignedClass'], 'Own child in B', $a['teacher']);   // teacher A is the parent of a child at school B
        $this->makeChildInClass($b['assignedClass'], 'Stranger in B');

        $this->assertSame(['Child in A', 'Own child in B'], $this->visible($a['teacher'], $a['school']->id));
        $this->assertSame(['Own child in B'], $this->visible($a['teacher'], null));
        $this->assertSame($a['teacher']->id, $own['guardian']->id);
    }

    public function test_enrollments_are_school_scoped_and_the_database_stops_cross_school_enrolment(): void
    {
        $a = $this->makeSchool('A');
        $b = $this->makeSchool('B');
        $learner = Learner::factory()->create();

        $this->expectException(QueryException::class);

        DB::table('learner_enrollments')->insert([
            'school_id' => $a['school']->id, 'school_class_id' => $b['assignedClass']->id, 'learner_id' => $learner->id,
            'status' => 'active', 'source' => 'test', 'enrolled_on' => now()->toDateString(),
        ]);
    }

    public function test_consent_records_can_only_change_to_record_a_withdrawal(): void
    {
        $a = $this->makeSchool('A');
        $this->seedConsentReference();
        $child = $this->makeChildInClass($a['assignedClass'], 'Child');
        $purpose = ConsentPurpose::query()->firstOrFail();
        $notice = PolicyDocument::query()->firstOrFail();

        $record = ConsentRecord::query()->create([
            'learner_id' => $child['learner']->id, 'user_id' => $child['guardian']->id, 'consent_purpose_id' => $purpose->id,
            'policy_document_id' => $notice->id, 'basis' => 'guardian_consent', 'status' => 'granted', 'granted_at' => now(),
        ]);

        $record->update(['status' => 'withdrawn', 'withdrawn_at' => now()]);
        $this->addToAssertionCount(1);

        $this->expectException(\LogicException::class);
        $record->update(['granted_at' => now()->subYear(), 'basis' => 'something_else']);
    }
}
