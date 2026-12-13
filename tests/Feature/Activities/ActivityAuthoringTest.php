<?php

declare(strict_types=1);

namespace Tests\Feature\Activities;

use App\Modules\Activities\Actions\ManageActivity;
use App\Modules\Activities\Actions\PublishActivity;
use App\Modules\Activities\Models\Activity;
use App\Modules\Activities\Models\ActivityTranslation;
use App\Modules\Activities\Models\ActivityVersion;
use App\Modules\Identity\Enums\PlatformRole;
use App\Modules\Identity\Models\User;
use App\Support\Audit\AuditLog;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use LogicException;
use Tests\Support\BuildsActivities;
use Tests\TestCase;

final class ActivityAuthoringTest extends TestCase
{
    use BuildsActivities, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->enableContentLanguages('en', 'rw');
    }

    public function test_only_content_admins_and_the_super_admin_can_create_activities_of_a_known_type(): void
    {
        foreach ([$this->roleUser(PlatformRole::PlatformAdmin), User::factory()->create(), User::factory()->suspended()->create()] as $user) {
            try {
                app(ManageActivity::class)->create($user, 'picture_to_word');
                $this->fail('Must be denied.');
            } catch (AuthorizationException) {
                $this->addToAssertionCount(1);
            }
        }

        try {
            app(ManageActivity::class)->create($this->author(), 'flying_carpet');
            $this->fail('An unregistered type must be refused.');
        } catch (ValidationException) {
            $this->addToAssertionCount(1);
        }

        $activity = app(ManageActivity::class)->create($this->author(), 'listen_and_choose');
        $this->assertMatchesRegularExpression('/^AC-[A-HJ-NP-Z2-9]{8}$/', $activity->activity_code);
        $this->assertSame('draft', $activity->versions()->firstOrFail()->status);
        $this->assertContains('activity.created', AuditLog::query()->pluck('action')->all());
    }

    public function test_the_answer_count_must_be_between_two_and_four(): void
    {
        $author = $this->author();
        $activity = app(ManageActivity::class)->create($author, 'picture_to_word');
        $version = $activity->versions()->firstOrFail();

        foreach ([1, 0, 5, 'many', null] as $bad) {
            try {
                app(ManageActivity::class)->saveStructure($author, $version, ['options' => $bad], []);
                $this->fail('Options ['.json_encode($bad).'] must be refused.');
            } catch (ValidationException) {
                $this->addToAssertionCount(1);
            }
        }

        foreach ([2, 3, 4] as $ok) {
            app(ManageActivity::class)->saveStructure($author, $version->fresh(), ['options' => $ok], []);
            $this->assertSame($ok, $version->fresh()->config['options']);
        }
    }

    public function test_only_items_with_a_published_version_can_be_chosen(): void
    {
        $author = $this->author();
        $published = $this->publishedWordItem('Live', 10);
        [$draftItem] = $this->draftItem($author);
        $version = app(ManageActivity::class)->create($author, 'picture_to_word')->versions()->firstOrFail();

        app(ManageActivity::class)->saveStructure($author, $version, ['options' => 2], [$published->id]);
        $this->assertSame([$published->id], $version->items()->pluck('content_item_id')->map(fn ($i) => (int) $i)->all());

        foreach ([[$draftItem->id], [$published->id, 999999]] as $bad) {
            try {
                app(ManageActivity::class)->saveStructure($author, $version->fresh(), ['options' => 2], $bad);
                $this->fail('An unpublished or unknown item must be refused.');
            } catch (ValidationException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_titles_need_an_enabled_content_language(): void
    {
        $author = $this->author();
        $version = app(ManageActivity::class)->create($author, 'picture_to_word')->versions()->firstOrFail();

        foreach (['fr', 'xx', ''] as $bad) {
            try {
                app(ManageActivity::class)->saveTranslation($author, $version, $bad, 'Titre', null);
                $this->fail("[{$bad}] must be refused.");
            } catch (ValidationException) {
                $this->addToAssertionCount(1);
            }
        }

        $t = app(ManageActivity::class)->saveTranslation($author, $version, 'rw', "  Gukina\x07  ", '   ');
        $this->assertSame('Gukina', $t->title);
        $this->assertNull($t->instructions);
    }

    public function test_a_complete_activity_is_published_by_a_second_person(): void
    {
        [$activity, $version] = $this->playableActivity();

        $this->assertSame('published', $version->status);
        $this->assertSame($version->id, $activity->current_version_id);
        $this->assertNotNull($version->published_at);
        $this->assertContains('activity_version.published', AuditLog::query()->pluck('action')->all());
    }

    public function test_the_author_and_last_editor_cannot_publish(): void
    {
        $author = $this->author();
        $editor = $this->author();
        $items = [$this->publishedWordItem('A', 10), $this->publishedWordItem('B', 20), $this->publishedWordItem('C', 30)];

        $manage = app(ManageActivity::class);
        $activity = $manage->create($author, 'picture_to_word');
        $version = $activity->versions()->firstOrFail();
        $manage->saveStructure($author, $version, ['options' => 2], array_map(fn ($i) => $i->id, $items));
        $manage->saveTranslation($editor, $version->fresh(), 'en', 'Title', null);   // the editor is now the last editor

        foreach ([$author, $editor] as $involved) {
            try {
                app(PublishActivity::class)->publish($involved, $version->fresh());
                $this->fail('A person involved in the activity cannot publish it.');
            } catch (ValidationException $e) {
                $this->assertStringContainsString('cannot publish', implode(' ', $e->errors()['version']));
            }
        }

        app(PublishActivity::class)->publish($this->author(), $version->fresh());
        $this->assertSame('published', $version->fresh()->status);
    }

    public function test_an_activity_that_cannot_be_played_cannot_be_published(): void
    {
        $author = $this->author();
        $manage = app(ManageActivity::class);

        // Not enough items for 3 answers.
        $few = $manage->create($author, 'picture_to_word')->versions()->firstOrFail();
        $manage->saveStructure($author, $few, ['options' => 3], [$this->publishedWordItem('Only', 10)->id]);
        $manage->saveTranslation($author, $few->fresh(), 'en', 'Few', null);

        // A listening activity whose items have pictures but no audio.
        $silent = $manage->create($author, 'listen_and_choose')->versions()->firstOrFail();
        $manage->saveStructure($author, $silent, ['options' => 2], [$this->publishedWordItem('S1', 10, false)->id, $this->publishedWordItem('S2', 20, false)->id]);
        $manage->saveTranslation($author, $silent->fresh(), 'en', 'Silent', null);

        // Plenty of items, but no title at all.
        $untitled = $manage->create($author, 'picture_to_word')->versions()->firstOrFail();
        $manage->saveStructure($author, $untitled, ['options' => 2], [$this->publishedWordItem('U1', 10)->id, $this->publishedWordItem('U2', 20)->id]);

        foreach ([$few, $silent, $untitled] as $version) {
            try {
                app(PublishActivity::class)->publish($this->author(), $version->fresh());
                $this->fail('An unplayable activity must not be published.');
            } catch (ValidationException $e) {
                $this->assertStringContainsString('cannot be played yet', implode(' ', $e->errors()['version']));
            }
            $this->assertSame('draft', $version->fresh()->status);
        }
    }

    public function test_playability_is_judged_per_language(): void
    {
        $author = $this->author();
        // Wording in English only, but the title is written only in Kinyarwanda: nothing is playable anywhere.
        $items = [$this->publishedWordItem('A', 10), $this->publishedWordItem('B', 20)];
        $manage = app(ManageActivity::class);
        $version = $manage->create($author, 'picture_to_word')->versions()->firstOrFail();
        $manage->saveStructure($author, $version, ['options' => 2], array_map(fn ($i) => $i->id, $items));
        $manage->saveTranslation($author, $version->fresh(), 'rw', 'Gukina', null);

        $this->expectException(ValidationException::class);
        app(PublishActivity::class)->publish($this->author(), $version->fresh());
    }

    public function test_a_published_version_is_frozen_and_a_new_version_continues_from_it(): void
    {
        [$activity, $version, $items] = $this->playableActivity();
        $author = $this->author();

        foreach ([
            fn () => $version->update(['config' => ['options' => 2]]),
            fn () => $version->update(['status' => 'draft']),
            fn () => $version->delete(),
            fn () => ActivityTranslation::query()->where('activity_version_id', $version->id)->firstOrFail()->update(['title' => 'Tampered']),
            fn () => $version->items()->firstOrFail()->delete(),
            fn () => app(ManageActivity::class)->saveStructure($author, $version, ['options' => 2], []),
        ] as $i => $attempt) {
            try {
                $attempt();
                $this->fail("Attempt {$i} must be impossible.");
            } catch (LogicException|ValidationException) {
                $this->addToAssertionCount(1);
            }
        }

        $v2 = app(ManageActivity::class)->newVersion($author, $activity);
        $this->assertSame(2, $v2->version_no);
        $this->assertCount(count($items), $v2->items);
        $this->assertSame('Fictional activity', $v2->translations->first()->title);

        try {
            app(ManageActivity::class)->newVersion($author, $activity);
            $this->fail('Only one draft at a time.');
        } catch (ValidationException) {
            $this->addToAssertionCount(1);
        }

        app(PublishActivity::class)->publish($this->author(), $v2->fresh());
        $this->assertSame('retired', $version->fresh()->status);
        $this->assertSame($v2->id, $activity->fresh()->current_version_id);
        $this->assertSame(1, ActivityVersion::query()->where('activity_id', $activity->id)->where('status', 'published')->count());
    }

    public function test_retiring_takes_the_activity_off_the_children_s_list(): void
    {
        [$activity, $version] = $this->playableActivity();

        app(PublishActivity::class)->retire($this->author(), $version);

        $this->assertNull($activity->fresh()->current_version_id);

        $this->expectException(LogicException::class);
        $version->fresh()->update(['config' => ['options' => 2]]);
    }

    public function test_publishing_and_retiring_need_the_right_state_and_role(): void
    {
        [, $version] = $this->playableActivity();

        try {
            app(PublishActivity::class)->publish($this->author(), $version->fresh());
            $this->fail('An already published version cannot be published again.');
        } catch (ValidationException) {
            $this->addToAssertionCount(1);
        }

        foreach ([$this->roleUser(PlatformRole::PlatformAdmin), User::factory()->create()] as $user) {
            try {
                app(PublishActivity::class)->retire($user, $version->fresh());
                $this->fail('Must be denied.');
            } catch (AuthorizationException) {
                $this->addToAssertionCount(1);
            }
        }
        $this->assertSame('published', $version->fresh()->status);
        $this->assertSame(1, Activity::query()->count());
    }
}
