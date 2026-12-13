<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Two-person rule for wording: the person who last wrote or changed a label is never the person who
        // approves it. These columns record who did which.
        Schema::table('translations', function (Blueprint $table): void {
            $table->foreignId('last_edited_by_user_id')->nullable()->after('reviewed')->constrained('users')->restrictOnDelete();
            $table->foreignId('reviewed_by_user_id')->nullable()->after('last_edited_by_user_id')->constrained('users')->restrictOnDelete();
            $table->timestamp('reviewed_at')->nullable()->after('reviewed_by_user_id');
            $table->index(['translatable_type', 'locale', 'reviewed'], 'translations_review_queue');
        });
    }

    public function down(): void
    {
        Schema::table('translations', function (Blueprint $table): void {
            $table->dropIndex('translations_review_queue');
            $table->dropConstrainedForeignId('reviewed_by_user_id');
            $table->dropConstrainedForeignId('last_edited_by_user_id');
            $table->dropColumn('reviewed_at');
        });
    }
};
