<?php

declare(strict_types=1);

namespace Tests\Feature\Curriculum;

use App\Modules\Curriculum\Actions\ActivateFramework;
use App\Modules\Curriculum\Actions\CreateEducationLevel;
use App\Modules\Curriculum\Actions\CreateGradeLevel;
use App\Modules\Curriculum\Actions\EditLabel;
use App\Modules\Curriculum\Actions\ImportFrameworkCsv;
use App\Modules\Curriculum\Actions\ReviewLabel;
use App\Modules\Curriculum\Livewire\ManageCurriculumPage;
use App\Modules\Curriculum\Livewire\ManageLevelsPage;
use App\Modules\Curriculum\Livewire\ReviewWordingPage;
use App\Modules\Curriculum\Models\Competency;
use App\Modules\Curriculum\Models\CurriculumFramework;
use App\Modules\Curriculum\Models\EducationLevel;
use App\Modules\Curriculum\Models\GradeLevel;
use App\Modules\Curriculum\Models\LearningOutcome;
use App\Modules\Curriculum\Models\Skill;
use App\Modules\Curriculum\Models\Translation;
use App\Modules\Identity\Enums\PlatformRole;
use App\Modules\Identity\Models\User;
use App\Support\Audit\AuditLog;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tests\Support\BuildsCurriculum;
use Tests\TestCase;

