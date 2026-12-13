<?php

declare(strict_types=1);

namespace App\Modules\People\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Proof of what a guardian agreed to, under which notice version. Append-only in spirit: the ONLY
 * permitted change is recording a withdrawal.
 */
final class ConsentRecord extends Model
{
    public const STATUS_GRANTED = 'granted';

    public const STATUS_WITHDRAWN = 'withdrawn';

    /** @var list<string> */
    protected $fillable = ['learner_id', 'user_id', 'consent_purpose_id', 'policy_document_id', 'basis', 'status', 'granted_at', 'withdrawn_at', 'ip_hash'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['granted_at' => 'datetime', 'withdrawn_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        self::updating(function (self $record): void {
            $allowed = ['status', 'withdrawn_at', 'updated_at', 'learner_id'];

            if (array_diff(array_keys($record->getDirty()), $allowed) !== []) {
                throw new LogicException('Consent records can only be changed to record a withdrawal.');
            }
        });
    }

    /** @return BelongsTo<ConsentPurpose, $this> */
    public function purpose(): BelongsTo
    {
        return $this->belongsTo(ConsentPurpose::class, 'consent_purpose_id');
    }

    /** @return BelongsTo<PolicyDocument, $this> */
    public function policyDocument(): BelongsTo
    {
        return $this->belongsTo(PolicyDocument::class);
    }
}
