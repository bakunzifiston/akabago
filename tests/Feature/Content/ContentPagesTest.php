<?php

declare(strict_types=1);

namespace Tests\Feature\Content;

use App\Modules\Content\Actions\UpdateLanguage;
use App\Modules\Content\Livewire\ContentItemPage;
use App\Modules\Content\Livewire\ContentLibraryPage;
use App\Modules\Content\Livewire\LanguagesPage;
use App\Modules\Content\Models\ContentItem;
use App\Modules\Content\Models\ContentVersionAsset;
use App\Modules\Curriculum\Models\Language;
use App\Modules\Identity\Enums\PlatformRole;
use App\Modules\Identity\Models\User;
use App\Support\Audit\AuditLog;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Tests\Support\BuildsContent;
use Tests\TestCase;

final class ContentPagesTest extends TestCase
{
    use BuildsContent, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->enableContentLanguages('en', 'rw');
    }

    public function test_the_library_is_for_content_staff_and_readable_by_platform_admins_only(): void
    {
        $this->get('/app/content')->assertRedirect('/login');
        $this->actingAs(User::factory()->create())->get('/app/content')->assertForbidden();
        $this->actingAs($this->roleUser(PlatformRole::PlatformAdmin))->get('/app/content')->assertOk()->assertDontSee('Create item');
        $this->actingAs($this->author())->get('/app/content')->assertOk()->assertSee('Create item');
    }

    public function test_an_item_page_is_forbidden_to_ordinary_users_and_404_for_unknown_ids(): void
    {
        [$item] = $this->draftItem();

        $this->actingAs(User::factory()->create())->get('/app/content/'.$item->public_id)->assertForbidden();
        $this->actingAs($this->author())->get('/app/content/'.str_repeat('0', 26))->assertNotFound();
        $this->actingAs($this->author())->get('/app/content/'.$item->public_id)->assertOk()->assertSee($item->content_code);
    }

    public function test_creating_an_item_from_the_library_opens_its_editor(): void
    {
        Livewire::actingAs($this->author())->test(ContentLibraryPage::class)
            ->set('item_type', 'letter')->call('create')->assertRedirect();

        $this->assertSame('letter', ContentItem::query()->firstOrFail()->item_type);
    }

    public function test_the_library_lists_and_filters_items(): void
    {
        [$word] = $this->draftItem(null, 'word');
        [$letter] = $this->draftItem(null, 'letter');

        Livewire::actingAs($this->author())->test(ContentLibraryPage::class)
            ->assertSee($word->content_code)->assertSee($letter->content_code)
            ->set('filter_type', 'letter')->assertSee($letter->content_code)->assertDontSee($word->content_code);
    }

    public function test_an_image_is_uploaded_through_the_page_and_attached_with_alt_text(): void
    {
        [$item, , $author] = $this->draftItem();

        Livewire::actingAs($author)->test(ContentItemPage::class, ['itemId' => $item->public_id])
            ->set('upload', UploadedFile::fake()->image('picture.png', 40, 30))
            ->set('media_alt', 'A fictional picture')->call('uploadMedia')
            ->assertHasNoErrors()->assertSee('File uploaded and attached');

        $attached = ContentVersionAsset::query()->firstOrFail();
        $this->assertSame('A fictional picture', $attached->alt_text);
        $this->assertSame('image', $attached->role);
    }

    public function test_an_upload_without_alt_text_or_with_a_dangerous_file_is_refused(): void
    {
        [$item, , $author] = $this->draftItem();

        Livewire::actingAs($author)->test(ContentItemPage::class, ['itemId' => $item->public_id])
            ->set('upload', UploadedFile::fake()->image('p.png'))->call('uploadMedia')->assertHasErrors();

        Livewire::actingAs($author)->test(ContentItemPage::class, ['itemId' => $item->public_id])
            ->set('upload', UploadedFile::fake()->createWithContent('shell.png', '<?php system($_GET["c"]);'))
            ->set('media_alt', 'harmless')->call('uploadMedia')->assertHasErrors(['file'])->assertSee('not accepted');

        $this->assertSame(0, ContentVersionAsset::query()->count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_audio_is_uploaded_with_its_language(): void
    {
        [$item, , $author] = $this->draftItem();

        Livewire::actingAs($author)->test(ContentItemPage::class, ['itemId' => $item->public_id])
            ->set('upload', UploadedFile::fake()->createWithContent('say.wav', $this->wavBytes()))
            ->set('media_locale', 'rw')->call('uploadMedia')->assertHasNoErrors();

        $row = ContentVersionAsset::query()->firstOrFail();
        $this->assertSame(['audio', 'rw'], [$row->role, $row->locale]);
    }

    public function test_calling_upload_without_a_file_gives_a_clear_message(): void
    {
        [$item, , $author] = $this->draftItem();

        Livewire::actingAs($author)->test(ContentItemPage::class, ['itemId' => $item->public_id])->call('uploadMedia')->assertHasErrors(['file']);
    }

    public function test_the_page_drives_the_workflow_and_shows_the_two_person_rule(): void
    {
        [$item, $version, $author] = $this->draftItem();
        $reviewer = $this->author();

        Livewire::actingAs($author)->test(ContentItemPage::class, ['itemId' => $item->public_id])->call('submit')->assertSee('Sent for review')
            ->assertSee('You wrote this wording, so someone else must review it.');

        Livewire::actingAs($reviewer)->test(ContentItemPage::class, ['itemId' => $item->public_id])
            ->call('reviewTranslation', $version->fresh()->translations->first()->id)->assertSee('Marked as reviewed')
            ->call('approve')->assertSee('Approved.')->call('publish')->assertSee('Published.');

        $this->assertSame('published', $version->fresh()->status);
    }

    public function test_the_page_cannot_be_pointed_at_another_item(): void
    {
        [$one, , $author] = $this->draftItem();
        [$two] = $this->draftItem();

        $this->expectException(CannotUpdateLockedPropertyException::class);
        Livewire::actingAs($author)->test(ContentItemPage::class, ['itemId' => $one->public_id])->set('itemId', $two->public_id);
    }

    public function test_the_page_is_read_only_for_platform_admins(): void
    {
        [$item] = $this->draftItem();

        Livewire::actingAs($this->roleUser(PlatformRole::PlatformAdmin))->test(ContentItemPage::class, ['itemId' => $item->public_id])
            ->assertOk()->assertDontSee('Save wording')->assertDontSee('Send for review');

        Livewire::actingAs($this->roleUser(PlatformRole::PlatformAdmin))->test(ContentItemPage::class, ['itemId' => $item->public_id])
            ->set('tr_locale', 'en')->set('tr_title', 'x')->call('saveTranslation')->assertForbidden();
    }

    // ---- languages

    public function test_languages_can_be_enabled_audited_and_never_by_ordinary_users(): void
    {
        $this->seedLanguages();
        $admin = $this->roleUser(PlatformRole::SuperAdmin);
        $language = Language::query()->where('code', 'rw')->firstOrFail();
        $language->forceFill(['is_content_language' => false])->save();

        app(UpdateLanguage::class)->setFlags($admin, $language, ['content' => true, 'instruction' => true]);

        $fresh = $language->fresh();
        $this->assertTrue($fresh->is_content_language);
        $this->assertTrue($fresh->is_instruction_language);
        $this->assertFalse($fresh->is_audio_language);
        $this->assertTrue($fresh->is_ui_language, 'The interface flag is never changed here.');

        $entry = AuditLog::query()->where('action', 'language.flags_changed')->firstOrFail();
        $this->assertSame($admin->id, $entry->actor_user_id);
        $this->assertSame('rw', $entry->changes['code']);

        $this->expectException(AuthorizationException::class);
        app(UpdateLanguage::class)->setFlags(User::factory()->create(), $language, ['audio' => true]);
    }

    public function test_adding_a_language_is_validated(): void
    {
        $admin = $this->roleUser(PlatformRole::SuperAdmin);

        foreach ([['en', 'English again'], ['ENGLISH', 'x'], ['f', 'x'], ['sw', ''], ['s1', 'x']] as [$code, $name]) {
            try {
                app(UpdateLanguage::class)->add($admin, $code, $name);
                $this->fail("[{$code}] must be refused.");
            } catch (ValidationException) {
                $this->addToAssertionCount(1);
            }
        }

        $added = app(UpdateLanguage::class)->add($admin, ' SW ', 'Kiswahili');
        $this->assertSame('sw', $added->code);
        $this->assertFalse($added->is_content_language, 'A new language starts with nothing enabled.');
    }

    public function test_the_language_page_works_and_is_closed_to_ordinary_users(): void
    {
        $this->actingAs(User::factory()->create())->get('/app/languages')->assertForbidden();

        $language = Language::query()->where('code', 'en')->firstOrFail();
        Livewire::actingAs($this->roleUser(PlatformRole::PlatformAdmin))->test(LanguagesPage::class)
            ->call('toggle', $language->id, 'audio')->assertSee('Saved');
        $this->assertTrue($language->fresh()->is_audio_language);

        Livewire::actingAs($this->roleUser(PlatformRole::SuperAdmin))->test(LanguagesPage::class)
            ->set('new_code', 'sw')->set('new_name', 'Kiswahili')->call('add')->assertSee('Language added');

        Livewire::actingAs($this->roleUser(PlatformRole::SuperAdmin))->test(LanguagesPage::class)
            ->set('new_code', 'bad code')->set('new_name', 'x')->call('add')->assertHasErrors(['code'])->assertSee('code field format is invalid');
    }

    public function test_only_a_known_flag_can_be_toggled(): void
    {
        $language = Language::query()->where('code', 'en')->firstOrFail();

        Livewire::actingAs($this->roleUser(PlatformRole::SuperAdmin))->test(LanguagesPage::class)
            ->call('toggle', $language->id, 'ui')->assertStatus(422);
    }

    public function test_navigation_offers_content_and_languages_only_to_the_right_people(): void
    {
        $this->actingAs(User::factory()->create())->get('/app')->assertDontSee('Learning content')->assertDontSee('Languages');
        $this->actingAs($this->author())->get('/app')->assertSee('Learning content')->assertSee('Languages');
    }
}
