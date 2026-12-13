<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activities', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->string('activity_code', 30)->unique();
            $table->string('activity_type', 40);
            $table->foreignId('created_by_user_id')->constrained('users')->restrictOnDelete();
            $table->unsignedBigInteger('current_version_id')->nullable();   // the PUBLISHED version, if any
            $table->timestamps();
        });

        Schema::create('activity_versions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('activity_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('version_no');
            $table->string('status', 20)->default('draft');      // draft | published | retired
            $table->json('config');                               // validated against the activity type
            $table->foreignId('created_by_user_id')->constrained('users', 'id', 'av_creator_fk')->restrictOnDelete();
            $table->foreignId('last_edited_by_user_id')->nullable()->constrained('users', 'id', 'av_editor_fk')->restrictOnDelete();
            $table->foreignId('published_by_user_id')->nullable()->constrained('users', 'id', 'av_publisher_fk')->restrictOnDelete();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->unique(['activity_id', 'version_no']);
            $table->index(['activity_id', 'status']);
        });

        Schema::table('activities', function (Blueprint $table): void {
            $table->foreign('current_version_id')->references('id')->on('activity_versions')->nullOnDelete();
        });

        Schema::create('activity_version_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('activity_version_id')->constrained('activity_versions', 'id', 'avi_version_fk')->cascadeOnDelete();
            // References the ITEM, not a version: play always uses the item's currently PUBLISHED version.
            $table->foreignId('content_item_id')->constrained('content_items', 'id', 'avi_item_fk')->restrictOnDelete();
            $table->unsignedSmallInteger('sequence');
            $table->timestamps();

            $table->unique(['activity_version_id', 'content_item_id'], 'avi_unique_item');
        });

        Schema::create('activity_version_translations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('activity_version_id')->constrained('activity_versions', 'id', 'avt_version_fk')->cascadeOnDelete();
            $table->string('locale', 10);
            $table->string('title', 150);
            $table->string('instructions', 500)->nullable();
            $table->timestamps();

            $table->unique(['activity_version_id', 'locale'], 'avt_unique');
        });

        // What a child did. MINIMAL by design: when, which activity, how many answers and how many were right.
        // No names, no free text, no scores shown to the child. Deleted with the child.
        Schema::create('activity_attempts', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->char('client_uuid', 36)->unique();             // makes a retried upload harmless
            // Deleting a child deletes everything they did (their guardian's right to erasure).
            $table->foreignId('learner_id')->constrained()->cascadeOnDelete();
            $table->foreignId('activity_version_id')->constrained()->restrictOnDelete();
            $table->string('content_locale', 10);
            $table->timestamp('occurred_at');
            $table->unsignedSmallInteger('duration_seconds');
            $table->string('outcome', 20);                          // completed | abandoned
            $table->unsignedSmallInteger('questions_total');
            $table->unsignedSmallInteger('questions_correct');
            $table->timestamps();

            $table->index(['learner_id', 'occurred_at']);
            $table->index('activity_version_id');
        });

        Schema::create('activity_attempt_responses', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('activity_attempt_id')->constrained('activity_attempts', 'id', 'aar_attempt_fk')->cascadeOnDelete();
            $table->unsignedSmallInteger('sequence');
            $table->foreignId('target_item_id')->constrained('content_items', 'id', 'aar_target_fk')->restrictOnDelete();
            $table->foreignId('chosen_item_id')->constrained('content_items', 'id', 'aar_chosen_fk')->restrictOnDelete();
            $table->boolean('is_correct');
            $table->unsignedSmallInteger('tries')->default(1);
            $table->timestamps();

            $table->unique(['activity_attempt_id', 'sequence'], 'aar_unique_sequence');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_attempt_responses');
        Schema::dropIfExists('activity_attempts');
        Schema::dropIfExists('activity_version_translations');
        Schema::dropIfExists('activity_version_items');
        Schema::table('activities', fn (Blueprint $t) => $t->dropForeign(['current_version_id']));
        Schema::dropIfExists('activity_versions');
        Schema::dropIfExists('activities');
    }
};
