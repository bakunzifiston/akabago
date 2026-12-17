<?php

declare(strict_types=1);

namespace Tests\Feature\Schools;

use App\Modules\Identity\Models\User;
use App\Modules\Schools\Actions\EndStaffMembership;
use App\Modules\Schools\Actions\InviteStaffMember;
use App\Modules\Schools\Enums\MembershipType;
use App\Modules\Schools\Livewire\StaffPage;
use App\Modules\Schools\Models\ClassTeacherAssignment;
use App\Modules\Schools\Models\SchoolMembership;
use App\Modules\Schools\Notifications\StaffInvitation;
use App\Support\Audit\AuditLog;
use App\Support\Tenancy\CurrentSchool;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Support\BuildsTenants;
use Tests\TestCase;

/** Adding and removing staff from the web: who may, what is sent, and what stays impossible. */
final class StaffManagementTest extends TestCase
{
    use BuildsTenants, RefreshDatabase;

    /**
     * @template T
     *
     * @param  array<string, mixed>  $tenant
     * @param  \Closure(): T  $fn
     * @return T
     */
    private function in(array $tenant, \Closure $fn): mixed
    {
        return app(CurrentSchool::class)->runAs($tenant['school']->id, $fn);
    }

    public function test_a_school_admin_adds_a_new_teacher_who_gets_an_email_with_a_one_time_link(): void
    {
        Notification::fake();
        $a = $this->makeSchool('A');

        $membership = $this->in($a, fn () => app(InviteStaffMember::class)->handle($a['admin'], ' New Teacher ', 'New.Teacher@Example.test', MembershipType::Teacher));

        $user = User::query()->where('email', 'new.teacher@example.test')->firstOrFail();
        $this->assertSame('New Teacher', $user->name);
        $this->assertSame($user->id, $membership->user_id);
        $this->assertSame($a['school']->id, $membership->school_id);
        $this->assertSame(MembershipType::Teacher, $membership->type);
        $this->assertNotSame('', $user->password);

        Notification::assertSentOnDemand(StaffInvitation::class, function (StaffInvitation $n, array $channels, object $notifiable) use ($user): bool {
            $mail = $n->toMail($user);

            return $notifiable->routes['mail'] === $user->email
                && str_contains((string) $mail->actionUrl, '/reset-password/');
        });
        $this->assertSame(1, AuditLog::query()->where('action', 'school_membership.created')->where('school_id', $a['school']->id)->count());
    }

    public function test_the_invitation_is_queued_encrypted_and_translated(): void
    {
        $interfaces = (array) class_implements(StaffInvitation::class);
        $this->assertContains(ShouldQueue::class, $interfaces);
        $this->assertContains(ShouldBeEncrypted::class, $interfaces);

        $en = (string) (new StaffInvitation('School A', 'teacher', 'https://x.test/reset', 'en', 60))->toMail(new \stdClass)->render();
        $rw = (string) (new StaffInvitation('School A', 'teacher', 'https://x.test/reset', 'rw', 60))->toMail(new \stdClass)->render();

        $this->assertStringContainsString('has added you to AkabaGO as: Teacher', $en);
        $this->assertStringContainsString('Hitamo ijambobanga ryawe', $rw);
        $this->assertStringContainsString('authenticator app', $en);
    }

