<?php

declare(strict_types=1);

namespace App\Modules\Curriculum\Models;

use App\Modules\Curriculum\Models\Concerns\HasLabels;
use Illuminate\Database\Eloquent\Model;

final class LearningArea extends Model
{
    use HasLabels;

    public const LABEL_TYPE = 'learning_area';

    protected $table = 'learning_areas';

    /** @var list<string> */
    protected $fillable = ['framework_id', 'code', 'official_code', 'domain', 'parent_id', 'sequence', 'source_reference'];
}
