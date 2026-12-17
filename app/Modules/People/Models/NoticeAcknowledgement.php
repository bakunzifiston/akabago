<?php

declare(strict_types=1);

namespace App\Modules\People\Models;

use Illuminate\Database\Eloquent\Model;
use LogicException;

/** One adult confirming they read a privacy notice. Append-only: rows are never changed or deleted by the application. */
final class NoticeAcknowledgement extends Model
{
    /** @var list<string> */
    protected $fillable = ['user_id', 'learner_id', 'policy_document_id', 'context', 'acknowledged_at', 'ip_hash'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['acknowledged_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        self::updating(fn () => throw new LogicException('Notice acknowledgements are append-only.'));
        self::deleting(fn () => throw new LogicException('Notice acknowledgements are append-only.'));
    }
}