    public function test_a_school_admin_cannot_attach_an_existing_account_and_the_refusal_does_not_create_anything(): void
    {
        Notification::fake();
        $a = $this->makeSchool('A');
        $parent = User::factory()->create(['email' => 'parent@example.test']);
        $before = SchoolMembership::query()->count();

        try {
            $this->in($a, fn () => app(InviteStaffMember::class)->handle($a['admin'], 'Parent', 'parent@example.test', MembershipType::Teacher));
            $this->fail('Must refuse.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('email', $e->errors());
        }

        $this->assertSame($before, SchoolMembership::query()->count());
        $this->assertFalse(SchoolMembership::query()->where('user_id', $parent->id)->exists());
        Notification::assertNothingSent();
    }

    public function test_platform_staff_can_attach_an_existing_account_and_that_person_gets_no_link(): void
    {
        Notification::fake();
        $a = $this->makeSchool('A');
        $existing = User::factory()->create(['email' => 'known@example.test']);
        $platform = $this->platformAdmin();

        $this->in($a, fn () => app(InviteStaffMember::class)->handle($platform, 'Known', 'known@example.test', MembershipType::Teacher));

        $this->assertTrue(SchoolMembership::query()->where('user_id', $existing->id)->where('school_id', $a['school']->id)->exists());
        Notification::assertSentOnDemand(StaffInvitation::class, fn (StaffInvitation $n) => empty($n->toMail($existing)->actionUrl));
    }

    public function test_only_platform_staff_can_create_a_school_administrator(): void
    {
        $a = $this->makeSchool('A');

        $this->expectException(AuthorizationException::class);
        $this->in($a, fn () => app(InviteStaffMember::class)->handle($a['admin'], 'Sneaky', 'sneaky@example.test', MembershipType::SchoolAdmin));
    }

    public function test_teachers_and_outsiders_cannot_add_staff(): void
    {
        $a = $this->makeSchool('A');
        $b = $this->makeSchool('B');

        foreach ([$a['teacher'], $b['admin']] as $user) {
            try {
                $this->in($a, fn () => app(InviteStaffMember::class)->handle($user, 'X Person', 'x'.$user->id.'@example.test', MembershipType::Teacher));
                $this->fail('Allowed '.$user->name);
            } catch (AuthorizationException) {
                $this->assertSame(0, User::query()->where('email', 'x'.$user->id.'@example.test')->count());
            }
        }
    }

    public function test_invalid_input_is_refused(): void
    {
        $a = $this->makeSchool('A');

        foreach ([['', 'ok@example.test'], ['A', 'ok@example.test'], ['Good Name', 'not-an-email'], ['Good Name', '']] as [$name, $email]) {
            try {
                $this->in($a, fn () => app(InviteStaffMember::class)->handle($a['admin'], $name, $email, MembershipType::Teacher));
                $this->fail("Accepted {$name} / {$email}");
            } catch (ValidationException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_ending_a_membership_stops_access_and_closes_class_assignments(): void
    {
        $a = $this->makeSchool('A');

        $this->in($a, fn () => app(EndStaffMembership::class)->handle($a['admin'], $a['teacherMembership']->id));

        $this->assertSame('ended', $a['teacherMembership']->fresh()->status);
        $this->assertFalse(SchoolMembership::query()->inForce()->whereKey($a['teacherMembership']->id)->exists());
        $this->assertSame(0, ClassTeacherAssignment::query()->withoutGlobalScopes()->where('school_membership_id', $a['teacherMembership']->id)->whereNull('ends_on')->count());
        $this->assertTrue(AuditLog::query()->where('action', 'school_membership.ended')->exists());
    }

    public function test_nobody_can_remove_themselves_another_schools_staff_or_an_admin_as_school_admin(): void
    {
        $a = $this->makeSchool('A');
        $b = $this->makeSchool('B');
        $adminMembership = SchoolMembership::query()->where('school_id', $a['school']->id)->where('user_id', $a['admin']->id)->firstOrFail();

        $self = fn () => app(EndStaffMembership::class)->handle($a['admin'], $adminMembership->id);
        try {
            $this->in($a, $self);
            $this->fail('Self-removal must be refused.');
        } catch (ValidationException) {
            $this->assertSame('active', $adminMembership->fresh()->status);
        }

        $this->expectException(ModelNotFoundException::class);
        $this->in($a, fn () => app(EndStaffMembership::class)->handle($a['admin'], $b['teacherMembership']->id));
    }

    public function test_the_page_lists_staff_lets_an_admin_invite_and_hides_the_admin_choice(): void
    {
        Notification::fake();
        $a = $this->makeSchool('A');
        $b = $this->makeSchool('B');

        app(CurrentSchool::class)->set($a['school']->id);
        Livewire::actingAs($a['admin'])->test(StaffPage::class)
            ->assertSee('Teacher A')->assertDontSee('Teacher B')
            ->assertDontSee('School administrator</option>', false)
            ->set('name', 'Page Teacher')->set('email', 'page@example.test')->call('invite')
            ->assertHasNoErrors()->assertSee('Invitation sent.')
            ->set('name', 'Dup')->set('email', $a['teacher']->email)->call('invite')
            ->assertHasErrors('email');

        $this->assertSame(1, User::query()->where('email', 'page@example.test')->count());
    }

    public function test_the_page_is_forbidden_to_teachers_and_guardians(): void
    {
        $a = $this->makeSchool('A');

        foreach ([$a['teacher'], User::factory()->create()] as $user) {
            app(CurrentSchool::class)->set($a['school']->id);
            Livewire::actingAs($user)->test(StaffPage::class)->assertForbidden();
        }
    }
}
