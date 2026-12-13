<?php

declare(strict_types=1);

namespace App\Modules\Content\Models;

use App\Support\Database\HasPublicId;
use Illuminate\Database\Eloquent\Model;

/** An uploaded, sanitised file on the PRIVATE disk. Never served directly: see MediaController. */
final class MediaAsset extends Model
{
    use HasPublicId;

    public const KIND_IMAGE = 'image';

    public const KIND_AUDIO = 'audio';

    public const SCAN_PENDING = 'pending';

    public const SCAN_CLEAN = 'clean';

    public const SCAN_REJECTED = 'rejected';

    /** @var list<string> */
    protected $fillable = ['kind', 'disk', 'path', 'original_name', 'mime', 'size_bytes', 'sha256', 'width', 'height', 'scan_status', 'uploaded_by_user_id'];

    /** @var list<string> */
    protected $hidden = ['disk', 'path'];

    public function isServable(): bool
    {
        return $this->scan_status === self::SCAN_CLEAN;
    }
}
