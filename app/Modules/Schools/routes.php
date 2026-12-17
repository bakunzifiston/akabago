<?php

declare(strict_types=1);

use App\Modules\Schools\Http\Controllers\SwitchSchoolController;
use App\Modules\Schools\Livewire\AcademicYearsPage;
use App\Modules\Schools\Livewire\ClassesPage;
use App\Modules\Schools\Livewire\MyClassesPage;
use App\Modules\Schools\Livewire\SchoolsIndex;
use App\Modules\Schools\Livewire\StaffPage;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'active-school'])->prefix('app')->group(function (): void {
    Route::post('/school/switch', SwitchSchoolController::class)->name('schools.switch');

    // Platform staff
    Route::get('/schools', SchoolsIndex::class)->name('schools.index');

    // Inside the active school
    Route::get('/school/years', AcademicYearsPage::class)->name('schools.years');
    Route::get('/school/classes', ClassesPage::class)->name('schools.classes');
    Route::get('/school/staff', StaffPage::class)->name('schools.staff');
    Route::get('/classes', MyClassesPage::class)->name('schools.my-classes');
});
