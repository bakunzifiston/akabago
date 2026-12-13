<?php

declare(strict_types=1);

namespace App\Modules\Curriculum\Models;

use App\Modules\Curriculum\Models\Concerns\HasLabels;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class Skill extends Model
{
    use HasLabels;

    public const LABEL_TYPE = 'skill';

    protected $table = 'skills';

    /** @var list<string> */
    protected $fillable = ['framework_id', 'competency_id', 'code', 'official_code', 'sequence', 'source_reference'];

    /** @return BelongsTo<Competency, $this> */
    public function competency(): BelongsTo
    {
        return $this->belongsTo(Competency::class);
    }
}
