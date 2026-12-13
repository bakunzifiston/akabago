<?php

declare(strict_types=1);

namespace App\Modules\People\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A versioned privacy notice. `draft` notices are placeholders awaiting legal review and can never be
 * used to register real children in production (see ConsentService).
 */
final class PolicyDocument extends Model
{
    public const TYPE_PRIVACY_NOTICE = 'privacy_notice';

    public const STATUS_DRAFT = 'draft';

    public const STATUS_APPROVED = 'approved';

    /** @var list<string> */
    protected $fillable = ['type', 'version', 'locale', 'body', 'status', 'effective_from', 'retired_at'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['effective_from' => 'datetime', 'retired_at' => 'datetime'];
    }
}
