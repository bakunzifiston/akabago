<?php

declare(strict_types=1);

namespace App\Modules\Curriculum\Models;

use Database\Factories\EducationLevelFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Reference data. Rows come from verified curriculum documents. Nothing is invented or seeded in production. */
final class EducationLevel extends Model
{
    /** @use HasFactory<EducationLevelFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = ['code', 'sequence', 'is_placeholder'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['is_placeholder' => 'boolean'];
    }

    /** @return HasMany<GradeLevel, $this> */
    public function gradeLevels(): HasMany
    {
        return $this->hasMany(GradeLevel::class);
    }

    protected static function newFactory(): EducationLevelFactory
    {
        return EducationLevelFactory::new();
    }
}
