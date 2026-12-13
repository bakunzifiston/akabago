<?php

declare(strict_types=1);

namespace App\Modules\Content\Actions;

use App\Modules\Content\Actions\Concerns\GuardsContent;
use App\Modules\Content\Models\ContentItem;
use App\Modules\Content\Models\ContentItemVersion;
use App\Modules\Identity\Models\User;
use App\Support\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

final class CreateContentItem
{
    use GuardsContent;

    private const CODE_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    public function __construct(private readonly AuditLogger $audit) {}

    public function handle(User $actor, string $itemType): ContentItem
    {
        $this->authorizeManage($actor);

        $data = Validator::make(['item_type' => $itemType], ['item_type' => ['required', Rule::in(config('akabago.content.item_types'))]])->validate();

        return DB::transaction(function () use ($actor, $data): ContentItem {
            $item = ContentItem::query()->create([
                'content_code' => $this->uniqueCode(), 'item_type' => $data['item_type'], 'created_by_user_id' => $actor->id,
            ]);

            ContentItemVersion::query()->create(['content_item_id' => $item->id, 'version_no' => 1, 'status' => ContentItemVersion::DRAFT, 'created_by_user_id' => $actor->id]);

            $this->audit->record('content_item.created', $item, actorUserId: $actor->id, changes: ['content_code' => $item->content_code, 'item_type' => $item->item_type]);

            return $item;
        });
    }

    private function uniqueCode(): string
    {
        do {
            $code = 'CI-'.collect(range(1, 8))->map(fn (): string => self::CODE_ALPHABET[random_int(0, strlen(self::CODE_ALPHABET) - 1)])->implode('');
        } while (ContentItem::query()->where('content_code', $code)->exists());

        return $code;
    }
}
