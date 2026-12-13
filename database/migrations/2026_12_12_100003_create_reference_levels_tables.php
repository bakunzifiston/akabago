<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Configurable reference data. NO rows are seeded in production: names and age ranges must come
        // from verified national curriculum documents (docs/phase0/04). Development seeders create
        // clearly-marked placeholders only.
        Schema::create('education_levels', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 40)->unique();
            $table->unsignedSmallInteger('sequence')->default(0);
            $table->boolean('is_placeholder')->default(false);
            $table->timestamps();
        });

        Schema::create('grade_levels', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('education_level_id')->constrained()->restrictOnDelete();
            $table->string('code', 40)->unique();
            $table->string('name', 100);
            $table->unsignedSmallInteger('sequence');
            $table->unsignedSmallInteger('typical_age_min_months')->nullable();
            $table->unsignedSmallInteger('typical_age_max_months')->nullable();
            $table->boolean('is_placeholder')->default(false);
            $table->timestamps();

            $table->unique(['education_level_id', 'sequence']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('grade_levels');
        Schema::dropIfExists('education_levels');
    }
};
