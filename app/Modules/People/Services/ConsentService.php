<?php

declare(strict_types=1);

namespace App\Modules\People\Services;

use App\Modules\People\Models\ConsentPurpose;
use App\Modules\People\Models\PolicyDocument;
use Illuminate\Validation\ValidationException;

/**
 * Finds the privacy notice a guardian must be shown before a child profile can exist.
 *
 * LEGAL GATE: in production only an APPROVED notice may be used. Draft notices are placeholders awaiting
 * legal review, so until counsel signs one off, real children cannot be registered. Local and testing
 * environments may use drafts. See docs/phase2/legal-review.md.
 */
final class ConsentService
{
    /** The notice to present, in the guardian's language when one exists (never silently mixing languages). */
    public function currentNotice(string $locale): ?PolicyDocument
    {
        $allowed = app()->isProduction()
            ? [PolicyDocument::STATUS_APPROVED]
            : [PolicyDocument::STATUS_APPROVED, PolicyDocument::STATUS_DRAFT];

        $candidates = PolicyDocument::query()
            ->where('type', PolicyDocument::TYPE_PRIVACY_NOTICE)
            ->whereIn('status', $allowed)
            ->whereNull('retired_at')
            ->where(fn ($q) => $q->whereNull('effective_from')->orWhere('effective_from', '<=', now()))
            ->orderByRaw("case status when 'approved' then 0 else 1 end")
            ->orderByDesc('id')
            ->get();

        return $candidates->firstWhere('locale', $locale) ?? $candidates->firstWhere('locale', 'en');
    }

    /** @throws ValidationException when no usable notice exists (for example, production with only a draft). */
    public function requireNotice(string $locale): PolicyDocument
    {
        return $this->currentNotice($locale) ?? throw ValidationException::withMessages([
            'consent' => __('people.consent.unavailable'),
        ]);
    }

    /** @return array<string, ConsentPurpose> keyed by code */
    public function requiredPurposes(): array
    {
        return ConsentPurpose::query()->where('required', true)->get()->keyBy('code')->all();
    }
}
