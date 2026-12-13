<?php

declare(strict_types=1);

namespace App\Support\Audit;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/**
 * Single entry point for writing the audit trail.
 *
 * What goes in: who, what, which school, which record, when, hashed IP. What never goes in:
 * passwords, tokens, or free text about a child. Sensitive keys are stripped from `changes`.
 */
final class AuditLogger
{
    /** Keys that must never be stored, matched case-insensitively as substrings. */
    private const FORBIDDEN_KEYS = ['password', 'token', 'secret', 'pin', 'recovery', 'remember'];

    public function __construct(private readonly Request $request) {}

    /**
     * @param  array<string, mixed>  $changes
     */
    public function record(
        string $action,
        ?Model $subject = null,
        ?int $actorUserId = null,
        ?int $schoolId = null,
        ?string $actorRole = null,
        array $changes = [],
        ?int $learnerId = null,
    ): AuditLog {
        $actorUserId ??= $this->request->user()?->getAuthIdentifier();

        return AuditLog::query()->create([
            'occurred_at' => now(),
            'actor_user_id' => $actorUserId,
            'actor_role' => $actorRole,
            'school_id' => $schoolId,
            'action' => $action,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'learner_id' => $learnerId,
            'ip_hash' => $this->hashedIp(),
            'user_agent' => mb_substr((string) $this->request->userAgent(), 0, 255) ?: null,
            'changes' => $changes === [] ? null : $this->sanitise($changes),
        ]);
    }

    private function hashedIp(): ?string
    {
        $ip = $this->request->ip();

        // Keyed hash: lets investigators correlate requests without storing raw addresses.
        return $ip === null ? null : hash_hmac('sha256', $ip, (string) config('app.key'));
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function sanitise(array $data): array
    {
        $clean = [];

        foreach ($data as $key => $value) {
            $lower = strtolower((string) $key);

            if (array_filter(self::FORBIDDEN_KEYS, fn (string $needle): bool => str_contains($lower, $needle)) !== []) {
                continue;
            }

            $clean[$key] = is_array($value) ? $this->sanitise($value) : $value;
        }

        return $clean;
    }
}
