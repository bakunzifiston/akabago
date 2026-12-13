<?php

declare(strict_types=1);

namespace App\Modules\Curriculum\Models;

use App\Modules\Curriculum\Models\Concerns\HasLabels;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

final class LearningOutcome extends Model
{
    use HasLabels;

    public const LABEL_TYPE = 'learning_outcome';

    protected $table = 'learning_outcomes';

    /** @var list<string> */
    protected $fillable = ['framework_id', 'learning_area_id', 'grade_level_id', 'code', 'official_code', 'outcome_type', 'parent_id', 'sequence', 'source_reference'];

    /** @return BelongsToMany<Skill, $this> */
    public function skills(): BelongsToMany
    {
        return $this->belongsToMany(Skill::class, 'outcome_skill', 'learning_outcome_id', 'skill_id')->withPivot('framework_id');
    }
}
