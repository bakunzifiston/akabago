<?php

declare(strict_types=1);

namespace App\Modules\Content\Actions;

use App\Modules\Content\Actions\Concerns\GuardsContent;
use App\Modules\Content\Models\ContentItemVersion;
use App\Modules\Content\Models\ContentVersionAsset;
use App\Modules\Content\Models\MediaAsset;
use App\Modules\Identity\Models\User;
use App\Support\Audit\AuditLogger;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/** Attaches an uploaded file to a draft. Images need alt text. Audio needs the language it is spoken in. */
final class AttachMedia
{
    use GuardsContent;

    public function __construct(private readonly AuditLogger $audit) {}

    public function handle(User $actor, ContentItemVersion $version, MediaAsset $asset, ?string $locale, ?string $altText): ContentVersionAsset
    {
        $this->authorizeManage($actor);
        $this->requireStatus($version, [ContentItemVersion::DRAFT]);

        if (! $asset->isServable()) {
            $this->fail('file', 'content.media.rejected');
        }

        $rules = $asset->kind === MediaAsset::KIND_IMAGE
            ? ['alt' => ['required', 'string', 'min:2', 'max:300']]
            : ['locale' => ['required', Rule::exists('languages', 'code')->where('is_content_language', true)]];

        $data = Validator::make(['alt' => $altText, 'locale' => $locale], $rules)->validate();

        if (ContentVersionAsset::query()->where('content_item_version_id', $version->id)->where('media_asset_id', $asset->id)->exists()) {
            $this->fail('file', 'content.media.already_attached');
        }

        $row = ContentVersionAsset::query()->create([
            'content_item_version_id' => $version->id, 'media_asset_id' => $asset->id, 'role' => $asset->kind,
            'locale' => $asset->kind === MediaAsset::KIND_AUDIO ? $data['locale'] : null,
            'alt_text' => $asset->kind === MediaAsset::KIND_IMAGE ? trim($data['alt']) : null,
            'sort' => (int) ContentVersionAsset::query()->where('content_item_version_id', $version->id)->max('sort') + 1,
        ]);

        $this->audit->record('content_media.attached', $row, actorUserId: $actor->id, changes: ['version_id' => $version->id, 'kind' => $asset->kind]);

        return $row;
    }

    public function detach(User $actor, ContentItemVersion $version, int $versionAssetId): void
    {
        $this->authorizeManage($actor);
        $this->requireStatus($version, [ContentItemVersion::DRAFT]);

        ContentVersionAsset::query()->where('content_item_version_id', $version->id)->whereKey($versionAssetId)->firstOrFail()->delete();
        $this->audit->record('content_media.detached', null, actorUserId: $actor->id, changes: ['version_id' => $version->id]);
    }
}
