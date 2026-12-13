<?php

declare(strict_types=1);

namespace Tests\Feature\Activities;

use App\Modules\Activities\Actions\ManageActivity;
use App\Modules\Activities\Actions\PublishActivity;
use App\Modules\Activities\Livewire\ActivityEditorPage;
use App\Modules\Activities\Livewire\ActivityLibraryPage;
use App\Modules\Activities\Livewire\ChildPractice;
use App\Modules\Activities\Livewire\GuardianLearnPage;
use App\Modules\Activities\Models\Activity;
use App\Modules\Activities\Models\ActivityAttempt;
use App\Modules\Identity\Enums\PlatformRole;
use App\Modules\Identity\Models\User;
use App\Modules\People\Actions\DeleteLearner;
use App\Modules\People\Models\Guardianship;
use App\Modules\People\Models\Learner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\Support\BuildsActivities;
use Tests\TestCase;

final class ActivityPagesTest extends TestCase
{
    use BuildsActivities, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->enableContentLanguages('en', 'rw');
    }

    public function test_the_childs_home_lists_only_what_is_playable_in_the_chosen_language(): void
    {
        $this->playableActivity();
        [$guardian, $learner] = $this->guardianWithChild('Little Demo');

        $this->enterLearnerMode($guardian, $learner, 'en');
        $this->get('/learn')->assertOk()->assertSee('Hello, Little Demo!')->assertSee('Fictional activity');

        $this->enterLearnerMode($guardian, $learner, 'rw');
        $this->get('/learn')->assertOk()->assertDontSee('Fictional activity')->assertSee('Nta cyo gukina');
    }

    public function test_the_play_page_carries_the_questions_and_nothing_private(): void
    {
        [$activity] = $this->playableActivity();
        [$guardian, $learner] = $this->guardianWithChild('Little Demo');
        $this->enterLearnerMode($guardian, $learner);

        $html = (string) $this->get('/learn/activity/'.$activity->public_id)->assertOk()->assertSee('Fictional activity')->assertSee('id="player"', false)->getContent();

        $this->assertStringContainsString('\\/media\\/', $html);
        $this->assertStringNotContainsString($guardian->email, $html);
        $this->assertStringNotContainsString('pin_hash', $html);
        $this->assertDoesNotMatchRegularExpression('#https?://(?!localhost|127\.0\.0\.1)#', preg_replace('#<(meta|link)[^>]*>#', '', $html) ?? '', 'The player must make no external requests.');
    }

    public function test_play_urls_for_unknown_unplayable_or_retired_activities_do_not_work(): void
    {
        [$activity, $version] = $this->playableActivity();
        [$guardian, $learner] = $this->guardianWithChild();

        $this->enterLearnerMode($guardian, $learner, 'rw');   // no Kinyarwanda wording exists
        $this->get('/learn/activity/'.$activity->public_id)->assertRedirect(route('learn.home'));

        $this->enterLearnerMode($guardian, $learner, 'en');
        $this->get('/learn/activity/'.str_repeat('0', 26))->assertNotFound();

        app(PublishActivity::class)->retire($this->author(), $version);
        $this->get('/learn/activity/'.$activity->public_id)->assertNotFound();
    }

    public function test_the_guardian_sees_a_plain_practice_summary_and_nobody_else_does(): void
    {
        [$activity, $version, $items] = $this->playableActivity();
        [$guardian, $learner] = $this->guardianWithChild();
        ActivityAttempt::query()->create([
            'client_uuid' => (string) Str::uuid(), 'learner_id' => $learner->id, 'activity_version_id' => $version->id,
            'content_locale' => 'en', 'occurred_at' => now(), 'duration_seconds' => 60, 'outcome' => 'completed', 'questions_total' => 4, 'questions_correct' => 4,
        ]);

        Livewire::actingAs($guardian)->test(ChildPractice::class, ['learnerId' => $learner->public_id])
            ->assertSee('Played 1 time(s)')->assertSee('Fictional activity')->assertSee('4 questions')->assertDontSee('score')->assertDontSee('%');

        $this->actingAs($guardian)->get('/app/children/'.$learner->public_id)->assertOk()->assertSee('Practice');

        foreach ([User::factory()->create(), $this->author()] as $other) {
            Livewire::actingAs($other)->test(ChildPractice::class, ['learnerId' => $learner->public_id])->assertNotFound();
        }
    }

    public function test_deleting_a_child_deletes_everything_they_played(): void
    {
        [, $version] = $this->playableActivity();
        [$guardian, $learner] = $this->guardianWithChild();
        $attempt = ActivityAttempt::query()->create([
            'client_uuid' => (string) Str::uuid(), 'learner_id' => $learner->id, 'activity_version_id' => $version->id,
            'content_locale' => 'en', 'occurred_at' => now(), 'duration_seconds' => 10, 'outcome' => 'completed', 'questions_total' => 1, 'questions_correct' => 1,
        ]);
        DB::table('activity_attempt_responses')->insert([
            'activity_attempt_id' => $attempt->id, 'sequence' => 1, 'target_item_id' => $version->items()->firstOrFail()->content_item_id,
            'chosen_item_id' => $version->items()->firstOrFail()->content_item_id, 'is_correct' => true, 'tries' => 1,
        ]);

        app(DeleteLearner::class)->handle($guardian, $learner);

        $this->assertSame(0, ActivityAttempt::query()->count());
        $this->assertSame(0, DB::table('activity_attempt_responses')->count());
        $this->assertNull(Learner::query()->find($learner->id));
    }

    public function test_the_start_page_enters_learner_mode_and_sets_the_pin(): void
    {
        [$guardian, $learner] = $this->guardianWithChild();

        Livewire::actingAs($guardian)->test(GuardianLearnPage::class)
            ->set('learner', $learner->public_id)->set('locale', 'en')->call('start')->assertRedirect(route('learn.home'));

        $noPin = User::factory()->create();
        Livewire::actingAs($noPin)->test(GuardianLearnPage::class)
            ->set('current_password', 'password-for-tests-only')->set('pin', '2468')->set('pin_confirmation', '2468')->call('setPin')->assertHasNoErrors()->assertSee('PIN saved');
        $this->assertNotNull($noPin->fresh()->pin_hash);

        Livewire::actingAs($noPin)->test(GuardianLearnPage::class)->set('current_password', 'wrong')->set('pin', '1357')->set('pin_confirmation', '1357')->call('setPin')->assertHasErrors(['current_password']);
    }

    public function test_activity_screens_are_for_content_staff_with_read_only_for_platform_admins(): void
    {
        [$activity] = $this->playableActivity();

        $this->get('/app/activities')->assertRedirect('/login');
        $this->actingAs(User::factory()->create())->get('/app/activities')->assertForbidden();
        $this->actingAs($this->roleUser(PlatformRole::PlatformAdmin))->get('/app/activities')->assertOk()->assertDontSee('Create activity');
        $this->actingAs($this->author())->get('/app/activities')->assertOk()->assertSee('Create activity')->assertSee('Fictional activity');
        $this->actingAs(User::factory()->create())->get('/app/activities/'.$activity->public_id)->assertForbidden();
    }

    public function test_an_activity_can_be_built_and_published_through_the_pages(): void
    {
        $items = [$this->publishedWordItem('Alpha', 10), $this->publishedWordItem('Beta', 20), $this->publishedWordItem('Gamma', 30)];
        $author = $this->author();

        $created = Livewire::actingAs($author)->test(ActivityLibraryPage::class)->set('activity_type', 'picture_to_word')->call('create')->assertRedirect();
        $activity = Activity::query()->firstOrFail();

        $page = Livewire::actingAs($author)->test(ActivityEditorPage::class, ['activityId' => $activity->public_id])
            ->set('options', 2)->set('item_ids', array_map(fn ($i) => (string) $i->id, $items))->call('saveStructure')->assertHasNoErrors()
            ->set('tr_locale', 'en')->set('tr_title', 'Page-built activity')->call('saveTranslation')->assertHasNoErrors()->assertSee('Playable in: en');

        $page->call('publish')->assertHasErrors(['version'])->assertSee('cannot publish');   // the author cannot publish their own work

        Livewire::actingAs($this->author())->test(ActivityEditorPage::class, ['activityId' => $activity->public_id])
            ->call('publish')->assertHasNoErrors()->assertSee('Children can now play it');

        $this->assertNotNull($activity->fresh()->current_version_id);
        $this->assertInstanceOf(ManageActivity::class, app(ManageActivity::class));
    }

    public function test_the_navigation_shows_learn_to_grown_ups_with_children_and_activities_to_staff(): void
    {
        [$guardian] = $this->guardianWithChild();
        $this->actingAs($guardian)->get('/app')->assertSee('Learn together')->assertDontSee('Activities');
        $this->actingAs($this->author())->get('/app')->assertSee('Activities')->assertDontSee('Learn together');
        $this->assertSame(1, Guardianship::query()->where('user_id', $guardian->id)->count());
    }
}
