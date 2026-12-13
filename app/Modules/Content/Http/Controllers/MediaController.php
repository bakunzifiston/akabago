<?php

declare(strict_types=1);

namespace App\Modules\Content\Http\Controllers;

use App\Modules\Content\Models\ContentItem;
use App\Modules\Content\Models\ContentItemVersion;
use App\Modules\Content\Models\ContentVersionAsset;
use App\Modules\Content\Models\MediaAsset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The only way an uploaded file leaves the system.
 *
 * Files live on the private disk and have random names, so there is no URL to guess. A signed-in user may
 * fetch a file only if it is clean AND either they work with content, or it belongs to a PUBLISHED version.
 * Anything else is a plain 404, so the response never confirms that a file exists.
 */
final class MediaController
{
    public function __invoke(Request $request, string $publicId): StreamedResponse
    {
        $user = $request->user();
        $asset = MediaAsset::query()->where('public_id', $publicId)->first();

        abort_if($user === null || ! $user->isActive() || $asset === null || ! $asset->isServable(), 404);

        $isPublished = ContentVersionAsset::query()->where('media_asset_id', $asset->id)
            ->whereIn('content_item_version_id', ContentItemVersion::query()->where('status', ContentItemVersion::PUBLISHED)->select('id'))->exists();

        $allowed = $isPublished || Gate::forUser($user)->allows('viewAny', ContentItem::class);

        abort_unless($allowed, 404);

        return Storage::disk($asset->disk)->response($asset->path, null, [
            'Content-Type' => $asset->mime,
            'Content-Disposition' => 'inline',
            'X-Content-Type-Options' => 'nosniff',
            // PUBLISHED media may be cached by the browser (helpful on slow connections). Anything else is staff-only
            // and must never be kept: on a shared device the next person to sign in would otherwise be served it
            // from the browser cache without the server ever being asked.
            'Cache-Control' => $isPublished ? 'private, max-age=3600' : 'private, no-store',
            'Vary' => 'Cookie',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
        ]);
    }
}
