<?php

declare(strict_types=1);

namespace Tests\Feature\Portal;

use App\Modules\Identity\Enums\PlatformRole;
use App\Modules\Identity\Models\User;
use App\Modules\People\Models\Guardianship;
use App\Modules\Portal\Livewire\AccountPage;
use App\Modules\Portal\Livewire\ReportsPage;
use App\Modules\Portal\Services\ReportData;
use App\Modules\Schools\Actions\UpdateStaffMember;
use App\Modules\Schools\Livewire\StaffPage;
use App\Modules\Schools\Models\SchoolMembership;
use App\Support\Audit\AuditLog;
use App\Support\Tenancy\CurrentSchool;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Tests\Support\BuildsPeople;
use Tests\Support\BuildsTenants;
use Tests\TestCase;

/** Reports (counts only), editing staff details, and the Account page. */
final class ReportsAndAccountTest extends TestCase
{
    use BuildsPeople, BuildsTenants, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedConsentReference();
    }

    // --- reports ----------------------------------------------------------------------------------------------

    public function test_the_platform_report_counts_every_school_and_names_no_child(): void
    {
        $a = $this->makeSchool('A');
        $b = $this->makeSchool('B');
        $this->makeChildInClass($a['assignedClass'], 'Secret Childname');
        $this->makeChildInClass($a['assignedClass'], 'Another Child');
        $this->makeChildInClass($b['assignedClass'], 'Third Child');

        $report = app(ReportData::class)->platform();
        $rows = collect($report['rows'])->keyBy('name');

        $this->assertSame(2, $report['totals']['schools']);
        $this->assertSame([1, 2, 2, 2], [$rows['School A']['admins'], $rows['School A']['teachers'], $rows['School A']['classes'], $rows['School A']['enrolled']]);
        $this->assertSame(1, $rows['School B']['enrolled']);
        $this->assertSame(3, $report['totals']['enrolled']);
        $this->assertSame(3, $rows['School A']['families'] + $rows['School B']['families']);

        $page = Livewire::actingAs($this->platformAdmin())->test(ReportsPage::class);
        $page->assertSee('School A')->assertSee('School B')->assertDontSee('Secret Childname')->assertDontSee('Another Child');
        $this->assertStringNotContainsString('Secret Childname', json_encode($report, JSON_THROW_ON_ERROR));
    }

    public function test_a_school_administrator_sees_only_their_own_school(): void
    {
        $a = $this->makeSchool('A');
        $b = $this->makeSchool('B');
        $this->makeChildInClass($a['assignedClass'], 'Child One');
        $this->makeChildInClass($b['assignedClass'], 'Child Two');
        app(CurrentSchool::class)->set($a['school']->id);

        Livewire::actingAs($a['admin'])->test(ReportsPage::class)
            ->assertSee('School A in detail')->assertSee('Class A-assigned')->assertSee('Teacher A')
            ->assertDontSee('School B')->assertDontSee('Class B-assigned')->assertDontSee('Teacher B')
            ->assertDontSee('Child One')->assertDontSee('All schools');

        $report = app(ReportData::class)->school($a['school']->id);
        $this->assertSame(1, $report['headline']['enrolled']);
        $this->assertSame(['waiting' => 0, 'activated' => 0, 'declined' => 0, 'cancelled' => 0, 'expired' => 0], $report['invitations']);
        $this->assertCount(6, $report['months']);
        $this->assertSame(1, array_sum($report['months']));
    }

    public function test_only_administrators_may_open_reports_or_download_them(): void
    {
        $a = $this->makeSchool('A');
        app(CurrentSchool::class)->set($a['school']->id);

        foreach ([$a['teacher'], User::factory()->create(), $this->platformAdmin(PlatformRole::ContentAdmin)] as $user) {
            Livewire::actingAs($user)->test(ReportsPage::class)->assertForbidden();
        }

        $this->actingAs($a['teacher'])->withSession($this->inSchool($a['school']))->get('/app/reports/export/school')->assertForbidden();
        $this->actingAs($a['admin'])->withSession($this->inSchool($a['school']))->get('/app/reports/export/platform')->assertForbidden();
        $this->actingAs($a['admin'])->withSession($this->inSchool($a['school']))->get('/app/reports/export/nonsense')->assertNotFound();
    }

    public function test_the_csv_matches_the_page_neutralises_formulas_and_is_audited(): void
    {
        $a = $this->makeSchool('A');
        $a['teacher']->forceFill(['name' => '=HYPERLINK("http://evil.example","x")'])->save();
        $this->makeChildInClass($a['assignedClass'], 'Kid');

        $response = $this->actingAs($a['admin'])->withSession($this->inSchool($a['school']))->get('/app/reports/export/school')->assertOk();
        $csv = $response->streamedContent();

        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertStringContainsString('Class A-assigned', $csv);
        $this->assertStringNotContainsString('Kid', $csv);
        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertDoesNotMatchRegularExpression('/(^|,)"?=HYPERLINK/m', $csv);
        $this->assertStringContainsString('attachment', (string) $response->headers->get('Content-Disposition'));
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));

        $platform = $this->actingAs($this->platformAdmin())->get('/app/reports/export/platform')->assertOk()->streamedContent();
        $this->assertStringContainsString('School A', $platform);

        $actions = AuditLog::query()->pluck('action')->all();
        $this->assertContains('report.exported', $actions);
    }

    // --- editing staff ----------------------------------------------------------------------------------------

    public function test_a_school_administrator_edits_a_teachers_name_and_staff_number(): void
    {
        $a = $this->makeSchool('A');
        app(CurrentSchool::class)->set($a['school']->id);

        $changed = app(UpdateStaffMember::class)->handle($a['admin'], $a['teacherMembership']->id, '  Renamed Teacher ', 'T-001/A');

        $this->assertSame(['name', 'staff_number'], $changed);
        $this->assertSame('Renamed Teacher', $a['teacher']->fresh()->name);
        $this->assertSame('T-001/A', $a['teacherMembership']->fresh()->staff_number);

        $entry = AuditLog::query()->where('action', 'school_membership.updated')->firstOrFail();
        $this->assertEquals(['fields' => ['name', 'staff_number'], 'user_id' => $a['teacher']->id], $entry->changes);
        $this->assertStringNotContainsString('Renamed', json_encode($entry->toArray(), JSON_THROW_ON_ERROR));

        $this->assertSame([], app(UpdateStaffMember::class)->handle($a['admin'], $a['teacherMembership']->id, 'Renamed Teacher', 'T-001/A'));
    }

    public function test_a_name_shared_with_other_roles_cannot_be_changed_by_a_school_administrator(): void
    {
        $a = $this->makeSchool('A');
        $b = $this->makeSchool('B');
        app(CurrentSchool::class)->set($a['school']->id);
        $action = app(UpdateStaffMember::class);

        // also a teacher at School B
        SchoolMembership::factory()->create(['school_id' => $b['school']->id, 'user_id' => $a['teacher']->id]);
        $this->refuses(fn () => $action->handle($a['admin'], $a['teacherMembership']->id, 'Hijacked Name', null), ValidationException::class);
        $this->assertSame('Teacher A', $a['teacher']->fresh()->name);
        // ...but the staff number belongs to this school and can change
        $this->assertSame(['staff_number'], $action->handle($a['admin'], $a['teacherMembership']->id, 'Teacher A', 'T-9'));

        // also a parent
        $parent = $this->makeChildInClass($a['assignedClass'], 'Kid', $a['otherTeacher'])['guardian'];
        $this->assertTrue($parent->is($a['otherTeacher']));
        $other = SchoolMembership::query()->where('user_id', $a['otherTeacher']->id)->firstOrFail();
        $this->refuses(fn () => $action->handle($a['admin'], $other->id, 'Hijacked Name', null), ValidationException::class);
        $this->assertTrue(Guardianship::query()->where('user_id', $a['otherTeacher']->id)->exists());

        // platform staff can change it
        $platform = $this->platformAdmin();
        $this->assertSame(['name'], $action->handle($platform, $other->id, 'Fixed By Platform', null));
    }

    public function test_staff_editing_rules_and_validation(): void
    {
        $a = $this->makeSchool('A');
        $b = $this->makeSchool('B');
        app(CurrentSchool::class)->set($a['school']->id);
        $action = app(UpdateStaffMember::class);
        $adminMembership = SchoolMembership::query()->where('user_id', $a['admin']->id)->firstOrFail();

        $this->refuses(fn () => $action->handle($a['teacher'], $a['teacherMembership']->id, 'X Name', null), AuthorizationException::class);
        $this->refuses(fn () => $action->handle($b['admin'], $a['teacherMembership']->id, 'X Name', null), AuthorizationException::class);
        $this->refuses(fn () => $action->handle($a['admin'], $adminMembership->id, 'Self Edit', null), AuthorizationException::class);
        $this->refuses(fn () => $action->handle($a['admin'], $b['teacherMembership']->id, 'X Name', null), ModelNotFoundException::class);
        foreach ([['', null], ['A', null], ['Okay Name', 'bad number!'], ['Okay Name', str_repeat('9', 51)]] as [$name, $number]) {
            $this->refuses(fn () => $action->handle($a['admin'], $a['teacherMembership']->id, $name, $number), ValidationException::class);
        }
        $this->assertSame('Teacher A', $a['teacher']->fresh()->name);
    }

    public function test_the_staff_page_edit_form_works_and_its_state_is_locked(): void
    {
        $a = $this->makeSchool('A');
        app(CurrentSchool::class)->set($a['school']->id);

        $page = Livewire::actingAs($a['admin'])->test(StaffPage::class)
            ->call('startEdit', $a['teacherMembership']->id)->assertSet('edit_name', 'Teacher A')
            ->set('edit_name', 'Edited On Page')->set('edit_staff_number', 'P-7')->call('saveEdit')
            ->assertHasNoErrors()->assertSee('Details updated.')->assertSet('editingId', 0);
        $this->assertSame('Edited On Page', $a['teacher']->fresh()->name);

        try {
            $page->set('editingId', $a['teacherMembership']->id);
            $this->fail('editingId must be locked');
        } catch (CannotUpdateLockedPropertyException) {
            $this->addToAssertionCount(1);
        }

        Livewire::actingAs($a['admin'])->test(StaffPage::class)->call('startEdit', 999999)->assertNotFound();
    }

    // --- account ----------------------------------------------------------------------------------------------

    public function test_anyone_can_change_their_own_name_and_language_but_never_their_email(): void
    {
        $user = User::factory()->create(['name' => 'Old Name', 'email' => 'me@example.test', 'locale' => 'en']);

        Livewire::actingAs($user)->test(AccountPage::class)->assertSet('name', 'Old Name')
            ->set('name', 'New Name')->set('locale', 'rw')->call('saveProfile')->assertHasNoErrors()
            ->set('locale', 'fr')->call('saveProfile')->assertHasErrors('locale')
            ->set('name', 'X')->set('locale', 'rw')->call('saveProfile')->assertHasErrors('name');

        $fresh = $user->fresh();
        $this->assertSame(['New Name', 'rw', 'me@example.test'], [$fresh->name, $fresh->locale, $fresh->email]);
        $this->assertEquals(['fields' => ['name', 'locale']], AuditLog::query()->where('action', 'account.updated')->firstOrFail()->changes);

        // there is simply no email field to set from the browser
        try {
            Livewire::actingAs($user)->test(AccountPage::class)->set('email', 'attacker@example.test');
            $this->fail('The page must not expose an email property.');
        } catch (\Throwable $e) {
            $this->assertStringContainsString('email', $e->getMessage());
        }
        $this->assertSame('me@example.test', $user->fresh()->email);
    }

    public function test_changing_the_password_needs_the_current_one_is_throttled_and_signs_out_other_devices(): void
    {
        config(['session.driver' => 'database']);
        $user = User::factory()->create(['password' => 'the-old-password-1']);
        DB::table('sessions')->insert(['id' => 'other-device', 'user_id' => $user->id, 'ip_address' => '1.1.1.1', 'user_agent' => 'x', 'payload' => '', 'last_activity' => time()]);
        RateLimiter::clear('account-password:'.$user->id);

        $page = Livewire::actingAs($user)->test(AccountPage::class);
        $page->set('current_password', 'wrong-password')->set('password', 'A-brand-new-password-2')->set('password_confirmation', 'A-brand-new-password-2')->call('changePassword')->assertHasErrors('current_password');
        $this->assertTrue(Hash::check('the-old-password-1', $user->fresh()->password), 'A wrong current password changes nothing.');

        $page->set('current_password', 'the-old-password-1')->set('password', 'short')->set('password_confirmation', 'short')->call('changePassword')->assertHasErrors('password');
        $page->set('current_password', 'the-old-password-1')->set('password', 'the-old-password-1')->set('password_confirmation', 'the-old-password-1')->call('changePassword')->assertHasErrors('password');

        $page->set('current_password', 'the-old-password-1')->set('password', 'A-brand-new-password-2')->set('password_confirmation', 'A-brand-new-password-2')->call('changePassword')
            ->assertHasNoErrors()->assertSee('Your password was changed')->assertSet('password', '');

        $this->assertTrue(Hash::check('A-brand-new-password-2', $user->fresh()->password));
        $this->assertSame(0, DB::table('sessions')->where('id', 'other-device')->count());
        $this->assertContains('account.password_changed', AuditLog::query()->pluck('action')->all());
        $this->assertStringNotContainsString('brand-new', json_encode(AuditLog::query()->get()->toArray(), JSON_THROW_ON_ERROR));
    }

    public function test_password_guessing_on_the_account_page_is_throttled(): void
    {
        $user = User::factory()->create(['password' => 'the-old-password-1']);
        RateLimiter::clear('account-password:'.$user->id);
        $page = Livewire::actingAs($user)->test(AccountPage::class);

        foreach (range(1, 5) as $i) {
            $page->set('current_password', "guess-{$i}")->set('password', 'A-brand-new-password-2')->set('password_confirmation', 'A-brand-new-password-2')->call('changePassword');
        }

        $page->set('current_password', 'the-old-password-1')->call('changePassword')->assertHasErrors('current_password');
        $this->assertTrue(Hash::check('the-old-password-1', $user->fresh()->password), 'Even the right password is refused while throttled.');
    }

    private function refuses(callable $fn, string $exception): void
    {
        try {
            $fn();
        } catch (\Throwable $e) {
            $this->assertInstanceOf($exception, $e, $e->getMessage());

            return;
        }
        $this->fail("Expected {$exception}");
    }
}
