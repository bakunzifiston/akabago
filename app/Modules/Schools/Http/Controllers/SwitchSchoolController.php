<?php

declare(strict_types=1);

namespace App\Modules\Schools\Http\Controllers;

use App\Modules\Schools\Models\School;
use App\Modules\Schools\Services\ActiveSchoolResolver;
use App\Support\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** Explicitly chooses the school the user acts for. Platform staff must do this. Every switch is audited. */
final class SwitchSchoolController
{
    public function __invoke(Request $request, AuditLogger $audit): RedirectResponse
    {
        $validated = $request->validate(['school' => ['required', 'string', 'size:26']]);

        $school = School::query()->where('public_id', $validated['school'])->first();

        // Same response for "does not exist" and "not yours": no way to probe which schools exist.
        abort_unless($school !== null && Gate::allows('access', $school), 404);

        $request->session()->put(ActiveSchoolResolver::SESSION_KEY, $school->public_id);
        $audit->record('school.switched', $school, schoolId: $school->id, actorRole: $request->user()?->isPlatformStaff() ? 'platform_staff' : 'school_staff');

        return redirect()->route('portal.dashboard');
    }
}
