<?php

declare(strict_types=1);

namespace App\Modules\Content\Services;

use App\Modules\Content\Models\MediaAsset;
use App\Modules\Identity\Models\User;
use App\Support\Audit\AuditLogger;
use finfo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * The ONLY way a file enters the system.
 *
 *  - The type is decided by the file's real bytes, never by its name or the browser's claim.
 *  - Images are decoded and re-encoded as WebP: this removes hidden metadata (location, device) and defuses
 *    files that are valid images and something else at once. SVG is not accepted.
 *  - Size and dimension limits stop oversized files and decompression bombs.
 *  - Files are stored on the PRIVATE disk under random names. The original name is kept only as a label.
 */
final class MediaStorage
{
    public const MAX_IMAGE_BYTES = 2 * 1024 * 1024;

    public const MAX_AUDIO_BYTES = 5 * 1024 * 1024;

    public const MAX_DIMENSION = 4096;

    public const MAX_PIXELS = 16_000_000;

    private const IMAGE_TYPES = ['image/png', 'image/jpeg', 'image/webp'];

    /** declared mime (as detected) => canonical mime we store */
    private const AUDIO_TYPES = [
        'audio/mpeg' => ['mp3', 'audio/mpeg'], 'audio/ogg' => ['ogg', 'audio/ogg'], 'application/ogg' => ['ogg', 'audio/ogg'],
        'audio/wav' => ['wav', 'audio/wav'], 'audio/x-wav' => ['wav', 'audio/wav'], 'audio/vnd.wave' => ['wav', 'audio/wav'],
        'audio/mp4' => ['m4a', 'audio/mp4'], 'audio/x-m4a' => ['m4a', 'audio/mp4'], 'video/mp4' => ['m4a', 'audio/mp4'],
    ];

    public function __construct(private readonly MediaScanner $scanner, private readonly AuditLogger $audit) {}

    public function store(User $uploader, string $bytes, ?string $originalName = null): MediaAsset
    {
        if ($bytes === '' || strlen($bytes) > self::MAX_AUDIO_BYTES) {
            throw $this->reject('content.media.size');
        }

        $detected = (string) (new finfo(FILEINFO_MIME_TYPE))->buffer($bytes);

        if (in_array($detected, self::IMAGE_TYPES, true)) {
            [$bytes, $mime, $ext, $width, $height] = $this->sanitiseImage($bytes);
            $kind = MediaAsset::KIND_IMAGE;
        } elseif (isset(self::AUDIO_TYPES[$detected])) {
            [$ext, $mime] = self::AUDIO_TYPES[$detected];
            $kind = MediaAsset::KIND_AUDIO;
            $width = $height = null;
        } else {
            throw $this->reject('content.media.type');
        }

        try {
            $clean = $this->scanner->isClean($bytes, $kind, $mime);
        } catch (MediaScanUnavailable $e) {
            // Fail closed: if the file could not be checked it is not stored. Operators see the reason in the log.
            report($e);
            throw $this->reject('content.media.scan_unavailable');
        }

        if (! $clean) {
            throw $this->reject('content.media.rejected');
        }

        $hash = hash('sha256', $bytes);

        // Identical content is stored once.
        $existing = MediaAsset::query()->where('sha256', $hash)->where('kind', $kind)->first();
        if ($existing !== null) {
            return $existing;
        }

        $path = 'media/'.now()->format('Y/m').'/'.Str::lower((string) Str::ulid()).'.'.$ext;
        Storage::disk('local')->put($path, $bytes);

        $asset = MediaAsset::query()->create([
            'kind' => $kind, 'disk' => 'local', 'path' => $path,
            'original_name' => $originalName === null ? null : mb_substr(preg_replace('/[^\p{L}\p{N}._ -]/u', '', basename($originalName)) ?? '', 0, 200),
            'mime' => $mime, 'size_bytes' => strlen($bytes), 'sha256' => $hash, 'width' => $width, 'height' => $height,
            'scan_status' => MediaAsset::SCAN_CLEAN, 'uploaded_by_user_id' => $uploader->id,
        ]);

        $this->audit->record('media.uploaded', $asset, actorUserId: $uploader->id, changes: ['kind' => $kind, 'mime' => $mime, 'size_bytes' => $asset->size_bytes]);

        return $asset;
    }

    /**
     * Removes a file that was stored for a request which then failed, so a rejected request leaves no trace.
     * Does nothing if any content version still uses the file.
     */
    public function discardIfUnused(MediaAsset $asset): void
    {
        $used = DB::table('content_item_version_assets')->where('media_asset_id', $asset->id)->exists();

        if (! $used) {
            Storage::disk($asset->disk)->delete($asset->path);
            $asset->delete();
        }
    }

    /** @return array{0: string, 1: string, 2: string, 3: int, 4: int} bytes, mime, extension, width, height */
    private function sanitiseImage(string $bytes): array
    {
        if (strlen($bytes) > self::MAX_IMAGE_BYTES) {
            throw $this->reject('content.media.size');
        }

        $info = @getimagesizefromstring($bytes);
        if ($info === false) {
            throw $this->reject('content.media.corrupt');
        }

        [$w, $h] = $info;
        // Checked BEFORE decoding: a tiny file can describe an enormous image.
        if ($w < 1 || $h < 1 || $w > self::MAX_DIMENSION || $h > self::MAX_DIMENSION || $w * $h > self::MAX_PIXELS) {
            throw $this->reject('content.media.dimensions');
        }

        $image = @imagecreatefromstring($bytes);
        if ($image === false) {
            throw $this->reject('content.media.corrupt');
        }

        imagepalettetotruecolor($image);
        imagealphablending($image, false);
        imagesavealpha($image, true);

        ob_start();
        $ok = imagewebp($image, null, 85);
        $encoded = (string) ob_get_clean();
        imagedestroy($image);

        if (! $ok || $encoded === '') {
            throw $this->reject('content.media.corrupt');
        }

        return [$encoded, 'image/webp', 'webp', $w, $h];
    }

    private function reject(string $key): ValidationException
    {
        return ValidationException::withMessages(['file' => (string) __($key)]);
    }
}
