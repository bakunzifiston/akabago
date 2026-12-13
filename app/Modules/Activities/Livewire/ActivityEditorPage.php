<?php

declare(strict_types=1);

namespace App\Modules\Activities\Livewire;

use App\Modules\Activities\Actions\ManageActivity;
use App\Modules\Activities\Actions\PublishActivity;
use App\Modules\Activities\Models\Activity;
use App\Modules\Activities\Models\ActivityVersion;
use App\Modules\Activities\Services\ActivityPlayData;
use App\Modules\Content\Models\ContentItem;
use App\Modules\Curriculum\Models\Language;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('components.layouts.portal')]
final class ActivityEditorPage extends Component
{
    #[Locked]
    public string $activityId = '';

    #[Url(as: 'v', history: false)]
    public string $versionNo = '';

    public int $options = 3;

    /** @var list<string> */
    public array $item_ids = [];

    public string $tr_locale = '';

    public string $tr_title = '';

    public string $tr_instructions = '';

    public function mount(string $activityId): void
    {
        $this->activityId = $activityId;
        $this->authorize('viewAny', Activity::class);

        $version = $this->version();
        $this->options = (int) ($version->config['options'] ?? 3);
        $this->item_ids = $version->items()->pluck('content_item_id')->map(fn ($i): string => (string) $i)->all();
    }

    public function saveStructure(ManageActivity $action): void
    {
        $action->saveStructure(auth()->user(), $this->version(), ['options' => $this->options], $this->item_ids);
        $this->flash('structure_saved');
    }

    public function saveTranslation(ManageActivity $action): void
    {
        $action->saveTranslation(auth()->user(), $this->version(), $this->tr_locale, $this->tr_title, $this->tr_instructions);
        $this->reset('tr_title', 'tr_instructions');
        $this->resetValidation();
        $this->flash('translation_saved');
    }

    public function publish(PublishActivity $action): void
    {
        $action->publish(auth()->user(), $this->version());
        $this->flash('published');
    }

    public function retire(PublishActivity $action): void
    {
        $action->retire(auth()->user(), $this->version());
        $this->flash('retired');
    }

    public function newVersion(ManageActivity $action): void
    {
        $new = $action->newVersion(auth()->user(), $this->activity());
        $this->versionNo = (string) $new->version_no;
        $this->options = (int) ($new->config['options'] ?? 3);
        $this->item_ids = $new->items()->pluck('content_item_id')->map(fn ($i): string => (string) $i)->all();
        $this->flash('new_version');
    }

    public function render(ActivityPlayData $play): View
    {
        $activity = $this->activity();
        $version = $this->version()->load(['translations', 'items']);
        $languages = Language::query()->where('is_content_language', true)->orderBy('code')->get();

        // Only items that are currently PUBLISHED can be chosen, with a one-line label from any language.
        $items = ContentItem::query()->whereNotNull('current_version_id')->with('currentVersion.translations')->orderBy('content_code')->limit(300)->get()
            ->map(fn (ContentItem $i): array => ['id' => $i->id, 'code' => $i->content_code, 'type' => $i->item_type, 'title' => $i->currentVersion?->translations->pluck('title')->first() ?? $i->content_code]);

        $playableIn = $languages->filter(fn (Language $l): bool => $version->translations->contains('locale', $l->code) && $play->isPlayableIn($version, $l->code))->pluck('code')->all();

        return view('activities.editor', [
            'activity' => $activity->load('versions'), 'version' => $version, 'languages' => $languages, 'items' => $items,
            'playableIn' => $playableIn, 'canManage' => auth()->user()?->can('manage', Activity::class) ?? false, 'userId' => auth()->id(),
        ])->title($activity->activity_code);
    }

    private function activity(): Activity
    {
        return Activity::query()->where('public_id', $this->activityId)->firstOrFail();
    }

    private function version(): ActivityVersion
    {
        $query = ActivityVersion::query()->where('activity_id', $this->activity()->id);

        return ($this->versionNo !== '' ? $query->where('version_no', (int) $this->versionNo) : $query->orderByDesc('version_no'))->firstOrFail();
    }

    private function flash(string $key): void
    {
        session()->now('status', (string) __('activities.editor.flash.'.$key));
    }
}
