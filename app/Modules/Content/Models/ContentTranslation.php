<?php

declare(strict_types=1);

namespace App\Modules\Content\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/** The words of an item in one language. Editable only while the version is a draft. */
final class ContentTranslation extends Model
{
    protected $table = 'content_item_version_translations';

    /** @var list<string> */
    protected $fillable = [
        'content_item_version_id', 'locale', 'title', 'body', 'pronunciation_hint', 'reviewed',
        'last_edited_by_user_id', 'reviewed_by_user_id', 'reviewed_at',
    ];

    /** @return array{reviewed: 'boolean', reviewed_at: 'datetime'} */
    protected function casts(): array
    {
        return ['reviewed' => 'boolean', 'reviewed_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        $guard = function (self $row): void {
            $status = ContentItemVersion::query()->whereKey($row->content_item_version_id)->value('status');

            if ($status === ContentItemVersion::DRAFT) {
                return;
            }

            // While a version is in review, the ONLY change allowed is recording a review.
            if ($status === ContentItemVersion::IN_REVIEW && $row->exists
                && array_diff(array_keys($row->getDirty()), ['reviewed', 'reviewed_by_user_id', 'reviewed_at', 'updated_at']) === []) {
                return;
            }

            throw new LogicException('The wording of a version can only be changed while it is a draft.');
        };

        self::creating($guard);
        self::updating($guard);
        self::deleting($guard);
    }

    /** @return BelongsTo<ContentItemVersion, $this> */
    public function version(): BelongsTo
    {
        return $this->belongsTo(ContentItemVersion::class, 'content_item_version_id');
    }
}
