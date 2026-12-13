<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Reference data: what a guardian can agree to, and the versioned notice they agreed to.
        Schema::create('consent_purposes', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 50)->unique();
            $table->boolean('required')->default(true);
            $table->timestamps();
        });

        Schema::create('policy_documents', function (Blueprint $table): void {
            $table->id();
            $table->string('type', 50);
            $table->string('version', 30);
            $table->string('locale', 10);
            $table->longText('body');
            // 'draft' notices can never be used to register real children in production.
            $table->string('status', 20)->default('draft');
            $table->timestamp('effective_from')->nullable();
            $table->timestamp('retired_at')->nullable();
            $table->timestamps();

            $table->unique(['type', 'version', 'locale']);
            $table->index(['type', 'status', 'effective_from']);
        });

        // A school's INTENT to enrol a child. It deliberately holds NO information about the child:
        // no name, birth date, sex, language, photo or free text. Only the class, an opaque code and the
        // guardian's contact. A child profile exists only after the guardian consents (see learners).
        Schema::create('provisional_enrollments', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->unsignedBigInteger('school_id');
            $table->unsignedBigInteger('school_class_id');
            $table->string('reference_code', 12);
            $table->text('guardian_email');                       // encrypted at rest (model cast)
            $table->char('guardian_email_hash', 64);              // keyed hash: duplicate checks without decrypting
            $table->char('token_hash', 64)->unique();             // sha256 of the invitation token. The token itself is never stored.
            $table->string('status', 20)->default('invited');
            $table->unsignedBigInteger('invited_by_membership_id')->nullable();
            $table->timestamp('expires_at');
            $table->unsignedBigInteger('activated_learner_id')->nullable();   // set ONLY inside the activation transaction
            $table->timestamp('activated_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();

            $table->unique(['school_id', 'reference_code']);
            $table->unique(['school_class_id', 'guardian_email_hash', 'status'], 'provisional_one_open_per_contact');
            $table->index(['school_id', 'status']);
            $table->index('expires_at');
            $table->foreign(['school_class_id', 'school_id'])->references(['id', 'school_id'])->on('school_classes')->restrictOnDelete();
            $table->foreign(['invited_by_membership_id', 'school_id'], 'provisional_inviter_same_school_fk')->references(['id', 'school_id'])->on('school_memberships')->restrictOnDelete();
            $table->foreign('school_id')->references('id')->on('schools')->restrictOnDelete();
        });

        // The ACTIVE child profile. Data minimisation: a display name (a nickname is fine), an optional
        // birth year and month, and a preset avatar. No photo, address, phone, national id, health or
        // disability field exists, and none may be added without a privacy review.
        Schema::create('learners', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->string('display_name', 100);
            $table->unsignedSmallInteger('birth_year')->nullable();
            $table->unsignedTinyInteger('birth_month')->nullable();
            $table->string('avatar_key', 40)->nullable();
            $table->string('status', 20)->default('active')->index();
            $table->foreignId('created_by_user_id')->constrained('users')->restrictOnDelete();
            $table->unsignedBigInteger('activated_from_provisional_id')->nullable();
            $table->timestamps();
        });

        Schema::table('provisional_enrollments', function (Blueprint $table): void {
            $table->foreign('activated_learner_id')->references('id')->on('learners')->nullOnDelete();
        });

        Schema::create('guardianships', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('learner_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('relationship', 30);
            $table->boolean('is_primary')->default(false);
            $table->boolean('can_view_progress')->default(true);
            $table->boolean('can_manage_profile')->default(true);
            $table->boolean('can_consent')->default(true);
            $table->boolean('can_manage_caregivers')->default(false);
            $table->string('status', 20)->default('active');
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();

            $table->unique(['learner_id', 'user_id']);
            $table->index(['user_id', 'status']);
            $table->index(['learner_id', 'status']);
        });

        Schema::create('learner_enrollments', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('school_id');
            $table->unsignedBigInteger('school_class_id');
            $table->foreignId('learner_id')->constrained()->restrictOnDelete();
            $table->string('status', 20)->default('active');
            $table->string('source', 40);
            $table->date('enrolled_on');
            $table->date('left_on')->nullable();
            $table->timestamps();

            $table->unique(['learner_id', 'school_class_id']);
            $table->index(['school_id', 'status']);
            $table->index(['school_class_id', 'status']);
            $table->index(['learner_id', 'status']);
            $table->foreign(['school_class_id', 'school_id'])->references(['id', 'school_id'])->on('school_classes')->restrictOnDelete();
            $table->foreign('school_id')->references('id')->on('schools')->restrictOnDelete();
        });

        // Evidence of what a guardian agreed to, under which version of the notice. Kept as proof even if
        // the child's profile is later deleted (learner_id becomes null, no personal data remains in it).
        Schema::create('consent_records', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('learner_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('consent_purpose_id')->constrained()->restrictOnDelete();
            $table->foreignId('policy_document_id')->constrained()->restrictOnDelete();
            $table->string('basis', 30);
            $table->string('status', 20)->default('granted');
            $table->timestamp('granted_at');
            $table->timestamp('withdrawn_at')->nullable();
            $table->string('ip_hash', 64)->nullable();
            $table->timestamps();

            $table->index(['learner_id', 'consent_purpose_id', 'status'], 'consent_lookup');
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('consent_records');
        Schema::dropIfExists('learner_enrollments');
        Schema::dropIfExists('guardianships');
        Schema::table('provisional_enrollments', fn (Blueprint $t) => $t->dropForeign(['activated_learner_id']));
        Schema::dropIfExists('learners');
        Schema::dropIfExists('provisional_enrollments');
        Schema::dropIfExists('policy_documents');
        Schema::dropIfExists('consent_purposes');
    }
};
