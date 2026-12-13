<?php

declare(strict_types=1);

namespace Tests\Feature\Curriculum;

use App\Modules\Curriculum\Actions\ActivateFramework;
use App\Modules\Curriculum\Actions\ImportFrameworkCsv;
use App\Modules\Curriculum\Livewire\ManageCurriculumPage;
use App\Modules\Curriculum\Models\CurriculumFramework;
use App\Modules\Curriculum\Models\Skill;
use App\Modules\Curriculum\Models\SourceDocument;
use App\Modules\Curriculum\Models\Translation;
use App\Modules\Identity\Enums\PlatformRole;
use App\Modules\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Tests\Support\BuildsCurriculum;
use Tests\TestCase;

final class CurriculumPagesTest extends TestCase
{
    use BuildsCurriculum, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedLanguages();
    }

    private function liveFramework(string $name, bool $activate = true): CurriculumFramework
    {
        $admin = $this->roleUser(PlatformRole::ContentAdmin);
        $framework = $this->draftFramework(['name' => $name, 'source_document_id' => $this->reviewedSource()->id]);
        app(ImportFrameworkCsv::class)->handle($admin, $framework, $this->csv($this->grade()->code));

        return $activate ? app(ActivateFramework::class)->handle($admin, $framework) : $framework;
    }

    public function test_the_browser_needs_a_login(): void
    {
        $this->get('/app/curriculum')->assertRedirect('/login');
        $this->get('/app/curriculum/manage')->assertRedirect('/login');
    }

    public function test_with_no_curriculum_the_browser_says_so_honestly(): void
    {
        $this->actingAs(User::factory()->create())->get('/app/curriculum')->assertOk()->assertSee('No curriculum has been published yet');
    }

    public function test_ordinary_users_see_only_active_frameworks_and_managers_also_see_drafts(): void
    {
        $this->liveFramework('Live Fictional Framework');
        $this->liveFramework('Draft Fictional Framework', activate: false);

        $this->actingAs(User::factory()->create())->get('/app/curriculum')
            ->assertOk()->assertSee('Live Fictional Framework')->assertDontSee('Draft Fictional Framework');

        $this->actingAs($this->roleUser(PlatformRole::ContentAdmin))->get('/app/curriculum')
            ->assertOk()->assertSee('Live Fictional Framework')->assertSee('Draft Fictional Framework');
    }

    public function test_content_is_shown_with_a_draft_marker_while_wording_is_unreviewed(): void
    {
        $this->liveFramework('Live Fictional Framework');

        $this->actingAs(User::factory()->create())->get('/app/curriculum')
            ->assertOk()->assertSee('Fictional area one')->assertSee('Fictional skill one')->assertSee('Fictional outcome')
            ->assertSee('draft wording')->assertSee('Primary (national)');

        Translation::query()->update(['reviewed' => true]);

        $this->actingAs(User::factory()->create())->get('/app/curriculum')->assertOk()->assertDontSee('draft wording');
    }

    public function test_the_interface_language_chooses_the_label_and_falls_back_to_english(): void
    {
        $this->liveFramework('Live Fictional Framework');
        $user = User::factory()->withLocale('rw')->create();

        // The area has both languages. The competency only has English, so Kinyarwanda falls back to it.
        $this->actingAs($user)->get('/app/curriculum')->assertOk()
            ->assertSee("Agace ka mbere k'ikitegererezo")
            ->assertSee('Fictional competency');
    }

    public function test_ordinary_users_cannot_open_the_management_page(): void
    {
        foreach ([User::factory()->create(), User::factory()->suspended()->create()] as $user) {
            $this->actingAs($user)->get('/app/curriculum/manage')->assertStatus($user->isActive() ? 403 : 302);
        }

        foreach ([PlatformRole::ContentAdmin, PlatformRole::SuperAdmin, PlatformRole::PlatformAdmin] as $role) {
            $this->actingAs($this->roleUser($role))->get('/app/curriculum/manage')->assertOk();
        }
    }

    public function test_the_navigation_offers_management_only_to_managers(): void
    {
        $this->actingAs(User::factory()->create())->get('/app')->assertSee('Curriculum')->assertDontSee('Manage curriculum');
        $this->actingAs($this->roleUser(PlatformRole::ContentAdmin))->get('/app')->assertSee('Manage curriculum');
    }

    public function test_a_csv_can_be_uploaded_through_the_page(): void
    {
        $admin = $this->roleUser(PlatformRole::ContentAdmin);
        $framework = $this->draftFramework();
        $csv = UploadedFile::fake()->createWithContent('curriculum.csv', $this->csv($this->grade()->code));

        Livewire::actingAs($admin)->test(ManageCurriculumPage::class)
            ->set("csv.{$framework->public_id}", $csv)
            ->call('import', $framework->public_id)
            ->assertHasNoErrors()->assertSee('Imported 1 learning area');

        $this->assertSame(2, Skill::query()->count());
    }

    public function test_a_bad_csv_shows_the_line_errors_and_changes_nothing(): void
    {
        $admin = $this->roleUser(PlatformRole::ContentAdmin);
        $framework = $this->draftFramework();
        $csv = UploadedFile::fake()->createWithContent('curriculum.csv', $this->csv($this->grade()->code, ['skill,SKX,Orphan,,,,,,,NOPE,,,,,9']));

        Livewire::actingAs($admin)->test(ManageCurriculumPage::class)
            ->set("csv.{$framework->public_id}", $csv)->call('import', $framework->public_id)
            ->assertHasErrors(['file'])->assertSee('Line 7');

        $this->assertSame(0, Skill::query()->count());
    }

    public function test_only_csv_or_text_files_under_two_megabytes_are_accepted(): void
    {
        $admin = $this->roleUser(PlatformRole::ContentAdmin);
        $framework = $this->draftFramework();

        foreach ([UploadedFile::fake()->image('photo.png'), UploadedFile::fake()->create('big.csv', 3000, 'text/csv'), UploadedFile::fake()->create('script.php', 1, 'application/x-php')] as $file) {
            Livewire::actingAs($admin)->test(ManageCurriculumPage::class)
                ->set("csv.{$framework->public_id}", $file)->call('import', $framework->public_id)->assertHasErrors();
        }
        $this->assertSame(0, Skill::query()->count());
    }

    public function test_importing_without_choosing_a_file_gives_a_clear_message(): void
    {
        $framework = $this->draftFramework();

        Livewire::actingAs($this->roleUser(PlatformRole::ContentAdmin))->test(ManageCurriculumPage::class)
            ->call('import', $framework->public_id)->assertHasErrors(['file']);
    }

    public function test_the_page_enforces_who_may_register_review_and_publish(): void
    {
        $platformAdmin = $this->roleUser(PlatformRole::PlatformAdmin);
        $contentAdmin = $this->roleUser(PlatformRole::ContentAdmin);
        $framework = $this->draftFramework(['source_document_id' => $this->reviewedSource()->id]);
        app(ImportFrameworkCsv::class)->handle($contentAdmin, $framework, $this->csv($this->grade()->code));

        // Platform admins prepare, but cannot publish.
        Livewire::actingAs($platformAdmin)->test(ManageCurriculumPage::class)->call('activate', $framework->public_id)->assertForbidden();
        $this->assertSame('draft', $framework->fresh()->status);

        // A user cannot review the document they registered themselves.
        $component = Livewire::actingAs($contentAdmin)->test(ManageCurriculumPage::class)
            ->set('doc_title', 'My own doc')->set('doc_issuer', 'Issuer')->set('doc_edition', '1')->call('createSource')->assertHasNoErrors();
        $own = SourceDocument::query()->where('title', 'My own doc')->firstOrFail();
        $component->call('review', $own->public_id)->assertForbidden();
        $this->assertFalse($own->fresh()->isReviewed());

        Livewire::actingAs($this->roleUser(PlatformRole::SuperAdmin))->test(ManageCurriculumPage::class)->call('review', $own->public_id)->assertHasNoErrors();
        $this->assertTrue($own->fresh()->isReviewed());

        Livewire::actingAs($contentAdmin)->test(ManageCurriculumPage::class)->call('activate', $framework->public_id)->assertHasNoErrors();
        $this->assertSame('active', $framework->fresh()->status);
    }

    public function test_creating_a_framework_through_the_page_validates_precedence(): void
    {
        Livewire::actingAs($this->roleUser(PlatformRole::ContentAdmin))->test(ManageCurriculumPage::class)
            ->set('fw_name', 'Foreign')->set('fw_issuer', 'X')->set('fw_version', '1')
            ->set('fw_jurisdiction', 'international_reference')->set('fw_precedence', 'primary')
            ->call('createFramework')->assertHasErrors(['precedence']);

        $this->assertSame(0, CurriculumFramework::query()->count());
    }
}
