<?php

declare(strict_types=1);

namespace App\Modules\People\Models;

use App\Modules\Identity\Models\User;
use App\Modules\People\Enums\Relationship;
use Database\Factories\GuardianshipFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** An adult's authority over a child, with fine-grained permission flags. */
final class Guardianship extends Model
{
    /** @use HasFactory<GuardianshipFactory> */
    use HasFactory;

    public const STATUS_ACTIVE = 'active';

    public const STATUS_REVOKED = 'revoked';

    /** @var list<string> */
    protected $fillable = [
        'learner_id', 'user_id', 'relationship', 'is_primary', 'can_view_progress', 'can_manage_profile',
        'can_consent', 'can_manage_caregivers', 'status', 'revoked_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'relationship' => Relationship::class,
            'is_primary' => 'boolean', 'can_view_progress' => 'boolean', 'can_manage_profile' => 'boolean',
            'can_consent' => 'boolean', 'can_manage_caregivers' => 'boolean', 'revoked_at' => 'datetime',
        ];
    }

    protected static function newFactory(): GuardianshipFactory
    {
        return GuardianshipFactory::new();
    }

    /** @return BelongsTo<Learner, $this> */
    public function learner(): BelongsTo
    {
        return $this->belongsTo(Learner::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
