<?php

declare(strict_types=1);

namespace App\Modules\Content\Actions;

use App\Modules\Content\Actions\Concerns\GuardsContent;
use App\Modules\Content\Models\ContentItem;
use App\Modules\Content\Models\ContentItemVersion;
use App\Modules\Content\Models\ContentTranslation;
use App\Modules\Content\Models\ContentVersionAsset;
use App\Modules\Identity\Enums\PlatformRole;
use App\Modules\Identity\Models\User;
use App\Support\Audit\AuditLogger;
use App\Support\Notifications\Notifier;
use Illuminate\Support\Facades\DB;

/**
 * The review workflow, one method per transition. Two-person rules:
 *   - the person who wrote the words cannot approve those words,
 *   - the version's author and the person who submitted it cannot approve it.
 */
final class AdvanceContentVersion
{
    use GuardsContent;

    public function __construct(private readonly AuditLogger $audit, private readonly Notifier $notifier) {}

    public function submit(User $actor, ContentItemVersion $version): ContentItemVersion
    {
        $this->authorizeManage($actor);
        $this->requireStatus($version, [ContentItemVersion::DRAFT]);

        if (! ContentTranslation::query()->where('content_item_version_id', $version->id)->exists()) {
            $this->fail('version', 'content.errors.no_wording');
        }
        $incomplete = ContentVersionAsset::query()->where('content_item_version_id', $version->id)
            ->where(fn ($q) => $q->where('role', 'image')->where(fn ($i) => $i->whereNull('alt_text')->orWhere('alt_text', ''))
                ->orWhere(fn ($a) => $a->where('role', 'audio')->whereNull('locale')))->exists();
        if ($incomplete) {
            $this->fail('version', 'content.errors.media_incomplete');
        }

        $version->forceFill(['status' => ContentItemVersion::IN_REVIEW, 'submitted_by_user_id' => $actor->id, 'submitted_at' => now()])->save();
        $this->audit->record('content_version.submitted', $version, actorUserId: $actor->id);

        // Tell everyone who could review it (never the people who wrote or submitted it: they may not approve).
        $involved = array_filter([$version->created_by_user_id, $actor->id, ...ContentTranslation::query()->where('content_item_version_id', $version->id)->pluck('last_edited_by_user_id')->all()]);
        $this->notifier->send(
            User::query()->where('status', User::STATUS_ACTIVE)->whereNotIn('id', $involved)
                ->whereHas('platformRoleAssignments', fn ($q) => $q->whereIn('role', [PlatformRole::ContentAdmin->value, PlatformRole::SuperAdmin->value]))->get(),
            'content.review_requested',
            $this->itemParams($version),
        );

        return $version;
    }

    public function reviewTranslation(User $reviewer, ContentTranslation $translation): ContentTranslation
    {
        $this->authorizeManage($reviewer);
        // Loaded explicitly: strict mode forbids lazy-loading the relation.
        $version = ContentItemVersion::query()->findOrFail($translation->content_item_version_id);
        $this->requireStatus($version, [ContentItemVersion::IN_REVIEW]);

        if ($translation->last_edited_by_user_id === $reviewer->id) {
            $this->fail('translation', 'content.errors.own_wording');
        }

        $translation->forceFill(['reviewed' => true, 'reviewed_by_user_id' => $reviewer->id, 'reviewed_at' => now()])->save();
        $this->audit->record('content_translation.reviewed', $translation, actorUserId: $reviewer->id, changes: ['version_id' => $version->id, 'locale' => $translation->locale]);

        return $translation;
    }

    public function approve(User $approver, ContentItemVersion $version): ContentItemVersion
    {
        $this->authorizeManage($approver);
        $this->requireStatus($version, [ContentItemVersion::IN_REVIEW]);

        $translations = ContentTranslation::query()->where('content_item_version_id', $version->id)->get();
        if ($translations->isEmpty() || $translations->contains(fn (ContentTranslation $t): bool => ! $t->reviewed)) {
            $this->fail('version', 'content.errors.unreviewed_wording');
        }

        $involved = array_filter([$version->created_by_user_id, $version->submitted_by_user_id, ...$translations->pluck('last_edited_by_user_id')->all()]);
        if (in_array($approver->id, $involved, true)) {
            $this->fail('version', 'content.errors.approver_involved');
        }

        $version->forceFill(['status' => ContentItemVersion::APPROVED, 'approved_by_user_id' => $approver->id, 'approved_at' => now()])->save();
        $this->audit->record('content_version.approved', $version, actorUserId: $approver->id);

        $this->notifier->send(User::query()->whereIn('id', array_filter([$version->created_by_user_id, $version->submitted_by_user_id]))->whereKeyNot($approver->id)->get(), 'content.approved', $this->itemParams($version));

        return $version;
    }

