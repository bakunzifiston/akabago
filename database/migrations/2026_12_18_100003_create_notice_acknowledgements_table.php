<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Proof that an additional caregiver was shown (and confirmed they read) the privacy notice before their
        // access started. Like consent records it outlives the child's profile WITHOUT pointing at the child:
        // deleting the child sets learner_id to null.
        Schema::create('notice_acknowledgements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('learner_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('policy_document_id')->constrained('policy_documents')->restrictOnDelete();
            $table->string('context', 40)->default('caregiver_access');
            $table->timestamp('acknowledged_at');
            $table->char('ip_hash', 64)->nullable();
            $table->timestamps();

            $table->index(['learner_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notice_acknowledgements');
    }
};
