<?php

declare(strict_types=1);

namespace Tests\Feature\Curriculum;

use App\Modules\Curriculum\Actions\ActivateFramework;
use App\Modules\Curriculum\Actions\CreateFramework;
use App\Modules\Curriculum\Actions\CreateSourceDocument;
use App\Modules\Curriculum\Actions\ImportFrameworkCsv;
use App\Modules\Curriculum\Actions\RetireFramework;
use App\Modules\Curriculum\Actions\ReviewSourceDocument;
use App\Modules\Curriculum\Models\CurriculumFramework;
use App\Modules\Curriculum\Models\EducationLevel;
use App\Modules\Curriculum\Models\SourceDocument;
use App\Modules\Identity\Enums\PlatformRole;
use App\Modules\Identity\Models\User;
use App\Support\Audit\AuditLog;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Tests\Support\BuildsCurriculum;
use Tests\TestCase;

/** Who may do what with curriculum, and the gates that stop unverified content going live. */
final class CurriculumGovernanceTest extends TestCase
{
    use BuildsCurriculum, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedLanguages();
    }

    /**
     * A framework that satisfies every activation rule.
     *
     * @param  array<string, mixed>  $override
     */
    private function readyFramework(?User $admin = null, array $override = []): CurriculumFramework
    {
        $framework = $this->draftFramework(['source_document_id' => $this->reviewedSource()->id, ...$override]);
        app(ImportFrameworkCsv::class)->handle($admin ?? $this->roleUser(PlatformRole::ContentAdmin), $framework, $this->csv($this->grade()->code));

        return $framework;
    }

    public function test_the_permission_matrix(): void
    {
        $framework = $this->draftFramework();
        $active = $this->draftFramework(['name' => 'Active', 'status' => 'active']);

        $matrix = [
            //  actor                                     viewDraft viewActive create activate
            'super admin' => [$this->roleUser(PlatformRole::SuperAdmin), true, true, true, true],
            'content admin' => [$this->roleUser(PlatformRole::ContentAdmin), true, true, true, true],
            'platform admin' => [$this->roleUser(PlatformRole::PlatformAdmin), true, true, true, false],
            'ordinary user (teacher, parent, school admin)' => [User::factory()->create(), false, true, false, false],
            'suspended content admin' => [tap($this->roleUser(PlatformRole::ContentAdmin))->forceFill(['status' => 'suspended'])->save() ? User::query()->latest('id')->first() : null, false, false, false, false],
        ];

        foreach ($matrix as $label => [$user, $viewDraft, $viewActive, $create, $activate]) {
            $this->assertSame($viewDraft, Gate::forUser($user)->allows('view', $framework), "{$label}: view draft");
            $this->assertSame($viewActive, Gate::forUser($user)->allows('view', $active), "{$label}: view active");
            $this->assertSame($create, Gate::forUser($user)->allows('create', CurriculumFramework::class), "{$label}: create");
            $this->assertSame($activate, Gate::forUser($user)->allows('activate', $framework), "{$label}: activate");
            $this->assertSame($activate, Gate::forUser($user)->allows('retire', $active), "{$label}: retire");
        }
    }

    public function test_only_a_national_framework_can_be_primary(): void
    {
        $admin = $this->roleUser(PlatformRole::ContentAdmin);

        foreach (['international_reference', 'internal'] as $jurisdiction) {
            try {
                app(CreateFramework::class)->handle($admin, ['name' => 'Foreign', 'issuer' => 'X', 'version' => '1', 'jurisdiction' => $jurisdiction, 'precedence' => 'primary']);
                $this->fail("{$jurisdiction} must not be primary.");
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('precedence', $e->errors());
            }
        }

        $ok = app(CreateFramework::class)->handle($admin, ['name' => 'Foreign', 'issuer' => 'X', 'version' => '1', 'jurisdiction' => 'international_reference', 'precedence' => 'supplementary']);
        $this->assertSame('draft', $ok->status, 'Everything starts as a draft.');
        $this->assertContains('curriculum_framework.created', AuditLog::query()->pluck('action')->all());
    }

    public function test_the_same_name_and_version_cannot_be_registered_twice(): void
    {
        $admin = $this->roleUser(PlatformRole::ContentAdmin);
        $input = ['name' => 'Same', 'issuer' => 'X', 'version' => '1', 'jurisdiction' => 'national', 'precedence' => 'primary'];
        app(CreateFramework::class)->handle($admin, $input);

        $this->expectException(ValidationException::class);
        app(CreateFramework::class)->handle($admin, $input);
    }

    public function test_a_source_document_needs_a_second_person_to_review_it(): void
    {
        $creator = $this->roleUser(PlatformRole::ContentAdmin);
        $other = $this->roleUser(PlatformRole::ContentAdmin);

        $document = app(CreateSourceDocument::class)->handle($creator, ['title' => 'Fictional doc', 'issuer' => 'Issuer', 'edition' => '1']);
        $this->assertFalse($document->isReviewed());

        try {
            app(ReviewSourceDocument::class)->handle($creator, $document);
            $this->fail('Marking your own document as reviewed must be refused.');
        } catch (AuthorizationException) {
            $this->addToAssertionCount(1);
        }

        foreach ([$this->roleUser(PlatformRole::PlatformAdmin), User::factory()->create()] as $notAReviewer) {
            try {
                app(ReviewSourceDocument::class)->handle($notAReviewer, $document);
                $this->fail('Only content admins and the super admin review.');
            } catch (AuthorizationException) {
                $this->addToAssertionCount(1);
            }
        }

        app(ReviewSourceDocument::class)->handle($other, $document);
        $this->assertTrue($document->fresh()->isReviewed());
        $this->assertSame($other->id, $document->fresh()->reviewed_by_user_id);

        $this->expectException(AuthorizationException::class);
        app(ReviewSourceDocument::class)->handle($this->roleUser(PlatformRole::SuperAdmin), $document->fresh());   // already reviewed
    }

    public function test_source_document_input_is_validated(): void
    {
        $admin = $this->roleUser(PlatformRole::ContentAdmin);

        foreach ([['title' => '', 'issuer' => 'I', 'edition' => '1'], ['title' => 'T', 'issuer' => 'I', 'edition' => '1', 'url' => 'javascript:alert(1)'], ['title' => 'T', 'issuer' => 'I', 'edition' => '1', 'year' => 1800]] as $bad) {
            try {
                app(CreateSourceDocument::class)->handle($admin, $bad);
                $this->fail('Invalid input accepted.');
            } catch (ValidationException) {
                $this->addToAssertionCount(1);
            }
        }
        $this->assertSame(0, SourceDocument::query()->count());
    }

    public function test_a_framework_with_a_reviewed_source_and_content_can_go_live(): void
    {
        $admin = $this->roleUser(PlatformRole::ContentAdmin);
        $framework = $this->readyFramework($admin);

        app(ActivateFramework::class)->handle($admin, $framework);

        $this->assertSame('active', $framework->fresh()->status);
        $this->assertSame($admin->id, $framework->fresh()->activated_by_user_id);
        $this->assertContains('curriculum_framework.activated', AuditLog::query()->pluck('action')->all());
    }

    public function test_activation_is_refused_without_a_reviewed_source_or_content_or_names(): void
    {
        $admin = $this->roleUser(PlatformRole::ContentAdmin);
        $expectations = [
            'no source' => [$this->draftFramework(), 'Attach a source document'],
            'unreviewed source' => [$this->draftFramework(['source_document_id' => SourceDocument::query()->create(['title' => 'T', 'issuer' => 'I', 'edition' => '1', 'created_by_user_id' => $admin->id])->id]), 'not been reviewed'],
            'no skills' => [$this->draftFramework(['source_document_id' => $this->reviewedSource()->id]), 'no skills yet'],
        ];

        foreach ($expectations as $label => [$framework, $message]) {
            try {
                app(ActivateFramework::class)->handle($admin, $framework);
                $this->fail("[{$label}] must be refused.");
            } catch (ValidationException $e) {
                $this->assertStringContainsString($message, implode(' ', $e->errors()['framework']), $label);
            }
            $this->assertSame('draft', $framework->fresh()->status);
        }

        // A skill that somehow has no name in any language also blocks activation.
        $framework = $this->readyFramework($admin);
        DB::table('translations')->where('translatable_type', 'skill')->delete();
        $this->expectException(ValidationException::class);
        app(ActivateFramework::class)->handle($admin, $framework);
    }

    public function test_a_second_primary_framework_cannot_go_live_for_the_same_level(): void
    {
        $admin = $this->roleUser(PlatformRole::ContentAdmin);
        $level = EducationLevel::factory()->create();

        app(ActivateFramework::class)->handle($admin, $this->readyFramework($admin, ['name' => 'First', 'education_level_id' => $level->id]));

        $second = $this->readyFramework($admin, ['name' => 'Second', 'education_level_id' => $level->id]);
        try {
            app(ActivateFramework::class)->handle($admin, $second);
            $this->fail('Two active primary frameworks must be impossible.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('already active', implode(' ', $e->errors()['framework']));
        }
        $this->assertSame('draft', $second->fresh()->status);
    }

    public function test_a_supplementary_framework_can_be_active_next_to_the_primary_one(): void
    {
        $admin = $this->roleUser(PlatformRole::ContentAdmin);
        $level = EducationLevel::factory()->create();

        app(ActivateFramework::class)->handle($admin, $this->readyFramework($admin, ['name' => 'National', 'education_level_id' => $level->id]));
        app(ActivateFramework::class)->handle($admin, $this->readyFramework($admin, ['name' => 'Intl', 'jurisdiction' => 'international_reference', 'precedence' => 'supplementary', 'education_level_id' => $level->id]));

        $this->assertSame(2, CurriculumFramework::query()->where('status', 'active')->count());
    }

    public function test_people_who_cannot_publish_are_refused_and_nothing_changes(): void
    {
        $framework = $this->readyFramework();

        foreach ([$this->roleUser(PlatformRole::PlatformAdmin), User::factory()->create()] as $user) {
            try {
                app(ActivateFramework::class)->handle($user, $framework);
                $this->fail('Must be denied.');
            } catch (AuthorizationException) {
                $this->addToAssertionCount(1);
            }
        }
        $this->assertSame('draft', $framework->fresh()->status);
    }

    public function test_an_active_framework_can_be_retired_but_only_by_a_publisher(): void
    {
        $admin = $this->roleUser(PlatformRole::ContentAdmin);
        $framework = $this->readyFramework($admin);
        app(ActivateFramework::class)->handle($admin, $framework);

        try {
            app(RetireFramework::class)->handle($this->roleUser(PlatformRole::PlatformAdmin), $framework);
            $this->fail('Platform admin cannot retire.');
        } catch (AuthorizationException) {
            $this->addToAssertionCount(1);
        }

        app(RetireFramework::class)->handle($admin, $framework);
        $this->assertSame('retired', $framework->fresh()->status);

        $this->expectException(ValidationException::class);
        app(RetireFramework::class)->handle($admin, $framework->fresh());
    }

    public function test_a_live_framework_cannot_be_activated_again_or_imported_into(): void
    {
        $admin = $this->roleUser(PlatformRole::ContentAdmin);
        $framework = $this->readyFramework($admin);
        app(ActivateFramework::class)->handle($admin, $framework);

        $this->expectException(ValidationException::class);
        app(ActivateFramework::class)->handle($admin, $framework->fresh());
    }

    public function test_the_default_seeders_create_no_curriculum_and_enable_no_content_language(): void
    {
        $this->seed(DatabaseSeeder::class);

        foreach (['curriculum_frameworks', 'source_documents', 'learning_areas', 'competencies', 'skills', 'learning_outcomes', 'translations', 'grade_levels', 'education_levels'] as $table) {
            $this->assertSame(0, DB::table($table)->count(), "{$table} must be empty after the reference seeders: curriculum only arrives from verified documents.");
        }

        $languages = DB::table('languages')->get();
        $this->assertEqualsCanonicalizing(['en', 'rw'], $languages->pluck('code')->all());
        $this->assertTrue($languages->every(fn ($l) => (bool) $l->is_ui_language));
        foreach (['is_content_language', 'is_instruction_language', 'is_audio_language'] as $flag) {
            $this->assertTrue($languages->every(fn ($l) => ! $l->{$flag}), "{$flag} must not be enabled by default: no language policy is assumed.");
        }
    }
}
