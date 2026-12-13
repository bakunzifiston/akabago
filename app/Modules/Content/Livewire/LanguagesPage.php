<?php

declare(strict_types=1);

namespace App\Modules\Content\Livewire;

use App\Modules\Content\Actions\UpdateLanguage;
use App\Modules\Curriculum\Models\Language;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** The language registry. No language is enabled for content, instruction or audio until someone decides to. */
#[Layout('components.layouts.portal')]
final class LanguagesPage extends Component
{
    public string $new_code = '';

    public string $new_name = '';

    public function mount(): void
    {
        $this->authorize('manage-languages');
    }

    public function toggle(int $id, string $flag, UpdateLanguage $action): void
    {
        abort_unless(in_array($flag, ['content', 'instruction', 'audio'], true), 422);

        $language = Language::query()->findOrFail($id);
        $current = (bool) $language->{'is_'.$flag.'_language'};
        $action->setFlags(auth()->user(), $language, [$flag => ! $current]);

        session()->now('status', __('content.languages.saved'));
    }

    public function add(UpdateLanguage $action): void
    {
        $action->add(auth()->user(), $this->new_code, $this->new_name);
        $this->reset('new_code', 'new_name');
        $this->resetValidation();
        session()->now('status', __('content.languages.added'));
    }

    public function render(): View
    {
        return view('content.languages', ['languages' => Language::query()->orderBy('code')->get()])->title(__('content.languages.title'));
    }
}
