<?php

declare(strict_types=1);

namespace App\Support\Audit;

use Illuminate\Database\Eloquent\Model;
use LogicException;

/**
 * One row of the append-only audit trail. Rows can be created, never changed or deleted
 * through the application. (In production the database user should also lack UPDATE/DELETE
 * privileges on this table. See docs/phase2/security.md.)
 */
final class AuditLog extends Model
{
    public const UPDATED_AT = null;

    public const CREATED_AT = null;

    public $timestamps = false;

    protected $table = 'audit_logs';

    /** @var list<string> */
    protected $fillable = [
        'occurred_at', 'actor_user_id', 'actor_role', 'school_id', 'action',
        'subject_type', 'subject_id', 'learner_id', 'ip_hash', 'user_agent', 'changes',
    ];

    /** @return array{occurred_at: 'datetime', changes: 'array'} */
    protected function casts(): array
    {
        return ['occurred_at' => 'datetime', 'changes' => 'array'];
    }

    protected static function booted(): void
    {
        self::updating(fn () => throw new LogicException('Audit log rows are append-only.'));
        self::deleting(fn () => throw new LogicException('Audit log rows are append-only.'));
    }
}
