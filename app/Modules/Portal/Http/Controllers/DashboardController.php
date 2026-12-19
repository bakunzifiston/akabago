<?php

declare(strict_types=1);

namespace App\Modules\Portal\Http\Controllers;

use App\Modules\Portal\Services\DashboardPanels;
use App\Modules\Portal\Services\TwoFactorRequirement;
use App\Modules\Schools\Models\School;
use App\Modules\Schools\Services\MembershipResolver;
use App\Support\Tenancy\CurrentSchool;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

final class DashboardController
{
    public function __invoke(Request $request, MembershipResolver $memberships, CurrentSchool $current, DashboardPanels $panels, TwoFactorRequirement $twoFactor): View
    {
        $user = $request->user();
        abort_if($user === null, 401);

        $active = $current->id() === null ? null : School::query()->find($current->id());

        // Platform staff can enter any school (every switch is audited). Everyone else: their own schools.
        $switchable = $user->isPlatformStaff()
            ? School::query()->orderBy('name')->limit(200)->get()
            : $memberships->schoolsFor($user);

        return view('portal.dashboard', [
            'user' => $user,
            'activeSchool' => $active,
            'switchable' => $switchable,
            'panels' => $panels->for($user),
            'twoFactorOff' => config('akabago.two_factor.nudge') && ! $twoFactor->enrolled($user),
        ]);
    }
}
