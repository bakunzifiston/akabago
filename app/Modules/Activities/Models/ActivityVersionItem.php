<?php

declare(strict_types=1);

namespace App\Modules\Activities\Models;

use App\Modules\Content\Models\ContentItem;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

final class ActivityVersionItem extends Model
{
    /** @var list<string> */
    protected $fillable = ['activity_version_id', 'content_item_id', 'sequence'];

    protected static function booted(): void
    {
        $guard = function (self $row): void {
            if (ActivityVersion::query()->whereKey($row->activity_version_id)->value('status') !== ActivityVersion::DRAFT) {
                throw new LogicException('An activity can only be changed while its version is a draft.');
            }
        };

        self::creating($guard);
        self::updating($guard);
        self::deleting($guard);
    }

    /** @return BelongsTo<ContentItem, $this> */
    public function item(): BelongsTo
    {
        return $this->belongsTo(ContentItem::class, 'content_item_id');
    }
}
