<?php

declare(strict_types=1);

namespace App\Modules\Content\Actions;

use App\Modules\Content\Actions\Concerns\GuardsContent;
use App\Modules\Content\Models\ContentItem;
use App\Modules\Content\Models\ContentItemVersion;
use App\Modules\Identity\Models\User;
use App\Support\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;

/** Links an item to curriculum skills. Allowed only while the item's newest version is still a draft. */
final class SetItemSkills
{
    use GuardsContent;

    public function __construct(private readonly AuditLogger $audit) {}

    /** @param  list<int|string>  $skillIds */
    public function handle(User $actor, ContentItem $item, array $skillIds): void
    {
        $this->authorizeManage($actor);

        $latest = ContentItemVersion::query()->where('content_item_id', $item->id)->orderByDesc('version_no')->firstOrFail();
        $this->requireStatus($latest, [ContentItemVersion::DRAFT]);

        $ids = array_values(array_unique(array_map('intval', $skillIds)));

        // Only skills of a framework that is not retired.
        $valid = DB::table('skills')->join('curriculum_frameworks', 'curriculum_frameworks.id', '=', 'skills.framework_id')
            ->whereIn('skills.id', $ids)->where('curriculum_frameworks.status', '!=', 'retired')->pluck('skills.id')->all();

        if (count($valid) !== count($ids)) {
            $this->fail('skills', 'content.errors.bad_skills');
        }

        $item->skills()->sync($valid);
        $this->audit->record('content_item.skills_set', $item, actorUserId: $actor->id, changes: ['count' => count($valid)]);
    }
}
