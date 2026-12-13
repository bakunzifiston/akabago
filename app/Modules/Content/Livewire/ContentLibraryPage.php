<?php

declare(strict_types=1);

namespace App\Modules\Content\Livewire;

use App\Modules\Content\Actions\CreateContentItem;
use App\Modules\Content\Models\ContentItem;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.portal')]
final class ContentLibraryPage extends Component
{
    use WithPagination;

    public string $item_type = '';

    public string $filter_type = '';

    public string $filter_status = '';

    public function mount(): void
    {
        $this->authorize('viewAny', ContentItem::class);
    }

    public function updating(string $property): void
    {
        if (str_starts_with($property, 'filter_')) {
            $this->resetPage();
        }
    }

    public function create(CreateContentItem $action): mixed
    {
        $item = $action->handle(auth()->user(), $this->item_type);

        return redirect()->route('content.item', $item->public_id);
    }

    public function render(): View
    {
        $items = ContentItem::query()->with(['versions.translations'])
            ->when($this->filter_type !== '', fn ($q) => $q->where('item_type', $this->filter_type))
            ->when($this->filter_status !== '', fn ($q) => $q->whereHas('versions', fn ($v) => $v->where('status', $this->filter_status)))
            ->orderByDesc('id')->paginate(20);

        return view('content.library', [
            'items' => $items,
            'types' => config('akabago.content.item_types'),
            'canManage' => auth()->user()?->can('manage', ContentItem::class) ?? false,
        ])->title(__('content.library.title'));
    }
}
