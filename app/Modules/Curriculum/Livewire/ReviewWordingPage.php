<?php

declare(strict_types=1);

namespace App\Modules\Curriculum\Livewire;

use App\Modules\Curriculum\Actions\EditLabel;
use App\Modules\Curriculum\Actions\ReviewLabel;
use App\Modules\Curriculum\Models\CurriculumFramework;
use App\Modules\Curriculum\Models\Language;
use App\Modules\Curriculum\Models\Translation;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Correct and approve the wording of curriculum labels, and add wording in a language that has none.
 * Approving means: "a native speaker has checked this". The person who last wrote a label cannot approve it.
 */
#[Layout('components.layouts.portal')]
final class ReviewWordingPage extends Component
{
    use WithPagination;

    private const TABLES = ['learning_area' => 'learning_areas', 'competency' => 'competencies', 'skill' => 'skills', 'learning_outcome' => 'learning_outcomes'];

    public string $framework = '';

    public string $locale = '';

    public string $mode = 'unreviewed';

    /** @var array<int|string, string> edited text keyed by translation id (or "type:id" for new wording) */
    public array $text = [];

    public function mount(): void
    {
        $this->authorize('reviewWording', CurriculumFramework::class);
        $this->locale = (string) (Language::query()->where('is_ui_language', true)->orWhere('is_content_language', true)->orderBy('code')->value('code') ?? '');
    }

    public function updating(string $property): void
    {
        if (in_array($property, ['framework', 'locale', 'mode'], true)) {
            $this->resetPage();
            $this->text = [];
        }
    }

    public function save(int $id, EditLabel $action): void
    {
        $label = $this->scopedLabels()->whereKey($id)->firstOrFail();
        $action->handle(auth()->user(), $label, $this->text[$id] ?? $label->value);
        unset($this->text[$id]);
        session()->now('status', __('curriculum.wording.saved'));
    }

    public function approve(int $id, ReviewLabel $action): void
    {
        $action->handle(auth()->user(), $this->scopedLabels()->whereKey($id)->firstOrFail());
        session()->now('status', __('curriculum.wording.approved'));
    }

    public function approveAllShown(ReviewLabel $action): void
    {
        $result = $action->handleMany(auth()->user(), $this->scopedLabels()->where('reviewed', false)->orderBy('id')->limit(25)->get());
        session()->now('status', __('curriculum.wording.approved_many', $result));
    }

    public function add(string $type, int $recordId, EditLabel $action): void
    {
        abort_unless($this->recordBelongsToFramework($type, $recordId), 404);
        $action->add(auth()->user(), $type, $recordId, $this->locale, $this->text["{$type}:{$recordId}"] ?? '');
        unset($this->text["{$type}:{$recordId}"]);
        session()->now('status', __('curriculum.wording.added'));
    }

    public function render(): View
    {
        $frameworks = CurriculumFramework::query()->orderBy('name')->get();
        $selected = $frameworks->firstWhere('public_id', $this->framework);
        $languages = Language::query()->where(fn ($q) => $q->where('is_ui_language', true)->orWhere('is_content_language', true))->orderBy('code')->get();

        $rows = null;
        $missing = [];
        if ($selected !== null && $this->locale !== '') {
            if ($this->mode === 'missing') {
                $missing = $this->missingRecords($selected, $this->locale);
            } else {
                $rows = $this->scopedLabels()->where('locale', $this->locale)->where('reviewed', false)->orderBy('id')->paginate(25);
            }
        }

        // The record codes and an English reference, so a reviewer knows what each label is for.
        $codes = [];
        $english = [];
        foreach (($rows?->items() ?? []) as $label) {
            $this->text[$label->id] ??= $label->value;   // pre-fill the editable field with the current wording
            $table = self::TABLES[$label->translatable_type];
            $codes[$label->id] = DB::table($table)->where('id', $label->translatable_id)->value('code');
            $english[$label->id] = $label->locale === 'en' ? null : Translation::query()->where('translatable_type', $label->translatable_type)->where('translatable_id', $label->translatable_id)->where('locale', 'en')->value('value');
        }

        return view('curriculum.wording', [
            'frameworks' => $frameworks, 'selected' => $selected, 'languages' => $languages, 'rows' => $rows,
            'missing' => $missing, 'codes' => $codes, 'english' => $english, 'userId' => auth()->id(),
        ])->title(__('curriculum.wording.title'));
    }

    /**
     * Labels of the chosen framework only, so another framework's label id is simply "not found".
     *
     * @return Builder<Translation>
     */
    private function scopedLabels(): Builder
    {
        $framework = CurriculumFramework::query()->where('public_id', $this->framework)->first();
        $query = Translation::query()->whereIn('translatable_type', Translation::TYPES);

        if ($framework === null) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where(function ($q) use ($framework): void {
            foreach (self::TABLES as $type => $table) {
                $q->orWhere(fn ($inner) => $inner->where('translatable_type', $type)
                    ->whereIn('translatable_id', DB::table($table)->where('framework_id', $framework->id)->select('id')));
            }
        });
    }

    private function recordBelongsToFramework(string $type, int $recordId): bool
    {
        $framework = CurriculumFramework::query()->where('public_id', $this->framework)->first();

        return $framework !== null && isset(self::TABLES[$type])
            && DB::table(self::TABLES[$type])->where('id', $recordId)->where('framework_id', $framework->id)->exists();
    }

    /** @return list<array{type: string, id: int, code: string, english: string|null}> */
    private function missingRecords(CurriculumFramework $framework, string $locale): array
    {
        $out = [];
        foreach (self::TABLES as $type => $table) {
            $records = DB::table($table)->where('framework_id', $framework->id)
                ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('translations')->whereColumn('translations.translatable_id', "{$table}.id")
                    ->where('translations.translatable_type', $type)->where('translations.locale', $locale))
                ->orderBy('id')->limit(25)->get(['id', 'code']);

            foreach ($records as $record) {
                $out[] = [
                    'type' => $type, 'id' => (int) $record->id, 'code' => (string) $record->code,
                    'english' => Translation::query()->where('translatable_type', $type)->where('translatable_id', $record->id)->where('locale', 'en')->value('value'),
                ];
            }
        }

        return array_slice($out, 0, 50);
    }
}
