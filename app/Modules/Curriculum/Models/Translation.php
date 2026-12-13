<?php

declare(strict_types=1);

namespace App\Modules\Curriculum\Models;

use Illuminate\Database\Eloquent\Model;

/** One translated label (for example a skill's name in Kinyarwanda). `reviewed` = a native speaker approved it. */
final class Translation extends Model
{
    /** @var list<string> */
    protected $fillable = ['translatable_type', 'translatable_id', 'locale', 'field', 'value', 'reviewed', 'last_edited_by_user_id', 'reviewed_by_user_id', 'reviewed_at'];

    /** The record types whose labels can be edited and reviewed. */
    public const TYPES = ['learning_area', 'competency', 'skill', 'learning_outcome'];

    /** @return array{reviewed: 'boolean', reviewed_at: 'datetime'} */
    protected function casts(): array
    {
        return ['reviewed' => 'boolean', 'reviewed_at' => 'datetime'];
    }
}
