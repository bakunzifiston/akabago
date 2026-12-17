<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Modules\Identity\Enums\PlatformRole;
use App\Modules\Identity\Models\User;
use App\Modules\Schools\Models\SchoolMembership;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsPeople;
use Tests\Support\BuildsTenants;
use Tests\TestCase;

/** Each person's first page shows their own world, built from real records and nothing else. */
final class DashboardTest extends TestCase
{
    use BuildsPeople, BuildsTenants, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedConsentReference();
    }

    public function test_a_teacher_sees_their_own_classes_only(): void
    {
        $a = $this->makeSchool('A');
        $this->makeChildInClass($a['assignedClass'], 'Kanyana');
        $b = $this->makeSchool('B');

        $this->actingAs($a['teacher'])->withSession($this->inSchool($a['school']))->get('/app')
            ->assertOk()
            ->assertSee('Your classes')
            ->assertSee('Learners in your classes')
            ->assertSee('Class A-assigned')
            ->assertSee('1 learner')
            ->assertDontSee('Class A-unassigned')
            ->assertDontSee('Class B-assigned')
            ->assertDontSee('Your school')
            ->assertDontSee('Learning content')
            ->assertDontSee('Kanyana'); // a teacher sees a count here, never names
    }

    public function test_a_school_admin_sees_a_setup_checklist_built_from_real_records(): void
    {
        $a = $this->makeSchool('A');

        $this->actingAs($a['admin'])->withSession($this->inSchool($a['school']))->get('/app')
            ->assertOk()
            ->assertSee('Your school')
            ->assertSee('Learners per class')
            ->assertSee('Setting up: 4 of 5 steps done', false)
            ->assertSee('Invite a guardian to enrol a child')
            ->assertDontSee('Platform');

        $this->makeChildInClass($a['assignedClass'], 'Kanyana');

        $this->actingAs($a['admin'])->withSession($this->inSchool($a['school']))->get('/app')
            ->assertSee('Setting up: 5 of 5 steps done', false)
            ->assertSee('All set up. Well done.');
    }

    public function test_a_guardian_sees_their_children_and_nobody_elses(): void
    {
        $a = $this->makeSchool('A');
        $mine = $this->makeChildInClass($a['assignedClass'], 'Kanyana');
        $this->makeChildInClass($a['assignedClass'], 'Someone Elses');

        $this->actingAs($mine['guardian'])->get('/app')
            ->assertOk()
            ->assertSee('Your children')
            ->assertSee('Kanyana')
            ->assertDontSee('Someone Elses')
            ->assertSee('Learn together')
            ->assertDontSee('Your classes');
    }

    public function test_platform_and_content_roles_see_their_panels(): void
    {
        $platform = $this->platformAdmin(PlatformRole::PlatformAdmin);
        $content = $this->platformAdmin(PlatformRole::ContentAdmin);

        $this->actingAs($platform)->get('/app')
            ->assertOk()
            ->assertSee('Active schools')
            ->assertSee('Suspended accounts')
            ->assertSee('Learners in classes')
            ->assertSee('Active classes')
            ->assertSee('Learners per school')
            ->assertSee('Latest activity')
            ->assertSee('Latest notifications');
        $this->actingAs($content)->get('/app')
            ->assertOk()
            ->assertSee('Waiting for review')
            ->assertSee('Content by stage')
            ->assertDontSee('Suspended accounts');
    }

    public function test_someone_with_nothing_yet_gets_an_honest_empty_state_and_no_stale_message(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/app')
            ->assertOk()
            ->assertSee('There is nothing to show yet')
            ->assertDontSee('not available yet')
            ->assertDontSee('being built in phases');
    }

    public function test_a_person_with_two_roles_sees_both_panels(): void
    {
        $a = $this->makeSchool('A');
        $teacher = $a['teacher'];
        $child = $this->makeChildInClass($a['assignedClass'], 'Kanyana', $teacher);
        $this->assertTrue(SchoolMembership::query()->where('user_id', $teacher->id)->exists());

        $this->actingAs($teacher)->withSession($this->inSchool($a['school']))->get('/app')
            ->assertSee('Your classes')->assertSee('Your children')->assertSee($child['learner']->display_name);
    }

    public function test_the_authenticator_nudge_shows_until_it_is_set_up(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get('/app')->assertSee('Protect your account');

        $user->forceFill(['two_factor_secret' => 'x', 'two_factor_confirmed_at' => now()])->save();
        $this->actingAs($user->fresh())->get('/app')->assertDontSee('Protect your account');
    }
}
