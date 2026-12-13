<?php

declare(strict_types=1);

namespace Tests\Feature\Content;

use App\Modules\Content\Actions\AdvanceContentVersion;
use App\Modules\Content\Actions\AttachMedia;
use App\Modules\Content\Actions\CreateContentItem;
use App\Modules\Content\Actions\SaveContentTranslation;
use App\Modules\Content\Actions\SetItemSkills;
use App\Modules\Content\Models\ContentItem;
use App\Modules\Content\Models\ContentItemVersion;
use App\Modules\Content\Models\ContentTranslation;
use App\Modules\Content\Models\ContentVersionAsset;
use App\Modules\Content\Services\MediaStorage;
use App\Modules\Curriculum\Actions\ImportFrameworkCsv;
use App\Modules\Curriculum\Models\Language;
use App\Modules\Curriculum\Models\Skill;
use App\Modules\Identity\Enums\PlatformRole;
use App\Modules\Identity\Models\User;
use App\Support\Audit\AuditLog;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use LogicException;
use Tests\Support\BuildsContent;
use Tests\TestCase;

final class ContentWorkflowTest extends TestCase
{
    use BuildsContent, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->enableContentLanguages('en', 'rw');
    }

    private function flow(): AdvanceContentVersion
    {
        return app(AdvanceContentVersion::class);
    }

    public function test_creating_an_item_makes_a_draft_version_one_with_a_generated_code(): void
    {
        $item = app(CreateContentItem::class)->handle($this->author(), 'letter');

        $this->assertMatchesRegularExpression('/^CI-[A-HJ-NP-Z2-9]{8}$/', $item->content_code);
        $version = $item->versions()->firstOrFail();
        $this->assertSame([1, 'draft'], [$version->version_no, $version->status]);
        $this->assertNull($item->current_version_id);
        $this->assertContains('content_item.created', AuditLog::query()->pluck('action')->all());
    }

    public function test_only_content_admins_and_the_super_admin_can_author(): void
    {
        foreach ([$this->roleUser(PlatformRole::PlatformAdmin), User::factory()->create(), User::factory()->suspended()->create()] as $user) {
            try {
                app(CreateContentItem::class)->handle($user, 'word');
                $this->fail('Must be denied.');
            } catch (AuthorizationException) {
                $this->addToAssertionCount(1);
            }
        }
        $this->assertSame(0, ContentItem::query()->count());

        app(CreateContentItem::class)->handle($this->roleUser(PlatformRole::SuperAdmin), 'word');
        $this->assertSame(1, ContentItem::query()->count());
    }

    public function test_item_types_are_limited_to_the_configured_list(): void
    {
        $this->expectException(ValidationException::class);
        app(CreateContentItem::class)->handle($this->author(), 'weapon');
    }

    public function test_wording_needs_an_enabled_content_language(): void
    {
        [, $version, $author] = $this->draftItem();

        foreach (['fr', 'xx', ''] as $bad) {
            try {
                app(SaveContentTranslation::class)->handle($author, $version, $bad, 'Titre', null, null);
                $this->fail("Language [{$bad}] must be refused.");
            } catch (ValidationException) {
                $this->addToAssertionCount(1);
            }
        }

        $this->enableContentLanguages('en');   // rw is enabled from setUp; check a registered but not enabled language
        Language::query()->where('code', 'rw')->update(['is_content_language' => false]);

        $this->expectException(ValidationException::class);
        app(SaveContentTranslation::class)->handle($author, $version, 'rw', 'Ijambo', null, null);
    }

    public function test_wording_is_validated_and_cleaned(): void
    {
        [, $version, $author] = $this->draftItem();
        $save = app(SaveContentTranslation::class);

        foreach ([['', null, null], [str_repeat('x', 201), null, null], ['T', str_repeat('x', 2001), null], ['T', null, str_repeat('x', 201)]] as [$title, $body, $hint]) {
            try {
                $save->handle($author, $version, 'rw', $title, $body, $hint);
                $this->fail('Invalid wording accepted.');
            } catch (ValidationException) {
                $this->addToAssertionCount(1);
            }
        }

        $t = $save->handle($author, $version, 'rw', "  Ijambo\x07  ", '   ', null);
        $this->assertSame('Ijambo', $t->title);
        $this->assertNull($t->body);
    }

    public function test_the_whole_workflow_with_two_people_publishes_a_version(): void
    {
        [$item, $version, $author] = $this->draftItem();
        $reviewer = $this->author();

        $this->flow()->submit($author, $version);
        $this->assertSame('in_review', $version->fresh()->status);

        $t = $version->fresh()->translations->first();
        $this->flow()->reviewTranslation($reviewer, $t);
        $this->flow()->approve($reviewer, $version->fresh());
        $this->assertSame($reviewer->id, $version->fresh()->approved_by_user_id);

        $this->flow()->publish($reviewer, $version->fresh());

        $live = $version->fresh();
        $this->assertSame('published', $live->status);
        $this->assertNotNull($live->published_at);
        $this->assertSame($live->id, $item->fresh()->current_version_id);
        $this->assertEqualsCanonicalizing(
            ['content_version.submitted', 'content_translation.reviewed', 'content_version.approved', 'content_version.published'],
            array_values(array_intersect(AuditLog::query()->pluck('action')->all(), ['content_version.submitted', 'content_translation.reviewed', 'content_version.approved', 'content_version.published'])),
        );
    }

    public function test_the_author_cannot_review_or_approve_their_own_work(): void
    {
        [, $version, $author] = $this->draftItem();
        $this->flow()->submit($author, $version);

        try {
            $this->flow()->reviewTranslation($author, $version->fresh()->translations->first());
            $this->fail('You cannot review wording you wrote.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('translation', $e->errors());
        }

        $other = $this->author();
        $this->flow()->reviewTranslation($other, $version->fresh()->translations->first());

        try {
            $this->flow()->approve($author, $version->fresh());
            $this->fail('The author cannot approve.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('cannot approve', implode(' ', $e->errors()['version']));
        }
        $this->assertSame('in_review', $version->fresh()->status);
    }

    public function test_the_submitter_and_any_wording_author_cannot_approve_either(): void
    {
        [, $version, $author] = $this->draftItem();
        $second = $this->author();
        $third = $this->author();

        // A second person adds Kinyarwanda wording while it is a draft, and a third submits.
        app(SaveContentTranslation::class)->handle($second, $version, 'rw', 'Ijambo', null, null);
        $this->flow()->submit($third, $version->fresh());

        $reviewer = $this->author();
        foreach ($version->fresh()->translations as $t) {
            $this->flow()->reviewTranslation($reviewer, $t);
        }

        foreach ([$author, $second, $third] as $involved) {
            try {
                $this->flow()->approve($involved, $version->fresh());
                $this->fail('A person involved in the version cannot approve it.');
            } catch (ValidationException) {
                $this->addToAssertionCount(1);
            }
        }

        $this->flow()->approve($reviewer, $version->fresh());
        $this->assertSame('approved', $version->fresh()->status);
    }

    public function test_every_language_must_be_reviewed_before_approval(): void
    {
        [, $version, $author] = $this->draftItem();
        app(SaveContentTranslation::class)->handle($author, $version, 'rw', 'Ijambo', null, null);
        $this->flow()->submit($author, $version->fresh());
        $reviewer = $this->author();

        $this->flow()->reviewTranslation($reviewer, $version->fresh()->translations->firstWhere('locale', 'en'));

        $this->expectException(ValidationException::class);
        $this->flow()->approve($reviewer, $version->fresh());
    }

    public function test_a_version_without_wording_cannot_be_submitted(): void
    {
        $author = $this->author();
        $version = app(CreateContentItem::class)->handle($author, 'word')->versions()->firstOrFail();

        $this->expectException(ValidationException::class);
        $this->flow()->submit($author, $version);
    }

    public function test_images_need_alt_text_and_audio_needs_a_language(): void
    {
        [, $version, $author] = $this->draftItem();
        $storage = app(MediaStorage::class);
        $image = $storage->store($author, $this->pngBytes());
        $audio = $storage->store($author, $this->wavBytes());
        $attach = app(AttachMedia::class);

        foreach ([[$image, null, null], [$image, null, ' '], [$audio, null, null], [$audio, 'fr', null]] as [$asset, $locale, $alt]) {
            try {
                $attach->handle($author, $version, $asset, $locale, $alt);
                $this->fail('Incomplete media accepted.');
            } catch (ValidationException) {
                $this->addToAssertionCount(1);
            }
        }

        $attach->handle($author, $version, $image, null, 'A red square');
        $attach->handle($author, $version, $audio, 'en', null);
        $this->assertSame(2, ContentVersionAsset::query()->where('content_item_version_id', $version->id)->count());

        $this->expectException(ValidationException::class);
        $attach->handle($author, $version, $image, null, 'again');   // already attached
    }

    public function test_a_published_version_cannot_be_changed_in_any_way(): void
    {
        [$item, $version, $author] = $this->publishedItem();
        $translation = $version->translations()->firstOrFail();

        foreach ([
            fn () => $translation->update(['title' => 'Tampered']),
            fn () => $translation->delete(),
            fn () => ContentTranslation::query()->create(['content_item_version_id' => $version->id, 'locale' => 'rw', 'title' => 'New']),
            fn () => $version->update(['change_note' => 'edit']),
            fn () => $version->update(['status' => 'draft']),
            fn () => $version->delete(),
            fn () => app(SaveContentTranslation::class)->handle($author, $version, 'en', 'Changed', null, null),
            fn () => $this->attachImage($author, $version),
        ] as $i => $attempt) {
            try {
                $attempt();
                $this->fail("Attempt {$i} must be impossible.");
            } catch (LogicException|ValidationException) {
                $this->addToAssertionCount(1);
            }
        }

        $this->assertSame('Fictional word', $translation->fresh()->title);
        $this->assertSame('published', $version->fresh()->status);
    }

    public function test_only_the_review_mark_can_change_while_in_review(): void
    {
        [, $version, $author] = $this->draftItem();
        $this->flow()->submit($author, $version);
        $translation = $version->fresh()->translations->firstOrFail();

        $this->expectException(LogicException::class);
        $translation->update(['title' => 'Sneaky change during review']);
    }

    public function test_returning_to_draft_clears_every_review_mark(): void
    {
        [, $version, $author] = $this->draftItem();
        $reviewer = $this->author();
        $this->flow()->submit($author, $version);
        $this->flow()->reviewTranslation($reviewer, $version->fresh()->translations->first());
        $this->flow()->approve($reviewer, $version->fresh());

        $this->flow()->returnToDraft($reviewer, $version->fresh());

        $back = $version->fresh();
        $this->assertSame('draft', $back->status);
        $this->assertNull($back->approved_by_user_id);
        $this->assertNull($back->submitted_by_user_id);
        $this->assertFalse((bool) $back->translations->first()->reviewed);
    }

    public function test_publishing_a_newer_version_retires_the_previous_one(): void
    {
        [$item, $v1, , $reviewer] = $this->publishedItem();
        $editor = $this->author();

        $v2 = $this->flow()->newVersion($editor, $item);
        $this->assertSame(2, $v2->version_no);
        $this->assertSame('Fictional word', $v2->translations->first()->title, 'Wording is copied forward.');
        $this->assertFalse((bool) $v2->translations->first()->reviewed, 'Copied wording must be reviewed again.');
        $this->assertSame($editor->id, $v2->translations->first()->last_edited_by_user_id, 'The copier counts as its author.');

        app(SaveContentTranslation::class)->handle($editor, $v2, 'en', 'Improved word', null, null);
        $this->flow()->submit($editor, $v2->fresh());
        $third = $this->author();
        $this->flow()->reviewTranslation($third, $v2->fresh()->translations->first());
        $this->flow()->approve($third, $v2->fresh());
        $this->flow()->publish($third, $v2->fresh());

        $this->assertSame('retired', $v1->fresh()->status);
        $this->assertSame('published', $v2->fresh()->status);
        $this->assertSame($v2->id, $item->fresh()->current_version_id);
        $this->assertSame(1, ContentItemVersion::query()->where('content_item_id', $item->id)->where('status', 'published')->count(), 'Exactly one version is live.');
        $this->assertSame('Fictional word', $v1->fresh()->translations->first()->title, 'History is preserved word for word.');
    }

    public function test_a_new_version_is_refused_while_one_is_already_in_progress(): void
    {
        [$item, , $author] = $this->draftItem();

        $this->expectException(ValidationException::class);
        $this->flow()->newVersion($author, $item);
    }

    public function test_retiring_the_live_version_leaves_the_item_with_no_live_version(): void
    {
        [$item, $version, , $reviewer] = $this->publishedItem();

        $this->flow()->retire($reviewer, $version);

        $this->assertSame('retired', $version->fresh()->status);
        $this->assertNull($item->fresh()->current_version_id);

        $this->expectException(LogicException::class);
        $version->fresh()->update(['change_note' => 'retired is frozen']);
    }

    public function test_actions_refuse_the_wrong_state(): void
    {
        [, $version, $author] = $this->draftItem();
        $other = $this->author();

        foreach ([
            fn () => $this->flow()->approve($other, $version),
            fn () => $this->flow()->publish($other, $version),
            fn () => $this->flow()->retire($other, $version),
            fn () => $this->flow()->returnToDraft($other, $version),
            fn () => $this->flow()->reviewTranslation($other, $version->translations->first()),
        ] as $attempt) {
            try {
                $attempt();
                $this->fail('A draft cannot be moved like that.');
            } catch (ValidationException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_workflow_steps_are_denied_to_everyone_without_the_role(): void
    {
        [, $version, $author] = $this->draftItem();
        $this->flow()->submit($author, $version);

        foreach ([$this->roleUser(PlatformRole::PlatformAdmin), User::factory()->create()] as $user) {
            foreach ([
                fn () => $this->flow()->approve($user, $version->fresh()),
                fn () => $this->flow()->returnToDraft($user, $version->fresh()),
                fn () => $this->flow()->reviewTranslation($user, $version->fresh()->translations->first()),
            ] as $attempt) {
                try {
                    $attempt();
                    $this->fail('Must be denied.');
                } catch (AuthorizationException) {
                    $this->addToAssertionCount(1);
                }
            }
        }
    }

    public function test_skills_can_be_linked_only_from_live_frameworks_and_only_while_drafting(): void
    {
        $framework = $this->draftFramework();
        app(ImportFrameworkCsv::class)->handle($this->author(), $framework, $this->csv($this->grade()->code));
        $skill = Skill::query()->firstOrFail();

        [$item, $version, $author] = $this->draftItem();
        app(SetItemSkills::class)->handle($author, $item, [$skill->id]);
        $this->assertSame([$skill->id], $item->skills()->pluck('skills.id')->all());

        try {
            app(SetItemSkills::class)->handle($author, $item, [$skill->id, 999999]);
            $this->fail('A non-existent skill must be refused.');
        } catch (ValidationException) {
            $this->addToAssertionCount(1);
        }

        $framework->forceFill(['status' => 'retired'])->save();
        try {
            app(SetItemSkills::class)->handle($author, $item, [$skill->id]);
            $this->fail('A skill of a retired framework must be refused.');
        } catch (ValidationException) {
            $this->addToAssertionCount(1);
        }

        $this->flow()->submit($author, $version);
        $this->expectException(ValidationException::class);
        app(SetItemSkills::class)->handle($author, $item, []);   // locked once the version leaves draft
    }
}
