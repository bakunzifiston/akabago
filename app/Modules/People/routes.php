<?php

declare(strict_types=1);

use App\Modules\People\Livewire\AcceptCaregiverInvitationPage;
use App\Modules\People\Livewire\AcceptInvitationPage;
use App\Modules\People\Livewire\ChildPage;
use App\Modules\People\Livewire\ClassRosterPage;
use App\Modules\People\Livewire\MyChildrenPage;
use Illuminate\Support\Facades\Route;

// Public: the secret link from the invitation email. Throttled because the token is the credential.
Route::middleware(['web', 'throttle:30,1'])->get('/invitation/{token}', AcceptInvitationPage::class)->name('invitation.show');

Route::middleware(['web', 'throttle:30,1'])->get('/caregiver-invitation/{token}', AcceptCaregiverInvitationPage::class)->name('caregiver.show');

Route::middleware(['web', 'auth', 'active-school'])->prefix('app')->group(function (): void {
    Route::get('/children', MyChildrenPage::class)->name('people.children');
    Route::get('/children/{learnerId}', ChildPage::class)->name('people.child');
    Route::get('/school/classes/{classId}', ClassRosterPage::class)->name('people.class');
});
