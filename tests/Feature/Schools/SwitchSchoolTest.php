<?php

declare(strict_types=1);

namespace Tests\Feature\Schools;

use App\Modules\Identity\Models\User;
use App\Modules\Schools\Models\SchoolMembership;
use App\Modules\Schools\Services\ActiveSchoolResolver;
use App\Support\Audit\AuditLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsTenants;
use Tests\TestCase;

final class SwitchSchoolTest extends TestCase
{
    use BuildsTenants, RefreshDatabase;

    public function test_a_member_of_one_school_is_placed_in_it_automatically(): void
    {
        $a = $this->makeSchool('A');

        $this->actingAs($a['admin'])->get('/app')->assertOk()->assertSessionHas(ActiveSchoolResolver::SESSION_KEY, $a['school']->public_id);
    }

    public function test_a_member_of_two_schools_must_choose_and_can_switch(): void
    {
        $a = $this->makeSchool('A');
        $b = $this->makeSchool('B');
        SchoolMembership::factory()->create(['school_id' => $b['school']->id, 'user_id' => $a['teacher']->id]);

        $this->actingAs($a['teacher'])->get('/app/classes')->assertForbidden();

        $this->post('/app/school/switch', ['school' => $b['school']->public_id])->assertRedirect('/app');
        $this->get('/app/classes')->assertOk();

        $this->post('/app/school/switch', ['school' => $a['school']->public_id])->assertRedirect('/app');
        $this->get('/app/classes')->assertOk()->assertSee('Class A-assigned');
    }

    public function test_switching_to_a_school_you_do_not_belong_to_looks_like_it_does_not_exist(): void
    {
        $a = $this->makeSchool('A');
        $b = $this->makeSchool('B');

        $real = $this->actingAs($a['admin'])->post('/app/school/switch', ['school' => $b['school']->public_id]);
        $fake = $this->actingAs($a['admin'])->post('/app/school/switch', ['school' => str_repeat('0', 26)]);

        $real->assertNotFound();
        $fake->assertNotFound();
        $this->assertNotSame($b['school']->public_id, session(ActiveSchoolResolver::SESSION_KEY));
    }

    public function test_a_suspended_school_cannot_be_entered_by_its_own_staff(): void
    {
        $a = $this->makeSchool('A');
        $a['school']->forceFill(['status' => 'suspended'])->save();

        $this->actingAs($a['admin'])->post('/app/school/switch', ['school' => $a['school']->public_id])->assertNotFound();
        $this->actingAs($a['admin'])->get('/app/school/classes')->assertForbidden();
    }

    public function test_platform_staff_switching_is_recorded_in_the_audit_log(): void
    {
        $a = $this->makeSchool('A');
        $staff = $this->platformAdmin();

        $this->actingAs($staff)->post('/app/school/switch', ['school' => $a['school']->public_id])->assertRedirect('/app');

        $entry = AuditLog::query()->where('action', 'school.switched')->firstOrFail();
        $this->assertSame($staff->id, $entry->actor_user_id);
        $this->assertSame($a['school']->id, $entry->school_id);
        $this->assertSame('platform_staff', $entry->actor_role);
    }

    public function test_a_membership_that_ends_takes_effect_on_the_next_request(): void
    {
        $a = $this->makeSchool('A');

        $this->actingAs($a['admin'])->get('/app/school/classes')->assertOk();

        SchoolMembership::query()->where('user_id', $a['admin']->id)->update(['status' => 'ended', 'ended_on' => now()->subDay()->toDateString()]);

        $this->get('/app/school/classes')->assertForbidden();
    }

    public function test_the_switch_request_is_validated(): void
    {
        $this->actingAs(User::factory()->create())->post('/app/school/switch', ['school' => 'short'])->assertSessionHasErrors('school');
    }
}
