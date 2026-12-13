<?php

declare(strict_types=1);

namespace App\Modules\Content\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/** A file attached to a version, with its alt text (images) or language (audio). Draft only. */
final class ContentVersionAsset extends Model
{
    protected $table = 'content_item_version_assets';

    /** @var list<string> */
    protected $fillable = ['content_item_version_id', 'media_asset_id', 'role', 'locale', 'alt_text', 'sort'];

    protected static function booted(): void
    {
        $guard = function (self $row): void {
            $status = ContentItemVersion::query()->whereKey($row->content_item_version_id)->value('status');

            if ($status !== ContentItemVersion::DRAFT) {
                throw new LogicException('Media can only be changed while the version is a draft.');
            }
        };

        self::creating($guard);
        self::updating($guard);
        self::deleting($guard);
    }

    /** @return BelongsTo<MediaAsset, $this> */
    public function asset(): BelongsTo
    {
        return $this->belongsTo(MediaAsset::class, 'media_asset_id');
    }
}
