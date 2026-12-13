<?php

declare(strict_types=1);

namespace Tests\Feature\Tenancy;

use App\Modules\Identity\Enums\PlatformRole;
use App\Modules\Identity\Models\User;
use App\Modules\Schools\Models\School;
use App\Modules\Schools\Models\SchoolMembership;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsTenants;
use Tests\TestCase;

/**
 * THE school-isolation test. Every kind of actor requests every protected page, and the exact
 * outcome is asserted. If a new protected route is added, add it here or the suite is incomplete.
 *
 * Layer 5 of docs/phase0/01-technical-architecture.md §5.
 */
final class IsolationMatrixTest extends TestCase
{
    use BuildsTenants, RefreshDatabase;

    private const ROUTES = ['/app', '/app/schools', '/app/school/years', '/app/school/classes', '/app/classes'];

    public function test_guests_are_sent_to_login_for_every_protected_page(): void
    {
        foreach (self::ROUTES as $route) {
            $this->get($route)->assertRedirect('/login');
        }

        $this->post('/app/school/switch', ['school' => str_repeat('A', 26)])->assertRedirect('/login');
    }

    public function test_each_actor_gets_exactly_the_expected_response_on_each_page(): void
    {
        $a = $this->makeSchool('A');
        $b = $this->makeSchool('B');

        $suspendedSchool = School::factory()->suspended()->create();
        $suspendedSchoolAdmin = User::factory()->create();
        SchoolMembership::factory()->admin()->create(['school_id' => $suspendedSchool->id, 'user_id' => $suspendedSchoolAdmin->id]);

        $endedAdmin = User::factory()->create();
        SchoolMembership::factory()->admin()->ended()->create(['school_id' => $a['school']->id, 'user_id' => $endedAdmin->id]);

        // [actor, session, expected status per route in ROUTES order]
        $matrix = [
            'school A admin' => [$a['admin'], [], [200, 403, 200, 200, 200]],
            'school A teacher' => [$a['teacher'], [], [200, 403, 200, 200, 200]],
            'school B admin' => [$b['admin'], [], [200, 403, 200, 200, 200]],
            'platform admin, no school chosen' => [$this->platformAdmin(), [], [200, 200, 403, 403, 403]],
            'platform admin switched into A' => [$this->platformAdmin(PlatformRole::SuperAdmin), $this->inSchool($a['school']), [200, 200, 200, 200, 200]],
            'content admin' => [$this->platformAdmin(PlatformRole::ContentAdmin), [], [200, 403, 403, 403, 403]],
            'user with no roles' => [User::factory()->create(), [], [200, 403, 403, 403, 403]],
            'admin whose membership ended' => [$endedAdmin, [], [200, 403, 403, 403, 403]],
            'admin of a suspended school' => [$suspendedSchoolAdmin, $this->inSchool($suspendedSchool), [200, 403, 403, 403, 403]],
        ];

        foreach ($matrix as $label => [$user, $session, $expected]) {
            foreach (self::ROUTES as $i => $route) {
                $this->flushSession();
                $response = $this->actingAs($user)->withSession($session)->get($route);

                $this->assertSame(
                    $expected[$i],
                    $response->getStatusCode(),
                    "[{$label}] GET {$route} should be {$expected[$i]} but was {$response->getStatusCode()}",
                );
            }
        }
    }

    public function test_a_suspended_account_is_signed_out_even_with_an_open_session(): void
    {
        $a = $this->makeSchool('A');
        $a['admin']->forceFill(['status' => User::STATUS_SUSPENDED])->save();

        $this->actingAs($a['admin'])->get('/app/school/classes')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_school_admin_a_never_sees_school_b_even_when_the_session_names_school_b(): void
    {
        $a = $this->makeSchool('A');
        $b = $this->makeSchool('B');

        // Tampered or stale session value: admin A claims to be working in school B.
        $this->actingAs($a['admin'])->withSession($this->inSchool($b['school']))
            ->get('/app/school/classes')
            ->assertOk()
            ->assertSee('Class A-assigned')
            ->assertSee('Class A-unassigned')
            ->assertDontSee('Class B-assigned')
            ->assertDontSee('Class B-unassigned')
            ->assertDontSee('Teacher B');

        $this->actingAs($a['admin'])->withSession($this->inSchool($b['school']))
            ->get('/app/school/years')->assertOk()->assertSee('Year-A')->assertDontSee('Year-B');
    }

    public function test_a_teacher_only_sees_classes_they_are_assigned_to(): void
    {
        $a = $this->makeSchool('A');
        $this->makeSchool('B');

        $this->actingAs($a['teacher'])->get('/app/classes')
            ->assertOk()
            ->assertSee('Class A-assigned')
            ->assertDontSee('Class A-unassigned')
            ->assertDontSee('Class B-assigned');

        // A teacher with no assignment sees an empty list, not the whole school.
        $this->actingAs($a['otherTeacher'])->get('/app/classes')
            ->assertOk()->assertDontSee('Class A-assigned')->assertDontSee('Class A-unassigned');
    }

    public function test_platform_staff_only_see_the_school_they_explicitly_chose(): void
    {
        $a = $this->makeSchool('A');
        $b = $this->makeSchool('B');
        $staff = $this->platformAdmin();

        $this->actingAs($staff)->withSession($this->inSchool($a['school']))->get('/app/school/classes')
            ->assertOk()->assertSee('Class A-assigned')->assertDontSee('Class B-assigned');

        $this->flushSession();

        $this->actingAs($staff)->withSession($this->inSchool($b['school']))->get('/app/school/classes')
            ->assertOk()->assertSee('Class B-assigned')->assertDontSee('Class A-assigned');
    }

    public function test_the_school_name_shown_in_the_header_is_the_validated_school_not_the_requested_one(): void
    {
        $a = $this->makeSchool('A');
        $b = $this->makeSchool('B');

        $this->actingAs($a['admin'])->withSession($this->inSchool($b['school']))->get('/app')
            ->assertOk()->assertSee('School A')->assertDontSee('School B');
    }
}
