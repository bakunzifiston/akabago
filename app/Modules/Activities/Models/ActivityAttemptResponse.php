<?php

declare(strict_types=1);

namespace App\Modules\Activities\Models;

use Illuminate\Database\Eloquent\Model;

final class ActivityAttemptResponse extends Model
{
    /** @var list<string> */
    protected $fillable = ['activity_attempt_id', 'sequence', 'target_item_id', 'chosen_item_id', 'is_correct', 'tries'];

    /** @return array{is_correct: 'boolean'} */
    protected function casts(): array
    {
        return ['is_correct' => 'boolean'];
    }
}
