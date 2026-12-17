<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // An adult invites another adult to help look after ONE child. The address is encrypted and is erased as
        // soon as the invitation is accepted, declined, cancelled or expired. The token is stored only as a hash.
        Schema::create('caregiver_invitations', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('learner_id')->constrained()->cascadeOnDelete();
            $table->foreignId('invited_by_user_id')->constrained('users')->restrictOnDelete();
            $table->text('email');
            $table->char('email_hash', 64)->index();
            $table->char('token_hash', 64)->unique();
            $table->string('relationship', 30);
            $table->string('status', 20)->default('invited');
            $table->timestamp('expires_at');
            $table->foreignId('accepted_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();

            $table->index(['learner_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('caregiver_invitations');
    }
};
