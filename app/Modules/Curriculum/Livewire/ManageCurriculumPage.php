<?php

declare(strict_types=1);

namespace App\Modules\Curriculum\Livewire;

use App\Modules\Curriculum\Actions\ActivateFramework;
use App\Modules\Curriculum\Actions\CreateFramework;
use App\Modules\Curriculum\Actions\CreateSourceDocument;
use App\Modules\Curriculum\Actions\ImportFrameworkCsv;
use App\Modules\Curriculum\Actions\RetireFramework;
use App\Modules\Curriculum\Actions\ReviewSourceDocument;
use App\Modules\Curriculum\Models\CurriculumFramework;
use App\Modules\Curriculum\Models\EducationLevel;
use App\Modules\Curriculum\Models\SourceDocument;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/** Preparing curriculum: register sources, create draft frameworks, import a CSV, activate. */
#[Layout('components.layouts.portal')]
final class ManageCurriculumPage extends Component
{
    use WithFileUploads;

    public string $doc_title = '';

    public string $doc_issuer = '';

    public string $doc_edition = '';

    public string $doc_year = '';

    public string $doc_url = '';

    public string $doc_licence = '';

    public string $fw_name = '';

    public string $fw_issuer = '';

    public string $fw_version = '';

    public string $fw_jurisdiction = 'national';

    public string $fw_precedence = 'primary';

    public string $fw_level = '';

    public string $fw_source = '';

    /** @var array<string, mixed> uploaded CSV per framework public id */
    public array $csv = [];

    public function mount(): void
    {
        $this->authorize('create', CurriculumFramework::class);
    }

    public function createSource(CreateSourceDocument $action): void
    {
        $action->handle(auth()->user(), [
            'title' => $this->doc_title, 'issuer' => $this->doc_issuer, 'edition' => $this->doc_edition,
            'year' => $this->doc_year === '' ? null : $this->doc_year, 'url' => $this->doc_url === '' ? null : $this->doc_url,
            'licence_notes' => $this->doc_licence === '' ? null : $this->doc_licence,
        ]);
        $this->reset('doc_title', 'doc_issuer', 'doc_edition', 'doc_year', 'doc_url', 'doc_licence');
        $this->resetValidation();
        session()->now('status', __('curriculum.manage.source_created'));
    }

    public function review(string $publicId, ReviewSourceDocument $action): void
    {
        $action->handle(auth()->user(), SourceDocument::query()->where('public_id', $publicId)->firstOrFail());
        session()->now('status', __('curriculum.manage.source_reviewed'));
    }

    public function createFramework(CreateFramework $action): void
    {
        $action->handle(auth()->user(), [
            'name' => $this->fw_name, 'issuer' => $this->fw_issuer, 'version' => $this->fw_version,
            'jurisdiction' => $this->fw_jurisdiction, 'precedence' => $this->fw_precedence,
            'education_level_id' => $this->fw_level === '' ? null : $this->fw_level,
            'source_document_id' => $this->fw_source === '' ? null : $this->fw_source,
        ]);
        $this->reset('fw_name', 'fw_issuer', 'fw_version', 'fw_level', 'fw_source');
        $this->resetValidation();
        session()->now('status', __('curriculum.manage.framework_created'));
    }

    public function import(string $publicId, ImportFrameworkCsv $action): void
    {
        $framework = CurriculumFramework::query()->where('public_id', $publicId)->firstOrFail();
        $upload = $this->csv[$publicId] ?? null;

        if (! $upload instanceof TemporaryUploadedFile) {
            throw ValidationException::withMessages(['file' => __('curriculum.import.choose_file')]);
        }

        $this->validate(["csv.{$publicId}" => ['file', 'max:2048', 'mimes:csv,txt']]);

        // Read into memory and discard: the file is never kept on disk.
        $contents = (string) file_get_contents($upload->getRealPath());
        $upload->delete();
        unset($this->csv[$publicId]);

        $counts = $action->handle(auth()->user(), $framework, $contents);
        session()->now('status', __('curriculum.import.done', $counts));
    }

    public function activate(string $publicId, ActivateFramework $action): void
    {
        $action->handle(auth()->user(), CurriculumFramework::query()->where('public_id', $publicId)->firstOrFail());
        session()->now('status', __('curriculum.manage.activated'));
    }

    public function retire(string $publicId, RetireFramework $action): void
    {
        $action->handle(auth()->user(), CurriculumFramework::query()->where('public_id', $publicId)->firstOrFail());
        session()->now('status', __('curriculum.manage.retired'));
    }

    public function render(): View
    {
        $user = auth()->user();

        return view('curriculum.manage', [
            'sources' => SourceDocument::query()->with('reviewer')->orderByDesc('id')->get(),
            'frameworks' => CurriculumFramework::query()->with('sourceDocument')->withCount(['skills', 'learningOutcomes'])->orderByDesc('id')->get(),
            'levels' => EducationLevel::query()->orderBy('sequence')->get(),
            'canPublish' => $user?->can('activate', new CurriculumFramework) ?? false,
            'userId' => $user?->id,
        ])->title(__('curriculum.manage.title'));
    }
}
