<?php

declare(strict_types=1);

namespace App\Modules\Curriculum\Models;

use App\Support\Database\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A versioned curriculum document structure. Rwanda's national curriculum is the PRIMARY framework;
 * international best practice is SUPPLEMENTARY and can never be primary.
 */
final class CurriculumFramework extends Model
{
    use HasPublicId;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_RETIRED = 'retired';

    public const JURISDICTIONS = ['national', 'international_reference', 'internal'];

    public const PRECEDENCES = ['primary', 'supplementary'];

    /** @var list<string> */
    protected $fillable = [
        'name', 'issuer', 'version', 'jurisdiction', 'precedence', 'education_level_id', 'status', 'source_document_id',
        'created_by_user_id', 'activated_by_user_id', 'activated_at', 'effective_from', 'effective_to',
    ];

    /** @return array{activated_at: 'datetime', effective_from: 'date', effective_to: 'date'} */
    protected function casts(): array
    {
        return ['activated_at' => 'datetime', 'effective_from' => 'date', 'effective_to' => 'date'];
    }

    public function isDraft(): bool
    {
        return $this->status === self::STATUS_DRAFT;
    }

    /** @return BelongsTo<SourceDocument, $this> */
    public function sourceDocument(): BelongsTo
    {
        return $this->belongsTo(SourceDocument::class);
    }

    /** @return HasMany<LearningArea, $this> */
    public function learningAreas(): HasMany
    {
        return $this->hasMany(LearningArea::class, 'framework_id')->orderBy('sequence')->orderBy('id');
    }

    /** @return HasMany<Competency, $this> */
    public function competencies(): HasMany
    {
        return $this->hasMany(Competency::class, 'framework_id')->orderBy('sequence')->orderBy('id');
    }

    /** @return HasMany<Skill, $this> */
    public function skills(): HasMany
    {
        return $this->hasMany(Skill::class, 'framework_id')->orderBy('sequence')->orderBy('id');
    }

    /** @return HasMany<LearningOutcome, $this> */
    public function learningOutcomes(): HasMany
    {
        return $this->hasMany(LearningOutcome::class, 'framework_id')->orderBy('sequence')->orderBy('id');
    }
}
