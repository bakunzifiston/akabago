<?php

declare(strict_types=1);

namespace App\Modules\Curriculum\Actions;

use App\Modules\Curriculum\Models\SourceDocument;
use App\Modules\Identity\Models\User;
use App\Support\Audit\AuditLogger;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/** Registers a document a curriculum framework is taken from. It is not trusted until a second person reviews it. */
final class CreateSourceDocument
{
    public function __construct(private readonly AuditLogger $audit) {}

    /** @param  array<string, mixed>  $input */
    public function handle(User $actor, array $input): SourceDocument
    {
        Gate::forUser($actor)->authorize('create', SourceDocument::class);

        $data = Validator::make($input, [
            'title' => ['required', 'string', 'max:255'],
            'issuer' => ['required', 'string', 'max:255'],
            'edition' => ['required', 'string', 'max:100', Rule::unique('source_documents', 'edition')->where('title', $input['title'] ?? '')],
            'year' => ['nullable', 'integer', 'between:1990,2100'],
            'url' => ['nullable', 'url:https,http', 'max:500'],
            'licence_notes' => ['nullable', 'string', 'max:2000'],
        ])->validate();

        $document = SourceDocument::query()->create([...$data, 'created_by_user_id' => $actor->id]);

        $this->audit->record('source_document.created', $document, actorUserId: $actor->id, changes: ['title' => $document->title, 'edition' => $document->edition]);

        return $document;
    }
}
