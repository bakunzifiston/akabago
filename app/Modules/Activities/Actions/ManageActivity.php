<?php

declare(strict_types=1);

namespace App\Modules\Activities\Actions;

use App\Modules\Activities\Models\Activity;
use App\Modules\Activities\Models\ActivityTranslation;
use App\Modules\Activities\Models\ActivityVersion;
use App\Modules\Activities\Models\ActivityVersionItem;
use App\Modules\Activities\Types\ActivityTypeRegistry;
use App\Modules\Content\Models\ContentItem;
use App\Modules\Identity\Models\User;
use App\Support\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Authoring an activity while it is a draft: create, choose items, set options, write the title and instructions. */
final class ManageActivity
{
    private const CODE_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    public function __construct(private readonly AuditLogger $audit, private readonly ActivityTypeRegistry $types) {}

    public function create(User $actor, string $type): Activity
    {
        $this->authorize($actor);
        Validator::make(['type' => $type], ['type' => ['required', Rule::in($this->types->keys())]])->validate();

        return DB::transaction(function () use ($actor, $type): Activity {
            $activity = Activity::query()->create(['activity_code' => $this->uniqueCode(), 'activity_type' => $type, 'created_by_user_id' => $actor->id]);
            ActivityVersion::query()->create([
                'activity_id' => $activity->id, 'version_no' => 1, 'status' => ActivityVersion::DRAFT,
                'config' => ['options' => 3], 'created_by_user_id' => $actor->id, 'last_edited_by_user_id' => $actor->id,
            ]);
            $this->audit->record('activity.created', $activity, actorUserId: $actor->id, changes: ['activity_code' => $activity->activity_code, 'type' => $type]);

            return $activity;
        });
    }

    /**
     * @param  array<string, mixed>  $config
     * @param  list<int|string>  $itemIds
     */
    public function saveStructure(User $actor, ActivityVersion $version, array $config, array $itemIds): ActivityVersion
    {
        $this->authorize($actor);
        $this->requireDraft($version);

        $type = $this->types->get((string) Activity::query()->whereKey($version->activity_id)->value('activity_type'));
        $clean = $type->validateConfig($config);

        $ids = array_values(array_unique(array_map('intval', $itemIds)));
        $valid = ContentItem::query()->whereIn('id', $ids)->whereNotNull('current_version_id')->pluck('id')->map(fn ($i): int => (int) $i)->all();
        if (count($valid) !== count($ids)) {
            throw ValidationException::withMessages(['items' => (string) __('activities.errors.bad_items')]);
        }

        DB::transaction(function () use ($actor, $version, $clean, $ids): void {
            $version->forceFill(['config' => $clean, 'last_edited_by_user_id' => $actor->id])->save();

            ActivityVersionItem::query()->where('activity_version_id', $version->id)->whereNotIn('content_item_id', $ids)->get()->each->delete();
            foreach ($ids as $sequence => $id) {
                ActivityVersionItem::query()->updateOrCreate(['activity_version_id' => $version->id, 'content_item_id' => $id], ['sequence' => $sequence + 1]);
            }
            $this->audit->record('activity.structure_saved', $version, actorUserId: $actor->id, changes: ['items' => count($ids), 'options' => $clean['options']]);
        });

        return $version->fresh() ?? $version;
    }

    public function saveTranslation(User $actor, ActivityVersion $version, string $locale, string $title, ?string $instructions): ActivityTranslation
    {
        $this->authorize($actor);
        $this->requireDraft($version);

        $data = Validator::make(['locale' => $locale, 'title' => $title, 'instructions' => $instructions], [
            'locale' => ['required', Rule::exists('languages', 'code')->where('is_content_language', true)],
            'title' => ['required', 'string', 'min:1', 'max:150'],
            'instructions' => ['nullable', 'string', 'max:500'],
        ])->validate();

        $clean = fn (?string $v): ?string => $v === null || trim($v) === '' ? null : trim((string) preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $v));

        $row = ActivityTranslation::query()->updateOrCreate(
            ['activity_version_id' => $version->id, 'locale' => $data['locale']],
            ['title' => $clean($data['title']), 'instructions' => $clean($data['instructions'])],
        );
        $version->forceFill(['last_edited_by_user_id' => $actor->id])->save();
        $this->audit->record('activity.translation_saved', $version, actorUserId: $actor->id, changes: ['locale' => $data['locale']]);

        return $row;
    }

    public function newVersion(User $actor, Activity $activity): ActivityVersion
    {
        $this->authorize($actor);

        if (ActivityVersion::query()->where('activity_id', $activity->id)->where('status', ActivityVersion::DRAFT)->exists()) {
            throw ValidationException::withMessages(['version' => (string) __('activities.errors.open_version')]);
        }

        return DB::transaction(function () use ($actor, $activity): ActivityVersion {
            $base = ActivityVersion::query()->where('activity_id', $activity->id)->orderByDesc('version_no')->firstOrFail();
            $new = ActivityVersion::query()->create([
                'activity_id' => $activity->id, 'version_no' => $base->version_no + 1, 'status' => ActivityVersion::DRAFT,
                'config' => $base->config, 'created_by_user_id' => $actor->id, 'last_edited_by_user_id' => $actor->id,
            ]);
            foreach ($base->items as $i) {
                ActivityVersionItem::query()->create(['activity_version_id' => $new->id, 'content_item_id' => $i->content_item_id, 'sequence' => $i->sequence]);
            }
            foreach ($base->translations as $t) {
                ActivityTranslation::query()->create(['activity_version_id' => $new->id, 'locale' => $t->locale, 'title' => $t->title, 'instructions' => $t->instructions]);
            }
            $this->audit->record('activity_version.created', $new, actorUserId: $actor->id, changes: ['version_no' => $new->version_no]);

            return $new;
        });
    }

    private function authorize(User $actor): void
    {
        Gate::forUser($actor)->authorize('manage', Activity::class);
    }

    private function requireDraft(ActivityVersion $version): void
    {
        if ($version->status !== ActivityVersion::DRAFT) {
            throw ValidationException::withMessages(['version' => (string) __('activities.errors.not_draft')]);
        }
    }

    private function uniqueCode(): string
    {
        do {
            $code = 'AC-'.collect(range(1, 8))->map(fn (): string => self::CODE_ALPHABET[random_int(0, strlen(self::CODE_ALPHABET) - 1)])->implode('');
        } while (Activity::query()->where('activity_code', $code)->exists());

        return $code;
    }
}
