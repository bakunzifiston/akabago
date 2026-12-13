<?php

declare(strict_types=1);

namespace App\Modules\Schools\Services;

use App\Modules\Schools\Models\School;
use App\Support\Tenancy\CurrentSchool;
use Illuminate\Http\Request;

/**
 * Works out which school the signed-in user is acting for and sets {@see CurrentSchool}.
 *
 * The choice is remembered in the session as a school's PUBLIC id, and is re-validated on EVERY
 * request: a tampered or stale value, an ended membership, or a suspended school simply results in
 * no school (fail closed). Platform staff are never placed in a school automatically; they must
 * switch into one explicitly, and that switch is audited.
 */
final class ActiveSchoolResolver
{
    public const SESSION_KEY = 'active_school_public_id';

    public function __construct(
        private readonly CurrentSchool $current,
        private readonly MembershipResolver $memberships,
    ) {}

    public function apply(Request $request): void
    {
        // No session means a console command, queued job or unit test. There the school is whatever
        // the code set explicitly with CurrentSchool::runAs(), so leave it alone.
        if (! $request->hasSession()) {
            return;
        }

        // A web request always starts from "no school" and earns one below (fail closed).
        $this->current->forget();

        $user = $request->user();
        if ($user === null) {
            return;
        }

        $school = null;
        $remembered = $request->session()->get(self::SESSION_KEY);

        if (is_string($remembered) && $remembered !== '') {
            $school = School::query()->where('public_id', $remembered)->first();

            if ($school === null || ! $this->memberships->canEnter($user, $school)) {
                $request->session()->forget(self::SESSION_KEY);
                $school = null;
            }
        }

        if ($school === null && ! $user->isPlatformStaff()) {
            $schools = $this->memberships->schoolsFor($user);

            // Exactly one school: no choice to make, select it.
            if ($schools->count() === 1) {
                $school = $schools->first();
                $request->session()->put(self::SESSION_KEY, $school?->public_id);
            }
        }

        if ($school !== null) {
            $this->current->set($school->id);
        }
    }
}
