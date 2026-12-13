<?php

declare(strict_types=1);

namespace App\Modules\Content\Livewire;

use App\Modules\Content\Actions\AdvanceContentVersion;
use App\Modules\Content\Actions\AttachMedia;
use App\Modules\Content\Actions\SaveContentTranslation;
use App\Modules\Content\Actions\SetItemSkills;
use App\Modules\Content\Models\ContentItem;
use App\Modules\Content\Models\ContentItemVersion;
use App\Modules\Content\Models\ContentTranslation;
use App\Modules\Content\Services\MediaStorage;
use App\Modules\Curriculum\Models\CurriculumFramework;
use App\Modules\Curriculum\Models\Language;
use App\Modules\Curriculum\Models\Skill;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/** Edit one content item: wording, media, skills, and its review and publishing workflow. */
#[Layout('components.layouts.portal')]
final class ContentItemPage extends Component
{
    use WithFileUploads;

    #[Locked]
    public string $itemId = '';

    #[Url(as: 'v', history: false)]
    public string $versionNo = '';

    public string $tr_locale = '';

    public string $tr_title = '';

    public string $tr_body = '';

    public string $tr_hint = '';

    /** @var mixed */
    public $upload = null;

    public string $media_locale = '';

    public string $media_alt = '';

    /** @var list<string> */
    public array $skill_ids = [];

    public function mount(string $itemId): void
    {
        $this->itemId = $itemId;
        $this->authorize('viewAny', ContentItem::class);
        $this->skill_ids = array_map('strval', $this->item()->skills()->pluck('skills.id')->all());
    }

    public function editTranslation(string $locale): void
    {
        $t = ContentTranslation::query()->where('content_item_version_id', $this->version()->id)->where('locale', $locale)->first();
        if ($t !== null) {
            [$this->tr_locale, $this->tr_title, $this->tr_body, $this->tr_hint] = [$t->locale, $t->title, (string) $t->body, (string) $t->pronunciation_hint];
        }
    }

    public function saveTranslation(SaveContentTranslation $action): void
    {
        $action->handle(auth()->user(), $this->version(), $this->tr_locale, $this->tr_title, $this->tr_body, $this->tr_hint);
        $this->reset('tr_title', 'tr_body', 'tr_hint');
        $this->resetValidation();
        $this->flash('saved');
    }

    public function removeTranslation(string $locale, SaveContentTranslation $action): void
    {
        $action->remove(auth()->user(), $this->version(), $locale);
        $this->flash('removed');
    }

    public function uploadMedia(MediaStorage $storage, AttachMedia $attach): void
    {
        $this->authorize('manage', ContentItem::class);

        if (! $this->upload instanceof TemporaryUploadedFile) {
            $this->addError('file', (string) __('content.media.choose'));

            return;
        }

        // Read into memory, delete the temporary file, then let MediaStorage validate and sanitise the bytes.
        $bytes = (string) file_get_contents($this->upload->getRealPath());
        $name = $this->upload->getClientOriginalName();
        $this->upload->delete();
        $this->upload = null;

        $asset = $storage->store(auth()->user(), $bytes, $name);

        try {
            $attach->handle(auth()->user(), $this->version(), $asset, $this->media_locale === '' ? null : $this->media_locale, $this->media_alt === '' ? null : $this->media_alt);
        } catch (\Throwable $e) {
            // The file passed the safety checks but the request is incomplete: do not keep an orphan behind.
            $storage->discardIfUnused($asset);

            throw $e;
        }

        $this->reset('media_alt');
        $this->resetValidation();
        $this->flash('media_added');
    }

    public function detachMedia(int $id, AttachMedia $attach): void
    {
        $attach->detach(auth()->user(), $this->version(), $id);
        $this->flash('media_removed');
    }

    public function saveSkills(SetItemSkills $action): void
    {
        $action->handle(auth()->user(), $this->item(), $this->skill_ids);
        $this->flash('skills_saved');
    }

    public function submit(AdvanceContentVersion $w): void
    {
        $w->submit(auth()->user(), $this->version());
        $this->flash('submitted');
    }

    public function reviewTranslation(int $id, AdvanceContentVersion $w): void
    {
        $w->reviewTranslation(auth()->user(), ContentTranslation::query()->where('content_item_version_id', $this->version()->id)->whereKey($id)->firstOrFail());
        $this->flash('reviewed');
    }

    public function approve(AdvanceContentVersion $w): void
    {
        $w->approve(auth()->user(), $this->version());
        $this->flash('approved');
    }

    public function returnToDraft(AdvanceContentVersion $w): void
    {
        $w->returnToDraft(auth()->user(), $this->version());
        $this->flash('returned');
    }

    public function publish(AdvanceContentVersion $w): void
    {
        $w->publish(auth()->user(), $this->version());
        $this->flash('published');
    }

    public function retire(AdvanceContentVersion $w): void
    {
        $w->retire(auth()->user(), $this->version());
        $this->flash('retired');
    }

    public function newVersion(AdvanceContentVersion $w): void
    {
        $new = $w->newVersion(auth()->user(), $this->item());
        $this->versionNo = (string) $new->version_no;
        $this->flash('new_version');
    }

    public function render(): View
    {
        $item = $this->item();
        $version = $this->version();
        $version->load(['translations', 'assets.asset']);

        $languages = Language::query()->where('is_content_language', true)->orderBy('code')->get();
        $locale = app()->getLocale();

        $skills = Skill::query()->with('translations')
            ->whereIn('framework_id', CurriculumFramework::query()->where('status', '!=', 'retired')->select('id'))
            ->orderBy('framework_id')->orderBy('sequence')->limit(300)->get()
            ->map(fn (Skill $s): array => ['id' => $s->id, 'label' => $s->label($locale)['text']]);

        return view('content.item', [
            'item' => $item->load('versions'),
            'version' => $version,
            'languages' => $languages,
            'skills' => $skills,
            'canManage' => auth()->user()?->can('manage', ContentItem::class) ?? false,
            'userId' => auth()->id(),
        ])->title($item->content_code);
    }

    private function item(): ContentItem
    {
        return ContentItem::query()->where('public_id', $this->itemId)->firstOrFail();
    }

    private function version(): ContentItemVersion
    {
        $query = ContentItemVersion::query()->where('content_item_id', $this->item()->id);

        return ($this->versionNo !== '' ? $query->where('version_no', (int) $this->versionNo) : $query->orderByDesc('version_no'))->firstOrFail();
    }

    private function flash(string $key): void
    {
        session()->now('status', (string) __('content.item.flash.'.$key));
    }
}
