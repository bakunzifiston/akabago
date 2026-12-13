<?php

declare(strict_types=1);

namespace App\Modules\Curriculum\Models;

use Database\Factories\GradeLevelFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A class level (for example a nursery year or a primary grade). Names and ages come from verified sources. */
final class GradeLevel extends Model
{
    /** @use HasFactory<GradeLevelFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'education_level_id', 'code', 'name', 'sequence',
        'typical_age_min_months', 'typical_age_max_months', 'is_placeholder',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['is_placeholder' => 'boolean'];
    }

    /** @return BelongsTo<EducationLevel, $this> */
    public function educationLevel(): BelongsTo
    {
        return $this->belongsTo(EducationLevel::class);
    }

    protected static function newFactory(): GradeLevelFactory
    {
        return GradeLevelFactory::new();
    }
}
