<?php

declare(strict_types=1);

namespace App\Modules\Portal\Http\Middleware;

use App\Modules\Identity\Models\User;
use App\Modules\Portal\Services\TwoFactorRequirement;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Staff without an authenticator app can only reach the page that sets one up, sign-out and the language switch.
 * Everything else redirects there. Runs on every web request, so a new page cannot forget it.
 */
final class RequireTwoFactorForStaff
{
    private const ALLOWED = ['security', 'security.*', 'logout', 'language.switch', 'two-factor.*', 'password.confirm*', 'password.confirmation', 'default-livewire.*', 'livewire.*', 'media.show'];

    public function __construct(private readonly TwoFactorRequirement $requirement) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user instanceof User && $this->requirement->mustEnrol($user) && ! $request->routeIs(...self::ALLOWED) && $request->path() !== 'up') {
            if ($request->expectsJson()) {
                abort(403, 'Two-factor authentication is required.');
            }

            return redirect()->route('security')->with('status', __('portal.security.required'));
        }

        return $next($request);
    }
}
