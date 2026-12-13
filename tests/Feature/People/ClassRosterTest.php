<?php

declare(strict_types=1);

namespace Tests\Feature\People;

use App\Modules\Identity\Models\User;
use App\Modules\People\Livewire\ClassRosterPage;
use App\Modules\People\Models\ProvisionalEnrollment;
use App\Modules\People\Notifications\GuardianEnrolmentInvitation;
use App\Support\Audit\AuditLog;
use App\Support\Tenancy\CurrentSchool;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\Support\BuildsPeople;
use Tests\Support\BuildsTenants;
use Tests\TestCase;

final class ClassRosterTest extends TestCase
{
    use BuildsPeople, BuildsTenants, RefreshDatabase;

    public function test_a_teacher_sees_their_own_classs_children_by_display_name_and_the_view_is_audited(): void
    {
        $a = $this->makeSchool('A');
        $this->makeChildInClass($a['assignedClass'], 'Kanyana');
        $this->makeChildInClass($a['unassignedClass'], 'Murenzi');

        $this->actingAs($a['teacher'])->get('/app/school/classes/'.$a['assignedClass']->public_id)
            ->assertOk()->assertSee('Kanyana')->assertDontSee('Murenzi');

        $entry = AuditLog::query()->where('action', 'class.learners_viewed')->firstOrFail();
        $this->assertSame($a['teacher']->id, $entry->actor_user_id);
        $this->assertSame(1, $entry->changes['count']);
        $this->assertStringNotContainsString('Kanyana', json_encode($entry->toArray(), JSON_THROW_ON_ERROR), 'Names never go in the audit log.');
    }

    public function test_staff_cannot_open_rosters_they_are_not_entitled_to(): void
    {
        $a = $this->makeSchool('A');
        $b = $this->makeSchool('B');
        $this->makeChildInClass($a['unassignedClass'], 'Murenzi');
        $this->makeChildInClass($b['assignedClass'], 'Uwase');

        // Teacher not assigned to that class: forbidden. Another school's class: not found.
        $this->actingAs($a['teacher'])->get('/app/school/classes/'.$a['unassignedClass']->public_id)->assertForbidden();
        $this->actingAs($a['admin'])->get('/app/school/classes/'.$b['assignedClass']->public_id)->assertNotFound();
        $this->actingAs($b['admin'])->get('/app/school/classes/'.$a['assignedClass']->public_id)->assertNotFound();
        // No school context (platform staff who have not chosen one, or a user with no role): the class does not exist for them.
        $this->actingAs($this->platformAdmin())->get('/app/school/classes/'.$a['assignedClass']->public_id)->assertNotFound();
        $this->actingAs(User::factory()->create())->get('/app/school/classes/'.$a['assignedClass']->public_id)->assertNotFound();
        // actingAs() persists for the whole test, so sign out to behave as a genuine guest.
        auth()->logout();
        $this->flushSession();
        $this->get('/app/school/classes/'.$a['assignedClass']->public_id)->assertRedirect('/login');
    }

    public function test_a_school_admin_sees_every_child_in_any_class_of_their_school(): void
    {
        $a = $this->makeSchool('A');
        $this->makeChildInClass($a['unassignedClass'], 'Murenzi');

        $this->actingAs($a['admin'])->get('/app/school/classes/'.$a['unassignedClass']->public_id)->assertOk()->assertSee('Murenzi');
    }

    public function test_inviting_through_the_page_sends_an_email_and_lists_a_masked_address(): void
    {
        $a = $this->makeSchool('A');
        Notification::fake();
        app(CurrentSchool::class)->set($a['school']->id);

        Livewire::actingAs($a['teacher'])->test(ClassRosterPage::class, ['classId' => $a['assignedClass']->public_id])
            ->set('guardian_email', 'janet@example.test')->call('invite')->assertHasNoErrors()
            ->assertSee('Invitation sent')->assertSee('ja***@example.test')->assertDontSee('janet@example.test');

        Notification::assertSentOnDemandTimes(GuardianEnrolmentInvitation::class, 1);
    }

    public function test_inviting_validates_the_address_and_rejects_duplicates(): void
    {
        $a = $this->makeSchool('A');
        Notification::fake();
        app(CurrentSchool::class)->set($a['school']->id);

        $page = Livewire::actingAs($a['admin'])->test(ClassRosterPage::class, ['classId' => $a['assignedClass']->public_id]);
        $page->set('guardian_email', 'nope')->call('invite')->assertHasErrors(['email']);
        $page->set('guardian_email', 'a@example.test')->call('invite')->assertHasNoErrors();
        $page->set('guardian_email', 'a@example.test')->call('invite')->assertHasErrors(['email']);
    }

    public function test_cancelling_an_invitation_erases_the_address(): void
    {
        $a = $this->makeSchool('A');
        [$invitation] = $this->invite($a['admin'], $a['assignedClass'], 'janet@example.test');
        app(CurrentSchool::class)->set($a['school']->id);

        Livewire::actingAs($a['admin'])->test(ClassRosterPage::class, ['classId' => $a['assignedClass']->public_id])
            ->call('cancel', $invitation->public_id);

        $this->assertSame('cancelled', $invitation->fresh()->status);
        $this->assertSame('[removed]', $invitation->fresh()->guardian_email);
    }

    public function test_one_school_cannot_cancel_anothers_invitation(): void
    {
        $a = $this->makeSchool('A');
        $b = $this->makeSchool('B');
        [$invitation] = $this->invite($b['admin'], $b['assignedClass']);
        app(CurrentSchool::class)->set($a['school']->id);

        Livewire::actingAs($a['admin'])->test(ClassRosterPage::class, ['classId' => $a['assignedClass']->public_id])
            ->call('cancel', $invitation->public_id)
            ->assertNotFound();

        $this->assertSame('invited', ProvisionalEnrollment::query()->withoutGlobalScopes()->findOrFail($invitation->id)->status);
    }
}
