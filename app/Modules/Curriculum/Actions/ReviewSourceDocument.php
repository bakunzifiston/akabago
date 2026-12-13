<?php

declare(strict_types=1);

namespace App\Modules\Curriculum\Actions;

use App\Modules\Curriculum\Models\SourceDocument;
use App\Modules\Identity\Models\User;
use App\Support\Audit\AuditLogger;
use Illuminate\Support\Facades\Gate;

/** A second person confirms the document is genuine, current, and that reuse of its structure is permitted. */
final class ReviewSourceDocument
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function handle(User $reviewer, SourceDocument $document): SourceDocument
    {
        Gate::forUser($reviewer)->authorize('review', $document);

        $document->forceFill(['reviewed_by_user_id' => $reviewer->id, 'reviewed_at' => now()])->save();

        $this->audit->record('source_document.reviewed', $document, actorUserId: $reviewer->id);

        return $document;
    }
}
