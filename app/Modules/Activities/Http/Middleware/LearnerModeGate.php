<?php

declare(strict_types=1);

namespace App\Modules\Activities\Http\Middleware;

use App\Modules\Activities\Services\LearnerMode;
use App\Modules\People\Models\Guardianship;
use App\Modules\People\Models\Learner;
use App\Support\Locale\LanguageRegistry;
use App\Support\Locale\LanguageRole;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * While an adult's session is in learner mode, a child can reach ONLY the learner area. Every other page sends
 * them back to it, so the adult's portal, other children and account settings are not reachable by tapping.
 *
 * The state is re-validated on every request: if the child was archived (consent withdrawn) or the guardianship
 * ended, learner mode ends immediately.
 */
final class LearnerModeGate
{
    public function __construct(private readonly LearnerMode $mode) {}

    public function handle(Request $request, Closure $next): Response
    {
        $state = $this->mode->current();
        $user = $request->user();

        if ($state === null) {
            return $next($request);
        }

        $stillValid = $user !== null && Learner::query()->whereKey($state['learner_id'])->where('status', Learner::STATUS_ACTIVE)
            ->whereIn('learners.id', Guardianship::query()->where('user_id', $user->id)->where('status', Guardianship::STATUS_ACTIVE)->select('learner_id'))->exists();

        if (! $stillValid) {
            $this->mode->clear();

            return $next($request);
        }

        $name = (string) $request->route()?->getName();

        // What a CHILD reads should be in the language the adult chose for them, when we have that interface
        // language. The grown-ups' PIN page stays in the adult's own language.
        if (str_starts_with($name, 'learn.') && ! str_starts_with($name, 'learn.exit') && app(LanguageRegistry::class)->supports(LanguageRole::Interface, $state['locale'])) {
            app()->setLocale($state['locale']);
        }

        $allowed = str_starts_with($name, 'learn.') || str_contains($name, 'livewire') || $name === 'media.show' || $request->is('up');

        return $allowed ? $next($request) : redirect()->route('learn.home');
    }
}