    /** Sends a version back for changes. All review marks are cleared, because the words may now change. */
    public function returnToDraft(User $actor, ContentItemVersion $version): ContentItemVersion
    {
        $this->authorizeManage($actor);
        $this->requireStatus($version, [ContentItemVersion::IN_REVIEW, ContentItemVersion::APPROVED]);

        $submitter = $version->submitted_by_user_id;

        DB::transaction(function () use ($actor, $version): void {
            // Reviews are cleared while still in review (the only state in which that is allowed), then the status moves.
            if ($version->status === ContentItemVersion::APPROVED) {
                $version->forceFill(['status' => ContentItemVersion::IN_REVIEW])->save();
            }
            ContentTranslation::query()->where('content_item_version_id', $version->id)
                ->update(['reviewed' => false, 'reviewed_by_user_id' => null, 'reviewed_at' => null]);

            $version->forceFill(['status' => ContentItemVersion::DRAFT, 'submitted_by_user_id' => null, 'submitted_at' => null, 'approved_by_user_id' => null, 'approved_at' => null])->save();
            $this->audit->record('content_version.returned_to_draft', $version, actorUserId: $actor->id);
        });

        $this->notifier->send(User::query()->whereIn('id', array_filter([$version->created_by_user_id, $submitter]))->whereKeyNot($actor->id)->get(), 'content.returned', $this->itemParams($version));

        return $version;
    }

    public function publish(User $publisher, ContentItemVersion $version): ContentItemVersion
    {
        $this->authorizeManage($publisher);
        $this->requireStatus($version, [ContentItemVersion::APPROVED]);

        DB::transaction(function () use ($publisher, $version): void {
            // The previously published version is retired: exactly one version of an item is live.
            ContentItemVersion::query()->where('content_item_id', $version->content_item_id)
                ->where('status', ContentItemVersion::PUBLISHED)->get()
                ->each(fn (ContentItemVersion $old) => $old->forceFill(['status' => ContentItemVersion::RETIRED])->save());

            $version->forceFill(['status' => ContentItemVersion::PUBLISHED, 'published_by_user_id' => $publisher->id, 'published_at' => now()])->save();
            $version->item->forceFill(['current_version_id' => $version->id])->save();

            $this->audit->record('content_version.published', $version, actorUserId: $publisher->id, changes: ['version_no' => $version->version_no]);
        });

        return $version;
    }

    public function retire(User $actor, ContentItemVersion $version): ContentItemVersion
    {
        $this->authorizeManage($actor);
        $this->requireStatus($version, [ContentItemVersion::PUBLISHED]);

        DB::transaction(function () use ($actor, $version): void {
            $version->forceFill(['status' => ContentItemVersion::RETIRED])->save();
            $version->item->forceFill(['current_version_id' => null])->save();
            $this->audit->record('content_version.retired', $version, actorUserId: $actor->id);
        });

        return $version;
    }

    /** Starts a new draft from the live (or latest) version. Copied wording counts as written by the copier. */
    public function newVersion(User $actor, ContentItem $item): ContentItemVersion
    {
        $this->authorizeManage($actor);

        $open = ContentItemVersion::query()->where('content_item_id', $item->id)
            ->whereIn('status', [ContentItemVersion::DRAFT, ContentItemVersion::IN_REVIEW, ContentItemVersion::APPROVED])->exists();
        if ($open) {
            $this->fail('version', 'content.errors.open_version');
        }

        return DB::transaction(function () use ($actor, $item): ContentItemVersion {
            $base = ContentItemVersion::query()->where('content_item_id', $item->id)->orderByDesc('version_no')->firstOrFail();

            $new = ContentItemVersion::query()->create([
                'content_item_id' => $item->id, 'version_no' => $base->version_no + 1, 'status' => ContentItemVersion::DRAFT, 'created_by_user_id' => $actor->id,
            ]);

            foreach ($base->translations as $t) {
                ContentTranslation::query()->create([
                    'content_item_version_id' => $new->id, 'locale' => $t->locale, 'title' => $t->title, 'body' => $t->body,
                    'pronunciation_hint' => $t->pronunciation_hint, 'reviewed' => false, 'last_edited_by_user_id' => $actor->id,
                ]);
            }
            foreach ($base->assets as $a) {
                ContentVersionAsset::query()->create([
                    'content_item_version_id' => $new->id, 'media_asset_id' => $a->media_asset_id, 'role' => $a->role,
                    'locale' => $a->locale, 'alt_text' => $a->alt_text, 'sort' => $a->sort,
                ]);
            }

            $this->audit->record('content_version.created', $new, actorUserId: $actor->id, changes: ['version_no' => $new->version_no, 'based_on' => $base->version_no]);

            return $new;
        });
    }

    /** @return array<string, string> */
    private function itemParams(ContentItemVersion $version): array
    {
        $item = ContentItem::query()->findOrFail($version->content_item_id);

        return ['item' => $item->public_id, 'code' => (string) $item->content_code, 'version' => (string) $version->version_no];
    }
}
