<?php

declare(strict_types=1);

namespace App\Modules\Content\Actions\Concerns;

use App\Modules\Content\Models\ContentItem;
use App\Modules\Content\Models\ContentItemVersion;
use App\Modules\Identity\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

trait GuardsContent
{
    private function authorizeManage(User $actor): void
    {
        Gate::forUser($actor)->authorize('manage', ContentItem::class);
    }

    /** @param  list<string>  $allowed */
    private function requireStatus(ContentItemVersion $version, array $allowed, string $messageKey = 'content.errors.wrong_state'): void
    {
        if (! in_array($version->status, $allowed, true)) {
            throw ValidationException::withMessages(['version' => (string) __($messageKey, ['status' => $version->status])]);
        }
    }

    private function fail(string $field, string $key): never
    {
        throw ValidationException::withMessages([$field => (string) __($key)]);
    }
}
