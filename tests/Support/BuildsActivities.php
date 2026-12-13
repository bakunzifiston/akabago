<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Modules\Activities\Actions\LearnerModeActions;
use App\Modules\Activities\Actions\ManageActivity;
use App\Modules\Activities\Actions\PublishActivity;
use App\Modules\Activities\Models\Activity;
use App\Modules\Activities\Models\ActivityVersion;
use App\Modules\Content\Actions\AdvanceContentVersion;
use App\Modules\Content\Actions\AttachMedia;
use App\Modules\Content\Actions\CreateContentItem;
use App\Modules\Content\Actions\SaveContentTranslation;
use App\Modules\Content\Models\ContentItem;
use App\Modules\Content\Services\MediaStorage;
use App\Modules\Identity\Models\User;
use App\Modules\People\Models\Guardianship;
use App\Modules\People\Models\Learner;
use Illuminate\Support\Facades\Hash;

/** FAKE activities, items and children for tests. */
trait BuildsActivities
{
    use BuildsContent;

    /** A distinct tiny picture per colour, so items do not share one file. */
    protected function colourPng(int $r, int $g, int $b): string
    {
        $img = imagecreatetruecolor(16, 16);
        imagefill($img, 0, 0, imagecolorallocate($img, $r, $g, $b));
        ob_start();
        imagepng($img);

        return (string) ob_get_clean();
    }

    /**
     * A PUBLISHED content item with wording and a picture, optionally with audio in `en`.
     *
     * @param  list<string>  $locales  languages the wording exists in
     */
    protected function publishedWordItem(string $title, int $shade, bool $withAudio = true, array $locales = ['en']): ContentItem
    {
        $author = $this->author();
        $reviewer = $this->author();
        $storage = app(MediaStorage::class);

        $item = app(CreateContentItem::class)->handle($author, 'word');
        $version = $item->versions()->firstOrFail();

        foreach ($locales as $locale) {
            app(SaveContentTranslation::class)->handle($author, $version, $locale, $locale === 'en' ? $title : $title.' ('.$locale.')', null, null);
        }

        app(AttachMedia::class)->handle($author, $version, $storage->store($author, $this->colourPng($shade % 256, 60, max(0, min(255, 200 - $shade))), 'p.png'), null, "Picture of {$title}");
        if ($withAudio) {
            // A distinct wav per item, so the same file is not shared.
            $wav = $this->wavBytes().str_repeat("\0", $shade);
            app(AttachMedia::class)->handle($author, $version, $storage->store($author, $wav, 'say.wav'), 'en', null);
        }

        $flow = app(AdvanceContentVersion::class);
        $flow->submit($author, $version);
        foreach ($version->fresh()->translations as $t) {
            $flow->reviewTranslation($reviewer, $t);
        }
        $flow->approve($reviewer, $version->fresh());
        $flow->publish($reviewer, $version->fresh());

        return $item->fresh();
    }

    /**
     * A PUBLISHED, playable activity of the given type over `$count` fresh items, titled in English.
     *
     * @return array{0: Activity, 1: ActivityVersion, 2: list<ContentItem>}
     */
    protected function playableActivity(string $type = 'picture_to_word', int $count = 4, int $options = 3): array
    {
        $items = [];
        foreach (range(1, $count) as $n) {
            $items[] = $this->publishedWordItem("Word {$n}", $n * 20);
        }

        $author = $this->author();
        $manage = app(ManageActivity::class);
        $activity = $manage->create($author, $type);
        $version = $activity->versions()->firstOrFail();
        $manage->saveStructure($author, $version, ['options' => $options], array_map(fn (ContentItem $i): int => $i->id, $items));
        $manage->saveTranslation($author, $version->fresh(), 'en', 'Fictional activity', 'Tap the answer.');
        app(PublishActivity::class)->publish($this->author(), $version->fresh());

        return [$activity->fresh(), $version->fresh(), $items];
    }

    /**
     * A guardian with one active child, a PIN, and a signed-in learner mode ready to start.
     *
     * @return array{0: User, 1: Learner}
     */
    protected function guardianWithChild(string $name = 'Little Demo', string $pin = '1234'): array
    {
        $guardian = User::factory()->create();
        $learner = Learner::factory()->create(['display_name' => $name, 'created_by_user_id' => $guardian->id]);
        Guardianship::factory()->create(['learner_id' => $learner->id, 'user_id' => $guardian->id]);
        $guardian->forceFill(['pin_hash' => Hash::make($pin)])->save();

        return [$guardian->fresh(), $learner];
    }

    protected function enterLearnerMode(User $guardian, Learner $learner, string $locale = 'en'): void
    {
        $this->actingAs($guardian);
        app(LearnerModeActions::class)->enter($guardian, $learner->public_id, $locale);
    }
}
