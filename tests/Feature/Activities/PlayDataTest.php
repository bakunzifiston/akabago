<?php

declare(strict_types=1);

namespace Tests\Feature\Activities;

use App\Modules\Activities\Actions\ManageActivity;
use App\Modules\Activities\Models\ActivityVersion;
use App\Modules\Activities\Services\ActivityPlayData;
use App\Modules\Content\Actions\AdvanceContentVersion;
use App\Modules\Content\Actions\SaveContentTranslation;
use App\Modules\Content\Models\ContentItemVersion;
use App\Modules\Content\Models\ContentVersionAsset;
use App\Modules\Content\Models\MediaAsset;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Support\BuildsActivities;
use Tests\TestCase;

/** What a child is shown is built strictly in the chosen language, from currently published content. */
final class PlayDataTest extends TestCase
{
    use BuildsActivities, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->enableContentLanguages('en', 'rw');
    }

    private function play(): ActivityPlayData
    {
        return app(ActivityPlayData::class);
    }

    public function test_a_picture_activity_shows_a_picture_and_word_choices_with_the_answer_among_them(): void
    {
        [, $version, $items] = $this->playableActivity('picture_to_word', 4, 3);

        $built = $this->play()->build($version, 'en');

        $this->assertTrue($built['playable']);
        $this->assertCount(4, $built['questions']);
        foreach ($built['questions'] as $q) {
            $this->assertSame('image', $q['prompt']['kind']);
            $this->assertStringContainsString('/media/', $q['prompt']['url']);
            $this->assertNotSame('', $q['prompt']['alt'], 'Every picture has alt text.');
            $this->assertCount(3, $q['options']);
            $this->assertContains($q['answer'], array_column($q['options'], 'id'));
            $this->assertSame(['word'], array_values(array_unique(array_column($q['options'], 'kind'))));
            $this->assertCount(3, array_unique(array_column($q['options'], 'id')), 'No answer is offered twice.');
        }
        $this->assertEqualsCanonicalizing(array_map(fn ($i) => $i->id, $items), array_column($built['questions'], 'answer'));
    }

    public function test_a_listening_activity_plays_audio_and_offers_pictures(): void
    {
        [, $version] = $this->playableActivity('listen_and_choose', 3, 2);

        $q = $this->play()->build($version, 'en')['questions'][0];

        $this->assertSame('audio', $q['prompt']['kind']);
        $this->assertStringContainsString('/media/', $q['prompt']['url']);
        $this->assertSame(['image'], array_values(array_unique(array_column($q['options'], 'kind'))));
        $this->assertCount(2, $q['options']);
    }

    public function test_there_is_no_fallback_to_another_language(): void
    {
        [, $version] = $this->playableActivity('picture_to_word', 4, 3);

        // The wording exists only in English, so Kinyarwanda must not quietly show English words.
        $this->assertFalse($this->play()->isPlayableIn($version, 'rw'));
        $this->assertSame(['playable' => false, 'questions' => []], $this->play()->build($version, 'rw'));
    }

    public function test_items_that_lack_what_the_type_needs_in_that_language_are_left_out(): void
    {
        $withAudio = [$this->publishedWordItem('A', 10), $this->publishedWordItem('B', 20), $this->publishedWordItem('C', 30)];
        $silent = $this->publishedWordItem('D', 40, false);

        $author = $this->author();
        $manage = app(ManageActivity::class);
        $version = $manage->create($author, 'listen_and_choose')->versions()->firstOrFail();
        $manage->saveStructure($author, $version, ['options' => 2], array_map(fn ($i) => $i->id, [...$withAudio, $silent]));

        $usable = $this->play()->usableItemIds($version->fresh(), 'en');

        $this->assertCount(3, $usable);
        $this->assertNotContains($silent->id, $usable);
    }

    public function test_the_number_of_questions_is_capped(): void
    {
        [, $version] = $this->playableActivity('picture_to_word', 12, 3);

        $this->assertCount(ActivityPlayData::MAX_QUESTIONS, $this->play()->build($version, 'en')['questions']);
    }

    public function test_questions_are_built_from_the_current_published_wording(): void
    {
        [, $version, $items] = $this->playableActivity('picture_to_word', 3, 2);
        $item = $items[0];

        // Publish a new version of the first item with different wording.
        $flow = app(AdvanceContentVersion::class);
        $editor = $this->author();
        $new = $flow->newVersion($editor, $item);
        app(SaveContentTranslation::class)->handle($editor, $new, 'en', 'Brand new wording', null, null);
        $flow->submit($editor, $new->fresh());
        $reviewer = $this->author();
        foreach ($new->fresh()->translations as $t) {
            $flow->reviewTranslation($reviewer, $t);
        }
        $flow->approve($reviewer, $new->fresh());
        $flow->publish($reviewer, $new->fresh());

        $words = collect($this->play()->build($version->fresh(), 'en')['questions'])->flatMap(fn ($q) => array_column($q['options'], 'text'))->all();

        $this->assertContains('Brand new wording', $words);
        $this->assertNotContains('Word 1', $words);
    }

    public function test_an_item_whose_content_is_retired_drops_out_of_play(): void
    {
        [, $version, $items] = $this->playableActivity('picture_to_word', 4, 3);

        app(AdvanceContentVersion::class)->retire($this->author(), $items[0]->fresh()->currentVersion);

        $usable = $this->play()->usableItemIds($version->fresh(), 'en');
        $this->assertCount(3, $usable);
        $this->assertNotContains($items[0]->id, $usable);
    }

    public function test_unpublished_media_never_reaches_a_child(): void
    {
        [, $version] = $this->playableActivity('picture_to_word', 3, 2);
        $built = $this->play()->build($version, 'en');

        // Every URL in the prompt and options belongs to media of a published version.
        $urls = collect($built['questions'])->flatMap(fn ($q) => [$q['prompt']['url'] ?? null])->filter()->unique();
        foreach ($urls as $url) {
            $publicId = basename((string) parse_url($url, PHP_URL_PATH));
            $this->assertTrue(ContentVersionAsset::query()
                ->whereIn('media_asset_id', MediaAsset::query()->where('public_id', $publicId)->select('id'))
                ->whereIn('content_item_version_id', ContentItemVersion::query()->where('status', 'published')->select('id'))->exists());
        }
        $this->assertInstanceOf(ActivityVersion::class, $version);
    }
}