final class LevelsAndWordingTest extends TestCase
{
    use BuildsCurriculum, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedLanguages();
    }

    /** @return array{0: CurriculumFramework, 1: User} a framework whose labels were written by the returned importer */
    private function importedFramework(): array
    {
        $importer = $this->roleUser(PlatformRole::ContentAdmin);
        $framework = $this->draftFramework();
        app(ImportFrameworkCsv::class)->handle($importer, $framework, $this->csv($this->grade()->code));

        return [$framework, $importer];
    }

    private function label(string $type = 'skill', string $locale = 'en'): Translation
    {
        return Translation::query()->where('translatable_type', $type)->where('locale', $locale)->firstOrFail();
    }

    // ---- levels

    public function test_levels_can_be_created_and_are_never_marked_as_placeholders(): void
    {
        $admin = $this->roleUser(PlatformRole::ContentAdmin);

        $level = app(CreateEducationLevel::class)->handle($admin, ['code' => 'test-level', 'sequence' => 1]);
        $grade = app(CreateGradeLevel::class)->handle($admin, [
            'education_level_id' => $level->id, 'code' => 'test-grade-1', 'name' => 'Test grade one', 'sequence' => 1,
            'typical_age_min_months' => 60, 'typical_age_max_months' => 72,
        ]);

        $this->assertFalse($level->is_placeholder);
        $this->assertFalse($grade->is_placeholder);
        $this->assertSame(60, $grade->typical_age_min_months);
        $this->assertEqualsCanonicalizing(['education_level.created', 'grade_level.created'], AuditLog::query()->pluck('action')->all());
    }

    public function test_level_input_is_validated(): void
    {
        $admin = $this->roleUser(PlatformRole::ContentAdmin);
        $level = EducationLevel::factory()->create();
        GradeLevel::factory()->create(['education_level_id' => $level->id, 'code' => 'taken', 'sequence' => 1]);

        foreach ([
            fn () => app(CreateEducationLevel::class)->handle($admin, ['code' => 'bad code!', 'sequence' => 1]),
            fn () => app(CreateEducationLevel::class)->handle($admin, ['code' => $level->code, 'sequence' => 2]),
            fn () => app(CreateGradeLevel::class)->handle($admin, ['education_level_id' => 999999, 'code' => 'g', 'name' => 'n', 'sequence' => 1]),
            fn () => app(CreateGradeLevel::class)->handle($admin, ['education_level_id' => $level->id, 'code' => 'taken', 'name' => 'n', 'sequence' => 5]),
            fn () => app(CreateGradeLevel::class)->handle($admin, ['education_level_id' => $level->id, 'code' => 'new', 'name' => 'n', 'sequence' => 1]),
            fn () => app(CreateGradeLevel::class)->handle($admin, ['education_level_id' => $level->id, 'code' => 'new2', 'name' => 'n', 'sequence' => 9, 'typical_age_min_months' => 80, 'typical_age_max_months' => 60]),
            fn () => app(CreateGradeLevel::class)->handle($admin, ['education_level_id' => $level->id, 'code' => 'new3', 'name' => 'n', 'sequence' => 9, 'typical_age_min_months' => 5000]),
        ] as $attempt) {
            try {
                $attempt();
                $this->fail('Invalid input accepted.');
            } catch (ValidationException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_only_curriculum_managers_can_create_levels(): void
    {
        foreach ([User::factory()->create(), User::factory()->suspended()->create()] as $user) {
            try {
                app(CreateEducationLevel::class)->handle($user, ['code' => 'x', 'sequence' => 1]);
                $this->fail('Must be denied.');
            } catch (AuthorizationException) {
                $this->addToAssertionCount(1);
            }
        }
        $this->actingAs(User::factory()->create())->get('/app/curriculum/levels')->assertForbidden();
        $this->actingAs($this->roleUser(PlatformRole::PlatformAdmin))->get('/app/curriculum/levels')->assertOk();
    }

    public function test_a_level_created_in_the_page_can_be_used_by_an_import(): void
    {
        $admin = $this->roleUser(PlatformRole::ContentAdmin);

        Livewire::actingAs($admin)->test(ManageLevelsPage::class)
            ->set('level_code', 'lvl')->set('level_sequence', '1')->call('createLevel')->assertHasNoErrors()
            ->set('grade_level', (string) EducationLevel::query()->firstOrFail()->id)->set('grade_code', 'real-looking-code')
            ->set('grade_name', 'A grade')->set('grade_sequence', '1')->call('createGrade')->assertHasNoErrors()->assertSee('A grade');

        app(ImportFrameworkCsv::class)->handle($admin, $this->draftFramework(), $this->csv('real-looking-code'));
        $this->assertSame(1, LearningOutcome::query()->count());
    }

    // ---- wording

    public function test_the_importer_cannot_approve_their_own_wording_but_someone_else_can(): void
    {
        [, $importer] = $this->importedFramework();
        $label = $this->label();
        $this->assertSame($importer->id, $label->last_edited_by_user_id);

        try {
            app(ReviewLabel::class)->handle($importer, $label);
            $this->fail('Approving your own wording must be refused.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('label', $e->errors());
        }
        $this->assertFalse($label->fresh()->reviewed);

        $other = $this->roleUser(PlatformRole::SuperAdmin);
        app(ReviewLabel::class)->handle($other, $label);

        $fresh = $label->fresh();
        $this->assertTrue($fresh->reviewed);
        $this->assertSame($other->id, $fresh->reviewed_by_user_id);
        $this->assertNotNull($fresh->reviewed_at);
        $this->assertContains('curriculum_label.reviewed', AuditLog::query()->pluck('action')->all());
    }

    public function test_editing_withdraws_an_approval_and_makes_the_editor_ineligible_to_approve(): void
    {
        [, $importer] = $this->importedFramework();
        $reviewer = $this->roleUser(PlatformRole::ContentAdmin);
        $label = $this->label();
        app(ReviewLabel::class)->handle($reviewer, $label);
        $this->assertTrue($label->fresh()->reviewed);

        app(EditLabel::class)->handle($reviewer, $label->fresh(), "  Corrected\x07 wording  ");

        $fresh = $label->fresh();
        $this->assertSame('Corrected wording', $fresh->value, 'Trimmed, control characters removed.');
        $this->assertFalse($fresh->reviewed, 'Changed words have not been reviewed.');
        $this->assertNull($fresh->reviewed_by_user_id);
        $this->assertSame($reviewer->id, $fresh->last_edited_by_user_id);

        $this->expectException(ValidationException::class);
        app(ReviewLabel::class)->handle($reviewer, $fresh);   // the editor may not approve their own change
    }

    public function test_only_content_admins_and_the_super_admin_can_edit_or_approve_wording(): void
    {
        $this->importedFramework();
        $label = $this->label();

        foreach ([$this->roleUser(PlatformRole::PlatformAdmin), User::factory()->create(), User::factory()->suspended()->create()] as $user) {
            foreach ([fn () => app(EditLabel::class)->handle($user, $label, 'x'), fn () => app(ReviewLabel::class)->handle($user, $label)] as $attempt) {
                try {
                    $attempt();
                    $this->fail('Must be denied.');
                } catch (AuthorizationException) {
                    $this->addToAssertionCount(1);
                }
            }
        }
        $this->assertFalse($label->fresh()->reviewed);
        $this->actingAs($this->roleUser(PlatformRole::PlatformAdmin))->get('/app/curriculum/wording')->assertForbidden();
    }

    public function test_wording_is_validated(): void
    {
        $this->importedFramework();
        $label = $this->label();
        $admin = $this->roleUser(PlatformRole::ContentAdmin);

        foreach (['', '   ', str_repeat('x', 501)] as $bad) {
            try {
                app(EditLabel::class)->handle($admin, $label, $bad);
                $this->fail('Invalid wording accepted.');
            } catch (ValidationException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_labels_of_other_record_types_cannot_be_edited_through_this_tool(): void
    {
        $stray = Translation::query()->create(['translatable_type' => 'user', 'translatable_id' => 1, 'locale' => 'en', 'field' => 'name', 'value' => 'x']);

        $this->expectException(NotFoundHttpException::class);
        app(EditLabel::class)->handle($this->roleUser(PlatformRole::ContentAdmin), $stray, 'changed');
    }

    public function test_missing_wording_can_be_added_in_a_registered_language_only(): void
    {
        [$framework] = $this->importedFramework();
        $admin = $this->roleUser(PlatformRole::ContentAdmin);
        $skill = Skill::query()->where('code', 'SK1')->firstOrFail();

        $added = app(EditLabel::class)->add($admin, 'skill', $skill->id, 'rw', 'Ubumenyi bwa mbere');
        $this->assertFalse($added->reviewed);
        $this->assertSame($admin->id, $added->last_edited_by_user_id);

        foreach (['fr', 'xx'] as $badLocale) {
            try {
                app(EditLabel::class)->add($admin, 'skill', $skill->id, $badLocale, 'Texte');
                $this->fail('Unregistered language accepted.');
            } catch (ValidationException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_the_page_lists_only_the_chosen_frameworks_unreviewed_wording(): void
    {
        [$framework] = $this->importedFramework();
        $reviewer = $this->roleUser(PlatformRole::SuperAdmin);

        Livewire::actingAs($reviewer)->test(ReviewWordingPage::class)
            ->set('framework', $framework->public_id)->set('locale', 'en')
            ->assertSee('SK1')->assertSee('Fictional skill one')->assertSee('Approve');
    }

    public function test_a_label_of_another_framework_or_a_bogus_id_is_not_found(): void
    {
        [$one] = $this->importedFramework();
        $two = $this->draftFramework(['name' => 'Second']);
        app(ImportFrameworkCsv::class)->handle($this->roleUser(PlatformRole::ContentAdmin), $two, $this->csv($this->grade()->code));
        $labelOfTwo = Translation::query()->where('translatable_type', 'skill')->whereIn('translatable_id', Skill::query()->where('framework_id', $two->id)->select('id'))->firstOrFail();

        Livewire::actingAs($this->roleUser(PlatformRole::SuperAdmin))->test(ReviewWordingPage::class)
            ->set('framework', $one->public_id)->call('approve', $labelOfTwo->id)->assertNotFound();

        $this->assertFalse($labelOfTwo->fresh()->reviewed);
    }

    public function test_bulk_approval_skips_what_the_reviewer_wrote_and_approves_the_rest(): void
    {
        [$framework, $importer] = $this->importedFramework();
        $reviewer = $this->roleUser(PlatformRole::SuperAdmin);

        // The reviewer personally rewrote one label, so that one must be skipped.
        $mine = $this->label('skill');
        app(EditLabel::class)->handle($reviewer, $mine, 'Reviewer wording');

        Livewire::actingAs($reviewer)->test(ReviewWordingPage::class)
            ->set('framework', $framework->public_id)->set('locale', 'en')->call('approveAllShown')
            ->assertSee('skipped because you wrote them');

        $this->assertFalse($mine->fresh()->reviewed, 'Own wording is never approved by oneself.');
        $this->assertGreaterThan(0, Translation::query()->where('reviewed', true)->where('reviewed_by_user_id', $reviewer->id)->count());
        $this->assertSame(0, Translation::query()->where('reviewed', true)->where('last_edited_by_user_id', $reviewer->id)->count());
    }

    public function test_saving_from_the_page_resets_approval_and_adding_missing_wording_works(): void
    {
        [$framework] = $this->importedFramework();
        $reviewer = $this->roleUser(PlatformRole::SuperAdmin);
        $label = $this->label('competency', 'en');
        $competency = Competency::query()->firstOrFail();

        $page = Livewire::actingAs($reviewer)->test(ReviewWordingPage::class)->set('framework', $framework->public_id)->set('locale', 'en');
        $page->set("text.{$label->id}", 'Improved wording')->call('save', $label->id)->assertSee('Wording saved');
        $this->assertSame('Improved wording', $label->fresh()->value);

        $page->set('mode', 'missing')->set('locale', 'rw')->assertSee('COMP1')
            ->set("text.competency:{$competency->id}", 'Ubushobozi')->call('add', 'competency', $competency->id)->assertSee('Wording added');
        $this->assertSame('Ubushobozi', Translation::query()->where('translatable_type', 'competency')->where('locale', 'rw')->value('value'));
    }

    public function test_approved_wording_loses_its_draft_marker_in_the_browser(): void
    {
        [$framework] = $this->importedFramework();
        $framework->forceFill(['source_document_id' => $this->reviewedSource()->id])->save();
        app(ActivateFramework::class)->handle($this->roleUser(PlatformRole::ContentAdmin), $framework);

        $this->actingAs(User::factory()->create())->get('/app/curriculum')->assertSee('draft wording');

        $reviewer = $this->roleUser(PlatformRole::SuperAdmin);
        foreach (Translation::query()->where('locale', 'en')->get() as $label) {
            app(ReviewLabel::class)->handle($reviewer, $label);
        }

        $this->actingAs(User::factory()->create())->get('/app/curriculum')->assertDontSee('draft wording');
    }

    public function test_validation_errors_are_visible_on_the_page_not_only_in_the_error_bag(): void
    {
        $admin = $this->roleUser(PlatformRole::ContentAdmin);
        EducationLevel::factory()->create(['code' => 'taken-level']);

        Livewire::actingAs($admin)->test(ManageLevelsPage::class)
            ->set('level_code', 'bad code!')->set('level_sequence', '1')->call('createLevel')
            ->assertHasErrors(['code'])->assertSee('code field format is invalid');

        Livewire::actingAs($admin)->test(ManageCurriculumPage::class)
            ->set('fw_name', 'Foreign')->set('fw_issuer', 'X')->set('fw_version', '1')
            ->set('fw_jurisdiction', 'international_reference')->set('fw_precedence', 'primary')->call('createFramework')
            ->assertSee('Only a national curriculum can be the primary framework');

        Livewire::actingAs($admin)->test(ManageCurriculumPage::class)
            ->set('doc_title', '')->set('doc_issuer', 'I')->set('doc_edition', '1')->call('createSource')
            ->assertSee('title field is required');
    }
}
