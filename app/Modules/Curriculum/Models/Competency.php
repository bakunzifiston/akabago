<?php

declare(strict_types=1);

namespace App\Modules\Curriculum\Models;

use App\Modules\Curriculum\Models\Concerns\HasLabels;
use Illuminate\Database\Eloquent\Model;

final class Competency extends Model
{
    use HasLabels;

    public const LABEL_TYPE = 'competency';

    protected $table = 'competencies';

    /** @var list<string> */
    protected $fillable = ['framework_id', 'code', 'official_code', 'kind', 'learning_area_id', 'parent_id', 'sequence', 'source_reference'];
}
