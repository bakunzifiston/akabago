<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schools', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->string('name');
            $table->string('school_code', 50)->nullable()->unique();
            $table->string('type', 30);
            $table->string('contact_email')->nullable();
            $table->string('contact_phone', 20)->nullable();
            // Default INTERFACE language for the school's staff. Not a language of instruction.
            $table->string('default_locale', 10)->nullable();
            $table->string('status', 20)->default('active')->index();
            $table->json('settings')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('school_memberships', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('type', 20);
            $table->string('status', 20)->default('active');
            $table->date('started_on');
            $table->date('ended_on')->nullable();
            $table->string('staff_number', 50)->nullable();
            $table->timestamps();

            $table->unique(['school_id', 'user_id', 'type']);
            $table->unique(['id', 'school_id']);
            $table->index(['user_id', 'status']);
            $table->index(['school_id', 'type', 'status']);
        });

        Schema::create('academic_years', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->string('name', 50);
            $table->date('starts_on');
            $table->date('ends_on');
            $table->boolean('is_current')->default(false);
            // Database-enforced "at most one current year per school".
            $table->unsignedBigInteger('current_for_school_id')->nullable()->virtualAs('if(`is_current`, `school_id`, null)')->unique();
            $table->timestamps();

            $table->unique(['school_id', 'name']);
            $table->unique(['id', 'school_id']);
        });

        Schema::create('terms', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('school_id');
            $table->unsignedBigInteger('academic_year_id');
            $table->string('name', 50);
            $table->unsignedTinyInteger('sequence');
            $table->date('starts_on');
            $table->date('ends_on');
            $table->timestamps();

            $table->unique(['academic_year_id', 'sequence']);
            $table->unique(['id', 'school_id']);
            $table->index(['school_id', 'starts_on']);
            // A term can only belong to an academic year of the SAME school.
            $table->foreign(['academic_year_id', 'school_id'])->references(['id', 'school_id'])->on('academic_years')->restrictOnDelete();
            $table->foreign('school_id')->references('id')->on('schools')->restrictOnDelete();
        });

        Schema::create('school_classes', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->unsignedBigInteger('school_id');
            $table->unsignedBigInteger('academic_year_id');
            $table->foreignId('grade_level_id')->constrained()->restrictOnDelete();
            $table->string('name', 100);
            $table->string('stream', 50)->nullable();
            $table->unsignedSmallInteger('capacity')->nullable();
            $table->string('status', 20)->default('active');
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['school_id', 'academic_year_id', 'grade_level_id', 'name'], 'school_classes_unique_name');
            $table->unique(['id', 'school_id']);
            $table->index(['school_id', 'academic_year_id']);
            $table->foreign(['academic_year_id', 'school_id'])->references(['id', 'school_id'])->on('academic_years')->restrictOnDelete();
            $table->foreign('school_id')->references('id')->on('schools')->restrictOnDelete();
        });

        Schema::create('class_teacher_assignments', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('school_id');
            $table->unsignedBigInteger('school_class_id');
            $table->unsignedBigInteger('school_membership_id');
            $table->string('role', 20);
            $table->date('starts_on');
            $table->date('ends_on')->nullable();
            $table->timestamps();

            $table->unique(['school_class_id', 'school_membership_id', 'role', 'starts_on'], 'class_teacher_unique');
            $table->index(['school_membership_id', 'ends_on']);
            $table->index(['school_class_id', 'ends_on']);
            // Class and teacher membership must both belong to the SAME school as the assignment.
            $table->foreign(['school_class_id', 'school_id'])->references(['id', 'school_id'])->on('school_classes')->restrictOnDelete();
            $table->foreign(['school_membership_id', 'school_id'])->references(['id', 'school_id'])->on('school_memberships')->restrictOnDelete();
            $table->foreign('school_id')->references('id')->on('schools')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('class_teacher_assignments');
        Schema::dropIfExists('school_classes');
        Schema::dropIfExists('terms');
        Schema::dropIfExists('academic_years');
        Schema::dropIfExists('school_memberships');
        Schema::dropIfExists('schools');
    }
};
