<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Append-only security log. Holds IDs and metadata, never passwords or free-text about children.
        // No foreign keys on purpose: the log must outlive the rows it describes.
        Schema::create('audit_logs', function (Blueprint $table): void {
            $table->id();
            $table->timestamp('occurred_at', 6)->useCurrent();
            $table->unsignedBigInteger('actor_user_id')->nullable();
            $table->string('actor_role', 40)->nullable();
            $table->unsignedBigInteger('school_id')->nullable();
            $table->string('action', 80);
            $table->string('subject_type', 120)->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->unsignedBigInteger('learner_id')->nullable();
            $table->string('ip_hash', 64)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->json('changes')->nullable();

            $table->index(['actor_user_id', 'occurred_at']);
            $table->index(['action', 'occurred_at']);
            $table->index(['school_id', 'occurred_at']);
            $table->index(['learner_id', 'occurred_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
