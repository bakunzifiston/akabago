<?php

declare(strict_types=1);

namespace Tests\Feature\People;

use App\Modules\Identity\Models\User;
use App\Modules\People\Livewire\AcceptInvitationPage;
use App\Modules\People\Models\Learner;
use App\Modules\People\Models\ProvisionalEnrollment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Tests\Support\BuildsPeople;
use Tests\Support\BuildsTenants;
use Tests\TestCase;

final class InvitationPageTest extends TestCase
{
    use BuildsPeople, BuildsTenants, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedConsentReference();
    }

    public function test_a_guest_reads_the_privacy_notice_before_being_asked_for_any_details(): void
    {
        $a = $this->makeSchool('A');
        [, $token] = $this->invite($a['admin'], $a['assignedClass']);

        $html = (string) $this->get('/invitation/'.$token)->assertOk()->assertSee('Privacy notice')->assertSee('DRAFT NOTICE')->getContent();

        $this->assertLessThan(strpos($html, 'Create your account'), strpos($html, 'DRAFT NOTICE'), 'The notice must come before the account form.');
        $this->assertStringNotContainsString("'''", $html, 'Template source must never leak into a rendered page.');
        $this->assertStringNotContainsString('notice_block', $html);
    }

    public function test_guessing_invitation_links_is_throttled(): void
    {
        for ($i = 0; $i < 30; $i++) {
            $this->get('/invitation/'.str_repeat('g', 40).$i)->assertOk();
        }

        $this->get('/invitation/'.str_repeat('g', 48))->assertStatus(429);
    }

    public function test_a_bad_link_shows_a_neutral_error_and_leaks_nothing(): void
    {
        $this->get('/invitation/'.str_repeat('z', 48))->assertOk()->assertSee('not valid')->assertDontSee('School');
    }

    public function test_the_page_shows_the_school_and_class_but_no_child_information(): void
    {
        $a = $this->makeSchool('A');
        [, $token] = $this->invite($a['admin'], $a['assignedClass'], 'parent@example.test');

        $this->get('/invitation/'.$token)->assertOk()
            ->assertSee('School A')->assertSee('Class A-assigned')
            ->assertSee('not given us any information about your child')
            ->assertDontSee('parent@example.test');
    }

    public function test_an_existing_account_is_sent_to_sign_in_and_returns_afterwards(): void
    {
        $a = $this->makeSchool('A');
        User::factory()->create(['email' => 'parent@example.test']);
        [, $token] = $this->invite($a['admin'], $a['assignedClass'], 'parent@example.test');

        $this->get('/invitation/'.$token)->assertRedirect('/login');
        $this->assertSame(url('/invitation/'.$token), session('url.intended'));
    }

    public function test_a_new_guardian_creates_an_account_with_the_invited_address_then_consents(): void
    {
        $a = $this->makeSchool('A');
        [$invitation, $token] = $this->invite($a['admin'], $a['assignedClass'], 'new.parent@example.test');

        Livewire::test(AcceptInvitationPage::class, ['token' => $token])
            ->set('name', 'Jean Test')->set('password', 'a-long-safe-password-1')->set('password_confirmation', 'a-long-safe-password-1')
            ->call('createAccount')->assertHasNoErrors();

        $user = User::query()->where('email', 'new.parent@example.test')->firstOrFail();
        $this->assertNotNull($user->email_verified_at);
        $this->assertAuthenticatedAs($user);
        $this->assertSame(0, Learner::query()->count(), 'Creating the account must not create a child.');

        Livewire::test(AcceptInvitationPage::class, ['token' => $token])
            ->set('display_name', 'Kanyana')->set('relationship', 'mother')
            ->set('consent_learner_profile', true)->set('consent_school_enrolment', true)
            ->call('activate')->assertHasNoErrors()->assertRedirect();

        $learner = Learner::query()->firstOrFail();
        $this->assertSame('Kanyana', $learner->display_name);
        $this->assertSame('activated', $invitation->fresh()->status);
    }

    public function test_the_account_password_must_be_strong(): void
    {
        $a = $this->makeSchool('A');
        [, $token] = $this->invite($a['admin'], $a['assignedClass'], 'new.parent@example.test');

        Livewire::test(AcceptInvitationPage::class, ['token' => $token])
            ->set('name', 'Jean')->set('password', 'short')->set('password_confirmation', 'short')
            ->call('createAccount')->assertHasErrors(['password']);

        $this->assertSame(0, User::query()->where('email', 'new.parent@example.test')->count());
    }

    public function test_activation_is_impossible_when_signed_out(): void
    {
        $a = $this->makeSchool('A');
        [, $token] = $this->invite($a['admin'], $a['assignedClass']);

        Livewire::test(AcceptInvitationPage::class, ['token' => $token])
            ->set('display_name', 'Kanyana')->set('relationship', 'mother')
            ->set('consent_learner_profile', true)->set('consent_school_enrolment', true)
            ->call('activate')->assertForbidden();

        $this->assertSame(0, Learner::query()->count());
    }

    public function test_unticked_consents_show_errors_and_create_nothing(): void
    {
        $a = $this->makeSchool('A');
        [, $token] = $this->invite($a['admin'], $a['assignedClass']);

        Livewire::actingAs(User::factory()->create())->test(AcceptInvitationPage::class, ['token' => $token])
            ->set('display_name', 'Kanyana')->set('relationship', 'mother')
            ->call('activate')->assertHasErrors(['consent_learner_profile', 'consent_school_enrolment']);

        $this->assertSame(0, Learner::query()->count());
    }

    public function test_the_token_cannot_be_changed_from_the_browser(): void
    {
        $a = $this->makeSchool('A');
        [, $token] = $this->invite($a['admin'], $a['assignedClass']);

        $this->expectException(CannotUpdateLockedPropertyException::class);

        Livewire::test(AcceptInvitationPage::class, ['token' => $token])->set('token', 'something-else');
    }

    public function test_declining_from_the_page_removes_the_invitation(): void
    {
        $a = $this->makeSchool('A');
        [$invitation, $token] = $this->invite($a['admin'], $a['assignedClass']);

        Livewire::test(AcceptInvitationPage::class, ['token' => $token])->call('decline')->assertSee('Invitation removed');

        $this->assertSame('declined', $invitation->fresh()->status);
        $this->assertSame('[removed]', $invitation->fresh()->guardian_email);
        $this->get('/invitation/'.$token)->assertSee('not valid');
    }

    public function test_in_production_with_only_a_draft_notice_the_page_refuses_to_collect_anything(): void
    {
        $a = $this->makeSchool('A');
        [, $token] = $this->invite($a['admin'], $a['assignedClass']);
        $this->app->detectEnvironment(fn (): string => 'production');

        $this->get('/invitation/'.$token)->assertOk()->assertSee('not available yet because the privacy notice has not been approved');
    }

    public function test_the_page_works_in_kinyarwanda(): void
    {
        $a = $this->makeSchool('A');
        [, $token] = $this->invite($a['admin'], $a['assignedClass']);

        $this->withSession(['interface_locale' => 'rw'])->get('/invitation/'.$token, ['Accept-Language' => 'rw'])
            ->assertOk()->assertSee('Injiza umwana wawe mu ikalasi')->assertSee('IGISHUSHANYO');
    }

    public function test_invitations_do_not_expose_one_schools_data_to_the_link_holder_beyond_school_and_class(): void
    {
        $a = $this->makeSchool('A');
        $this->makeSchool('B');
        $this->makeChildInClass($a['assignedClass'], 'Existing Child');
        [, $token] = $this->invite($a['admin'], $a['assignedClass']);

        $this->get('/invitation/'.$token)->assertDontSee('Existing Child')->assertDontSee('School B')->assertDontSee('Teacher A');
        $this->assertSame(ProvisionalEnrollment::class, ProvisionalEnrollment::query()->withoutGlobalScopes()->first()::class);
    }
}
