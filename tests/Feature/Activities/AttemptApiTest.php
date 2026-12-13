<?php

declare(strict_types=1);

namespace Tests\Feature\Activities;

use App\Modules\Activities\Actions\ManageActivity;
use App\Modules\Activities\Actions\PublishActivity;
use App\Modules\Activities\Models\Activity;
use App\Modules\Activities\Models\ActivityAttempt;
use App\Modules\Activities\Models\ActivityAttemptResponse;
use App\Modules\Content\Models\ContentItem;
use App\Modules\Identity\Models\User;
use App\Modules\People\Models\Guardianship;
use App\Modules\People\Models\Learner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\Support\BuildsActivities;
use Tests\TestCase;

/** What the browser reports is checked, recomputed and stored once. */
final class AttemptApiTest extends TestCase
{
    use BuildsActivities, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->enableContentLanguages('en', 'rw');
    }

    /** @return array{0: User, 1: Learner, 2: Activity, 3: list<ContentItem>} a child already in learner mode */
    private function inPlay(): array
    {
        [$activity, , $items] = $this->playableActivity('picture_to_word', 4, 3);
        [$guardian, $learner] = $this->guardianWithChild();
        $this->enterLearnerMode($guardian, $learner);

        return [$guardian, $learner, $activity, $items];
    }

    /**
     * @param  list<ContentItem>  $items
     * @param  array<string, mixed>  $override
     * @return array<string, mixed>
     */
    private function payload(Activity $activity, array $items, array $override = []): array
    {
        return [...[
            'client_uuid' => (string) Str::uuid(), 'activity' => $activity->public_id, 'version' => 1, 'outcome' => 'completed', 'duration_seconds' => 42,
            'responses' => collect($items)->take(3)->values()->map(fn (ContentItem $i, int $n): array => ['sequence' => $n + 1, 'target' => $i->id, 'chosen' => $i->id, 'tries' => 1])->all(),
        ], ...$override];
    }

    public function test_a_finished_play_through_is_stored_for_the_right_child_and_language(): void
    {
        [, $learner, $activity, $items] = $this->inPlay();

        $this->postJson('/learn/attempts', $this->payload($activity, $items))->assertCreated()->assertJson(['ok' => true]);

        $attempt = ActivityAttempt::query()->firstOrFail();
        $this->assertSame($learner->id, $attempt->learner_id);
        $this->assertSame('en', $attempt->content_locale);
        $this->assertSame([3, 3, 'completed', 42], [$attempt->questions_total, $attempt->questions_correct, $attempt->outcome, $attempt->duration_seconds]);
        $this->assertSame(3, ActivityAttemptResponse::query()->where('activity_attempt_id', $attempt->id)->count());
    }

    public function test_correctness_is_recomputed_on_the_server_not_taken_from_the_browser(): void
    {
        [, , $activity, $items] = $this->inPlay();
        $responses = [
            ['sequence' => 1, 'target' => $items[0]->id, 'chosen' => $items[0]->id, 'tries' => 1],
            ['sequence' => 2, 'target' => $items[1]->id, 'chosen' => $items[2]->id, 'tries' => 2, 'is_correct' => true, 'correct' => true],   // a lie
        ];

        $this->postJson('/learn/attempts', $this->payload($activity, $items, ['responses' => $responses]))->assertCreated();

        $attempt = ActivityAttempt::query()->firstOrFail();
        $this->assertSame([2, 1], [$attempt->questions_total, $attempt->questions_correct]);
        $this->assertSame([true, false], ActivityAttemptResponse::query()->orderBy('sequence')->pluck('is_correct')->map(fn ($v) => (bool) $v)->all());
    }

    public function test_sending_the_same_attempt_twice_stores_it_once(): void
    {
        [, , $activity, $items] = $this->inPlay();
        $payload = $this->payload($activity, $items);

        $this->postJson('/learn/attempts', $payload)->assertCreated();
        $this->postJson('/learn/attempts', $payload)->assertOk();
        $this->postJson('/learn/attempts', $payload)->assertOk();

        $this->assertSame(1, ActivityAttempt::query()->count());
        $this->assertSame(3, ActivityAttemptResponse::query()->count());
    }

    public function test_another_childs_attempt_id_cannot_be_reused_or_probed(): void
    {
        [, , $activity, $items] = $this->inPlay();
        $payload = $this->payload($activity, $items);
        $this->postJson('/learn/attempts', $payload)->assertCreated();

        [$otherGuardian, $otherChild] = $this->guardianWithChild('Other child');
        $this->enterLearnerMode($otherGuardian, $otherChild);

        $this->postJson('/learn/attempts', $payload)->assertUnprocessable();
        $this->assertSame(1, ActivityAttempt::query()->count());
        $this->assertSame(1, ActivityAttempt::query()->where('learner_id', '!=', $otherChild->id)->count(), 'The first child keeps their record.');
    }

    public function test_an_abandoned_play_is_recorded_as_such(): void
    {
        [, , $activity, $items] = $this->inPlay();

        $this->postJson('/learn/attempts', $this->payload($activity, $items, ['outcome' => 'abandoned']))->assertCreated();

        $this->assertSame('abandoned', ActivityAttempt::query()->firstOrFail()->outcome);
    }

    public function test_it_is_refused_outside_learner_mode(): void
    {
        $this->playableActivity();
        [$guardian] = $this->guardianWithChild();
        $this->actingAs($guardian);

        $this->postJson('/learn/attempts', ['client_uuid' => (string) Str::uuid()])->assertUnprocessable();
        $this->assertSame(0, ActivityAttempt::query()->count());

        $this->app['auth']->logout();
        $this->postJson('/learn/attempts', [])->assertUnauthorized();
    }

    public function test_invalid_payloads_are_rejected_and_store_nothing(): void
    {
        [, , $activity, $items] = $this->inPlay();
        $stranger = $this->publishedWordItem('Not in this activity', 200);

        $cases = [
            'bad uuid' => ['client_uuid' => 'not-a-uuid'],
            'unknown activity' => ['activity' => str_repeat('0', 26)],
            'bad outcome' => ['outcome' => 'won'],
            'negative duration' => ['duration_seconds' => -5],
            'absurd duration' => ['duration_seconds' => 999999],
            'no responses key' => ['responses' => null],
            'too many responses' => ['responses' => array_fill(0, 11, ['sequence' => 1, 'target' => $items[0]->id, 'chosen' => $items[0]->id, 'tries' => 1])],
            'target outside the activity' => ['responses' => [['sequence' => 1, 'target' => $stranger->id, 'chosen' => $items[0]->id, 'tries' => 1]]],
            'chosen outside the activity' => ['responses' => [['sequence' => 1, 'target' => $items[0]->id, 'chosen' => $stranger->id, 'tries' => 1]]],
            'duplicate sequence' => ['responses' => [['sequence' => 1, 'target' => $items[0]->id, 'chosen' => $items[0]->id, 'tries' => 1], ['sequence' => 1, 'target' => $items[1]->id, 'chosen' => $items[1]->id, 'tries' => 1]]],
            'zero tries' => ['responses' => [['sequence' => 1, 'target' => $items[0]->id, 'chosen' => $items[0]->id, 'tries' => 0]]],
            'a version that is not the live one' => ['version' => 7],
        ];

        foreach ($cases as $label => $override) {
            $status = $this->postJson('/learn/attempts', $this->payload($activity, $items, $override))->getStatusCode();
            $this->assertSame(422, $status, "Case [{$label}] must be rejected.");
        }

        $this->assertSame(0, ActivityAttempt::query()->count());
        $this->assertSame(0, ActivityAttemptResponse::query()->count());
    }

    public function test_the_language_comes_from_the_session_not_the_request(): void
    {
        [, , $activity, $items] = $this->inPlay();

        $this->postJson('/learn/attempts', $this->payload($activity, $items, ['content_locale' => 'rw', 'learner_id' => 999, 'learner' => 999]))->assertCreated();

        $attempt = ActivityAttempt::query()->firstOrFail();
        $this->assertSame('en', $attempt->content_locale);
        $this->assertNotSame(999, $attempt->learner_id);
    }

    public function test_it_stops_when_consent_is_withdrawn(): void
    {
        [, $learner, $activity, $items] = $this->inPlay();
        $learner->forceFill(['status' => 'archived'])->save();

        $this->postJson('/learn/attempts', $this->payload($activity, $items))->assertUnprocessable();
        $this->assertSame(0, ActivityAttempt::query()->count());
    }

    public function test_an_attempt_cannot_be_recorded_for_a_child_the_adult_does_not_look_after(): void
    {
        [$guardian, , $activity, $items] = $this->inPlay();

        // The adult's guardianship ends while the page is open: nothing may be written.
        Guardianship::query()->where('user_id', $guardian->id)->update(['status' => 'revoked']);

        $this->postJson('/learn/attempts', $this->payload($activity, $items))->assertUnprocessable();
        $this->assertSame(0, ActivityAttempt::query()->count());
    }

    public function test_a_newly_published_version_makes_the_old_page_reload(): void
    {
        [, , $activity, $items] = $this->inPlay();
        $v2 = app(ManageActivity::class)->newVersion($this->author(), $activity);
        app(PublishActivity::class)->publish($this->author(), $v2->fresh());

        $this->postJson('/learn/attempts', $this->payload($activity, $items, ['version' => 1]))->assertUnprocessable()->assertSee('updated');
        $this->postJson('/learn/attempts', $this->payload($activity, $items, ['version' => 2]))->assertCreated();
    }

    public function test_the_attempt_holds_no_personal_text(): void
    {
        $columns = Schema::getColumnListing('activity_attempts');

        $this->assertEqualsCanonicalizing(
            ['id', 'public_id', 'client_uuid', 'learner_id', 'activity_version_id', 'content_locale', 'occurred_at', 'duration_seconds', 'outcome', 'questions_total', 'questions_correct', 'created_at', 'updated_at'],
            $columns,
            'A column was added to activity_attempts. It needs a privacy review.',
        );
        $this->assertSame(
            ['id', 'activity_attempt_id', 'sequence', 'target_item_id', 'chosen_item_id', 'is_correct', 'tries', 'created_at', 'updated_at'],
            Schema::getColumnListing('activity_attempt_responses'),
        );
    }
}
