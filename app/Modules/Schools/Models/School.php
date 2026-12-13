<?php

declare(strict_types=1);

namespace App\Modules\Schools\Models;

use App\Support\Database\HasPublicId;
use Database\Factories\SchoolFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/** A school: the tenant boundary. This model is NOT school-scoped. It IS the school. */
final class School extends Model
{
    /** @use HasFactory<SchoolFactory> */
    use HasFactory, HasPublicId, SoftDeletes;

    public const STATUS_ACTIVE = 'active';

    public const STATUS_SUSPENDED = 'suspended';

    /** @var list<string> */
    protected $fillable = ['name', 'school_code', 'type', 'contact_email', 'contact_phone', 'default_locale', 'status', 'settings'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['settings' => 'array'];
    }

    protected static function newFactory(): SchoolFactory
    {
        return SchoolFactory::new();
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }
}
