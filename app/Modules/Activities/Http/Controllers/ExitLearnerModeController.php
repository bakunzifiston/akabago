<?php

declare(strict_types=1);

namespace App\Modules\Activities\Http\Controllers;

use App\Modules\Activities\Actions\LearnerModeActions;
use App\Modules\Activities\Services\LearnerMode;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** The grown-ups' door out of learner mode. Needs the PIN. */
final class ExitLearnerModeController
{
    public function show(LearnerMode $mode): View
    {
        abort_unless($mode->active(), 403);

        return view('activities.exit');
    }

    public function verify(Request $request, LearnerModeActions $actions, LearnerMode $mode): RedirectResponse
    {
        abort_unless($mode->active(), 403);

        $data = $request->validate(['pin' => ['required', 'string', 'max:12']]);

        $actions->exit($request->user(), $data['pin']);

        return redirect()->route('guardian.learn')->with('status', __('activities.pin.left'));
    }
}
