<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Registry of languages. The four flags are independent: a language can be an interface language,
        // a content language, a language of instruction, an audio language, or any mix. Nothing is assumed.
        Schema::create('languages', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 10)->unique();
            $table->string('name_native', 100);
            $table->boolean('is_ui_language')->default(false);
            $table->boolean('is_content_language')->default(false);
            $table->boolean('is_instruction_language')->default(false);
            $table->boolean('is_audio_language')->default(false);
            $table->timestamps();
        });

        // Every curriculum framework must trace back to a document that a person has reviewed.
        Schema::create('source_documents', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->string('title');
            $table->string('issuer');
            $table->string('edition', 100);
            $table->unsignedSmallInteger('year')->nullable();
            $table->string('url', 500)->nullable();
            $table->text('licence_notes')->nullable();
            $table->foreignId('created_by_user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('reviewed_by_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->unique(['title', 'edition']);
        });

        Schema::create('curriculum_frameworks', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->string('name');
            $table->string('issuer');
            $table->string('version', 50);
            $table->string('jurisdiction', 30);       // national | international_reference | internal
            $table->string('precedence', 20);         // primary | supplementary
            $table->foreignId('education_level_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('status', 20)->default('draft');   // draft | active | retired
            $table->foreignId('source_document_id')->nullable()->constrained('source_documents')->restrictOnDelete();
            $table->foreignId('created_by_user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('activated_by_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('activated_at')->nullable();
            $table->date('effective_from')->nullable();
            $table->date('effective_to')->nullable();
            $table->timestamps();

            $table->unique(['name', 'version']);
            // Database-enforced: at most ONE active primary framework per education level (or one overall
            // when no level is set). International and supplementary frameworks never compete for this slot.
            $table->unsignedBigInteger('active_primary_slot')->nullable()
                ->virtualAs("if(`status` = 'active' and `precedence` = 'primary', coalesce(`education_level_id`, 0), null)")->unique();
            $table->index(['precedence', 'status']);
        });

        Schema::create('learning_areas', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('framework_id');
            $table->string('code', 60);
            $table->string('official_code', 60)->nullable();      // only ever copied from a verified document
            $table->string('domain', 20);                          // literacy | numeracy | other
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->unsignedInteger('sequence')->default(0);
            $table->string('source_reference', 255)->nullable();   // page or section in the source document
            $table->timestamps();

            $table->unique(['framework_id', 'code']);
            $table->unique(['id', 'framework_id']);
            $table->foreign('framework_id')->references('id')->on('curriculum_frameworks')->cascadeOnDelete();
            $table->foreign(['parent_id', 'framework_id'], 'learning_areas_parent_same_framework_fk')->references(['id', 'framework_id'])->on('learning_areas')->restrictOnDelete();
        });

        Schema::create('competencies', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('framework_id');
            $table->string('code', 60);
            $table->string('official_code', 60)->nullable();
            $table->string('kind', 20);                            // subject | generic
            $table->unsignedBigInteger('learning_area_id')->nullable();
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->unsignedInteger('sequence')->default(0);
            $table->string('source_reference', 255)->nullable();
            $table->timestamps();

            $table->unique(['framework_id', 'code']);
            $table->unique(['id', 'framework_id']);
            $table->foreign('framework_id')->references('id')->on('curriculum_frameworks')->cascadeOnDelete();
            $table->foreign(['learning_area_id', 'framework_id'], 'competencies_area_same_framework_fk')->references(['id', 'framework_id'])->on('learning_areas')->restrictOnDelete();
            $table->foreign(['parent_id', 'framework_id'], 'competencies_parent_same_framework_fk')->references(['id', 'framework_id'])->on('competencies')->restrictOnDelete();
        });

        // The smallest measurable unit: activities practise skills, assessments rate skills.
        Schema::create('skills', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('framework_id');
            $table->unsignedBigInteger('competency_id');
            $table->string('code', 60);
            $table->string('official_code', 60)->nullable();
            $table->unsignedInteger('sequence')->default(0);
            $table->string('source_reference', 255)->nullable();
            $table->timestamps();

            $table->unique(['framework_id', 'code']);
            $table->unique(['id', 'framework_id']);
            $table->foreign('framework_id')->references('id')->on('curriculum_frameworks')->cascadeOnDelete();
            $table->foreign(['competency_id', 'framework_id'], 'skills_competency_same_framework_fk')->references(['id', 'framework_id'])->on('competencies')->restrictOnDelete();
        });

        Schema::create('learning_outcomes', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('framework_id');
            $table->unsignedBigInteger('learning_area_id');
            $table->foreignId('grade_level_id')->constrained()->restrictOnDelete();
            $table->string('code', 60);
            $table->string('official_code', 60)->nullable();
            $table->string('outcome_type', 40);
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->unsignedInteger('sequence')->default(0);
            $table->string('source_reference', 255)->nullable();
            $table->timestamps();

            $table->unique(['framework_id', 'code']);
            $table->unique(['id', 'framework_id']);
            $table->foreign('framework_id')->references('id')->on('curriculum_frameworks')->cascadeOnDelete();
            $table->foreign(['learning_area_id', 'framework_id'], 'outcomes_area_same_framework_fk')->references(['id', 'framework_id'])->on('learning_areas')->restrictOnDelete();
            $table->foreign(['parent_id', 'framework_id'], 'outcomes_parent_same_framework_fk')->references(['id', 'framework_id'])->on('learning_outcomes')->restrictOnDelete();
            $table->index(['learning_area_id', 'grade_level_id']);
        });

        Schema::create('outcome_skill', function (Blueprint $table): void {
            $table->unsignedBigInteger('framework_id');
            $table->unsignedBigInteger('learning_outcome_id');
            $table->unsignedBigInteger('skill_id');

            $table->primary(['learning_outcome_id', 'skill_id']);
            $table->index('skill_id');
            $table->foreign(['learning_outcome_id', 'framework_id'], 'outcome_skill_outcome_fk')->references(['id', 'framework_id'])->on('learning_outcomes')->cascadeOnDelete();
            $table->foreign(['skill_id', 'framework_id'], 'outcome_skill_skill_fk')->references(['id', 'framework_id'])->on('skills')->cascadeOnDelete();
        });

        // Translated LABELS for reference and curriculum records. `reviewed` records whether a native
        // speaker has approved the wording; unreviewed text is shown with a visible "draft" marker.
        Schema::create('translations', function (Blueprint $table): void {
            $table->id();
            $table->string('translatable_type', 60);
            $table->unsignedBigInteger('translatable_id');
            $table->string('locale', 10);
            $table->string('field', 30)->default('name');
            $table->text('value');
            $table->boolean('reviewed')->default(false);
            $table->timestamps();

            $table->unique(['translatable_type', 'translatable_id', 'locale', 'field'], 'translations_unique');
            $table->index(['translatable_type', 'translatable_id']);
        });
    }

    public function down(): void
    {
        foreach (['translations', 'outcome_skill', 'learning_outcomes', 'skills', 'competencies', 'learning_areas', 'curriculum_frameworks', 'source_documents', 'languages'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
