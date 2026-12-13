<?php

declare(strict_types=1);

namespace App\Modules\Curriculum\Models;

use App\Modules\Identity\Models\User;
use App\Support\Database\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A document a framework is derived from. Must be reviewed by a second person before a framework can go live. */
final class SourceDocument extends Model
{
    use HasPublicId;

    /** @var list<string> */
    protected $fillable = ['title', 'issuer', 'edition', 'year', 'url', 'licence_notes', 'created_by_user_id', 'reviewed_by_user_id', 'reviewed_at'];

    /** @return array{reviewed_at: 'datetime'} */
    protected function casts(): array
    {
        return ['reviewed_at' => 'datetime'];
    }

    public function isReviewed(): bool
    {
        return $this->reviewed_by_user_id !== null && $this->reviewed_at !== null;
    }

    /** @return BelongsTo<User, $this> */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by_user_id');
    }
}
