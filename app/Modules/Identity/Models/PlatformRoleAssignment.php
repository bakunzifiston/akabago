<?php

declare(strict_types=1);

namespace App\Modules\Identity\Models;

use App\Modules\Identity\Enums\PlatformRole;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class PlatformRoleAssignment extends Model
{
    protected $table = 'user_platform_roles';

    /** @var list<string> */
    protected $fillable = ['user_id', 'role', 'granted_by_user_id'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['role' => PlatformRole::class];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
