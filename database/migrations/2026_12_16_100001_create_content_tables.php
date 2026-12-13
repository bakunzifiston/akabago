<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Uploaded files. Stored on the PRIVATE disk under random names and only ever served through an
        // authorised controller. Images are re-encoded (no hidden metadata, no disguised payloads).
        Schema::create('media_assets', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->string('kind', 10);                         // image | audio
            $table->string('disk', 20)->default('local');
            $table->string('path', 255);
            $table->string('original_name', 255)->nullable();
            $table->string('mime', 60);
            $table->unsignedInteger('size_bytes');
            $table->char('sha256', 64)->index();
            $table->unsignedSmallInteger('width')->nullable();
            $table->unsignedSmallInteger('height')->nullable();
            $table->string('scan_status', 20)->default('pending');   // pending | clean | rejected
            $table->foreignId('uploaded_by_user_id')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index(['kind', 'scan_status']);
        });

        Schema::create('content_items', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->string('content_code', 30)->unique();
            $table->string('item_type', 30);
            $table->foreignId('created_by_user_id')->constrained('users')->restrictOnDelete();
            $table->unsignedBigInteger('current_version_id')->nullable();   // the PUBLISHED version, if any
            $table->timestamps();

            $table->index('item_type');
        });

        Schema::create('content_item_versions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('content_item_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('version_no');
            $table->string('status', 20)->default('draft');       // draft | in_review | approved | published | retired
            $table->foreignId('created_by_user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('submitted_by_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignId('approved_by_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignId('published_by_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->string('change_note', 500)->nullable();
            $table->timestamps();

            $table->unique(['content_item_id', 'version_no']);
            $table->index(['content_item_id', 'status']);
        });

        Schema::table('content_items', function (Blueprint $table): void {
            $table->foreign('current_version_id')->references('id')->on('content_item_versions')->nullOnDelete();
        });

        Schema::create('content_item_version_translations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('content_item_version_id')->constrained('content_item_versions', 'id', 'cit_version_fk')->cascadeOnDelete();
            $table->string('locale', 10);
            $table->string('title', 200);
            $table->text('body')->nullable();
            $table->string('pronunciation_hint', 200)->nullable();
            $table->boolean('reviewed')->default(false);
            $table->foreignId('last_edited_by_user_id')->nullable()->constrained('users', 'id', 'cit_editor_fk')->restrictOnDelete();
            $table->foreignId('reviewed_by_user_id')->nullable()->constrained('users', 'id', 'cit_reviewer_fk')->restrictOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->unique(['content_item_version_id', 'locale'], 'content_translation_unique');
        });

        Schema::create('content_item_version_assets', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('content_item_version_id')->constrained('content_item_versions', 'id', 'civa_version_fk')->cascadeOnDelete();
            $table->foreignId('media_asset_id')->constrained('media_assets', 'id', 'civa_asset_fk')->restrictOnDelete();
            $table->string('role', 20);                           // image | audio
            $table->string('locale', 10)->nullable();             // required for audio: the language and pronunciation
            $table->string('alt_text', 300)->nullable();          // required for images
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();

            $table->unique(['content_item_version_id', 'media_asset_id'], 'content_version_asset_unique');
            $table->index('media_asset_id');
        });

        // Which curriculum skills an item supports (item level, not version level).
        Schema::create('content_item_skills', function (Blueprint $table): void {
            $table->foreignId('content_item_id')->constrained()->cascadeOnDelete();
            $table->foreignId('skill_id')->constrained()->restrictOnDelete();

            $table->primary(['content_item_id', 'skill_id']);
            $table->index('skill_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('content_item_skills');
        Schema::dropIfExists('content_item_version_assets');
        Schema::dropIfExists('content_item_version_translations');
        Schema::table('content_items', fn (Blueprint $t) => $t->dropForeign(['current_version_id']));
        Schema::dropIfExists('content_item_versions');
        Schema::dropIfExists('content_items');
        Schema::dropIfExists('media_assets');
    }
};
