<?php

declare(strict_types=1);

namespace Tests\Feature\Activities;

use App\Modules\Activities\Actions\LearnerModeActions;
use App\Modules\Activities\Services\LearnerMode;
use App\Modules\Curriculum\Models\Language;
use App\Modules\Identity\Models\User;
use App\Modules\People\Models\Guardianship;
use App\Modules\People\Models\Learner;
use App\Support\Audit\AuditLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\Support\BuildsActivities;
use Tests\TestCase;

final class LearnerModeTest extends TestCase
{
    use BuildsActivities, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->enableContentLanguages('en', 'rw');
    }

    private function actions(): LearnerModeActions
    {
        return app(LearnerModeActions::class);
    }

    // ---- the PIN

    public function test_a_pin_needs_the_account_password_and_four_to_six_digits(): void
    {
        $guardian = User::factory()->create();

        foreach (['123', '1234567', 'abcd', '12 34', ''] as $bad) {
            try {
                $this->actions()->setPin($guardian, 'password-for-tests-only', $bad, $bad);
                $this->fail("[{$bad}] must be refused.");
            } catch (ValidationException) {
                $this->addToAssertionCount(1);
            }
        }

        try {
            $this->actions()->setPin($guardian, 'password-for-tests-only', '1234', '9999');
            $this->fail('A mismatching confirmation must be refused.');
        } catch (ValidationException) {
            $this->addToAssertionCount(1);
        }

        try {
            $this->actions()->setPin($guardian, 'the-wrong-password', '1234', '1234');
            $this->fail('A child holding an unlocked device cannot set the PIN without the password.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('current_password', $e->errors());
        }
        $this->assertNull($guardian->fresh()->pin_hash);

        $this->actions()->setPin($guardian, 'password-for-tests-only', '4321', '4321');
        $this->assertNotNull($guardian->fresh()->pin_hash);
        $this->assertStringNotContainsString('4321', (string) $guardian->fresh()->pin_hash, 'The PIN is stored hashed.');
        $this->assertContains('learner_mode.pin_set', AuditLog::query()->pluck('action')->all());
    }

    public function test_guessing_the_password_to_reset_the_pin_is_throttled(): void
    {
        $guardian = User::factory()->create();
        RateLimiter::clear('set-pin:'.$guardian->id);

        for ($i = 0; $i < LearnerModeActions::MAX_PIN_ATTEMPTS; $i++) {
            try {
                $this->actions()->setPin($guardian, 'wrong-'.$i, '1234', '1234');
            } catch (ValidationException) {
            }
        }

        $this->expectExceptionMessage('Too many tries');
        $this->actions()->setPin($guardian, 'password-for-tests-only', '1234', '1234');   // even the right password is refused now
    }

    // ---- entering

    public function test_learner_mode_needs_a_pin_first(): void
    {
        $guardian = User::factory()->create();
        $learner = Learner::factory()->create();
        Guardianship::factory()->create(['learner_id' => $learner->id, 'user_id' => $guardian->id]);
        $this->actingAs($guardian);

        $this->expectExceptionMessage('Set a PIN first');
        $this->actions()->enter($guardian, $learner->public_id, 'en');
    }

    public function test_only_your_own_active_child_in_an_enabled_content_language(): void
    {
        [$guardian, $own] = $this->guardianWithChild();
        $stranger = Learner::factory()->create();
        $archived = Learner::factory()->archived()->create();
        Guardianship::factory()->create(['learner_id' => $archived->id, 'user_id' => $guardian->id]);
        $revoked = Learner::factory()->create();
        Guardianship::factory()->create(['learner_id' => $revoked->id, 'user_id' => $guardian->id, 'status' => 'revoked']);
        $this->actingAs($guardian);

        foreach ([$stranger, $archived, $revoked] as $notAllowed) {
            try {
                $this->actions()->enter($guardian, $notAllowed->public_id, 'en');
                $this->fail('Must be refused.');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('learner', $e->errors());
            }
        }
        foreach (['fr', 'xx', ''] as $bad) {
            try {
                $this->actions()->enter($guardian, $own->public_id, $bad);
                $this->fail("[{$bad}] must be refused.");
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('locale', $e->errors());
            }
        }
        $this->assertFalse(app(LearnerMode::class)->active());

        $this->actions()->enter($guardian, $own->public_id, 'rw');
        $this->assertSame(['learner_id' => $own->id, 'locale' => 'rw'], array_intersect_key((array) app(LearnerMode::class)->current(), ['learner_id' => 1, 'locale' => 1]));
        $this->assertContains('learner_mode.entered', AuditLog::query()->pluck('action')->all());
    }

    public function test_the_language_choice_changes_nothing_on_the_childs_profile(): void
    {
        [$guardian, $learner] = $this->guardianWithChild();
        $before = $learner->fresh()->getAttributes();

        $this->enterLearnerMode($guardian, $learner, 'rw');

        $this->assertSame($before, $learner->fresh()->getAttributes());
    }

    // ---- the gate

    public function test_a_child_in_learner_mode_cannot_reach_the_rest_of_the_portal(): void
    {
        [$guardian, $learner] = $this->guardianWithChild();
        $this->playableActivity();
        $this->enterLearnerMode($guardian, $learner);

        foreach (['/app', '/app/children', '/app/children/'.$learner->public_id, '/app/learn', '/app/curriculum', '/app/content'] as $url) {
            $this->get($url)->assertRedirect(route('learn.home'));
        }
        $this->post('/logout')->assertRedirect(route('learn.home'));
        $this->assertAuthenticatedAs($guardian);

        $this->get('/learn')->assertOk();
        $this->get('/learn/grown-ups')->assertOk();
    }

    public function test_outside_learner_mode_the_learner_area_is_closed(): void
    {
        [$guardian] = $this->guardianWithChild();
        $this->actingAs($guardian);

        $this->get('/learn')->assertForbidden();
        $this->get('/learn/grown-ups')->assertForbidden();
        $this->get('/app/children')->assertOk();
    }

    public function test_withdrawing_consent_ends_learner_mode_at_once(): void
    {
        [$guardian, $learner] = $this->guardianWithChild();
        $this->enterLearnerMode($guardian, $learner);
        $this->get('/learn')->assertOk();

        $learner->forceFill(['status' => Learner::STATUS_ARCHIVED])->save();

        $this->get('/learn')->assertForbidden();
        $this->assertFalse(app(LearnerMode::class)->active());
        $this->get('/app/children')->assertOk();
    }

    public function test_a_revoked_guardianship_ends_learner_mode_at_once(): void
    {
        [$guardian, $learner] = $this->guardianWithChild();
        $this->enterLearnerMode($guardian, $learner);

        Guardianship::query()->where('user_id', $guardian->id)->update(['status' => 'revoked']);

        $this->get('/learn')->assertForbidden();
    }

    // ---- leaving

    public function test_the_pin_is_the_way_out_and_a_wrong_pin_is_not(): void
    {
        [$guardian, $learner] = $this->guardianWithChild('Little Demo', '2468');
        $this->enterLearnerMode($guardian, $learner);

        $this->post('/learn/grown-ups', ['pin' => '0000'])->assertSessionHasErrors('pin');
        $this->assertTrue(app(LearnerMode::class)->active());
        $this->assertContains('learner_mode.pin_failed', AuditLog::query()->pluck('action')->all());

        $this->post('/learn/grown-ups', ['pin' => '2468'])->assertRedirect(route('guardian.learn'));
        $this->assertFalse(app(LearnerMode::class)->active());
        $this->assertContains('learner_mode.exited', AuditLog::query()->pluck('action')->all());
        $this->get('/app/children')->assertOk();
    }

    public function test_pin_guessing_is_throttled_even_with_the_right_pin_afterwards(): void
    {
        [$guardian, $learner] = $this->guardianWithChild('Little Demo', '2468');
        RateLimiter::clear('learner-pin:'.$guardian->id);
        $this->enterLearnerMode($guardian, $learner);

        for ($i = 0; $i < LearnerModeActions::MAX_PIN_ATTEMPTS; $i++) {
            $this->post('/learn/grown-ups', ['pin' => '000'.$i])->assertSessionHasErrors('pin');
        }

        $this->post('/learn/grown-ups', ['pin' => '2468'])->assertSessionHasErrors('pin');
        $this->assertTrue(app(LearnerMode::class)->active(), 'A child guessing cannot get out.');
    }

    public function test_the_exit_page_requires_learner_mode_and_a_pin_value(): void
    {
        [$guardian, $learner] = $this->guardianWithChild();
        $this->actingAs($guardian);
        $this->post('/learn/grown-ups', ['pin' => '1234'])->assertForbidden();

        $this->enterLearnerMode($guardian, $learner);
        $this->post('/learn/grown-ups', [])->assertSessionHasErrors('pin');
    }

    public function test_the_player_speaks_the_childs_language_but_the_pin_page_speaks_the_grown_ups(): void
    {
        [$guardian, $learner] = $this->guardianWithChild();
        $this->enterLearnerMode($guardian, $learner, 'rw');
        $guardian->forceFill(['locale' => 'en'])->save();

        $this->get('/learn')->assertOk()->assertSee('Muraho')->assertSee('html lang="rw"', false);
        $this->get('/learn/grown-ups')->assertOk()->assertSee('Enter your PIN')->assertSee('html lang="en"', false);
    }

    public function test_the_start_page_is_for_grown_ups_with_children(): void
    {
        $this->get('/app/learn')->assertRedirect('/login');
        [$guardian] = $this->guardianWithChild('Little Demo');
        $this->actingAs($guardian)->get('/app/learn')->assertOk()->assertSee('Little Demo')->assertSee('Start learner mode');

        $noPin = User::factory()->create();
        $this->actingAs($noPin)->get('/app/learn')->assertOk()->assertSee('Choose a grown-up PIN');
        $this->assertSame(1, Language::query()->where('code', 'en')->where('is_content_language', true)->count());
    }
}
