<?php

declare(strict_types=1);

namespace App\Modules\Schools\Http\Middleware;

use App\Modules\Schools\Services\ActiveSchoolResolver;
use App\Support\Tenancy\CurrentSchool;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

final class SetCurrentSchool
{
    public function __construct(
        private readonly ActiveSchoolResolver $resolver,
        private readonly CurrentSchool $current,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        // A suspended account must lose access immediately, even with a session that is already open.
        if ($user !== null && ! $user->isActive()) {
            Auth::guard()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect('/login');
        }

        $this->resolver->apply($request);

        return $next($request);
    }

    /** Never let the context leak into a following request (long-lived workers). */
    public function terminate(Request $request, Response $response): void
    {
        $this->current->forget();
    }
}
