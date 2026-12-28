<?php

use App\Http\Controllers\AttendancePhotoController;
use App\Http\Controllers\FacePhotoController;
use App\Http\Middleware\EnsureUserHasRole;
use App\Livewire\Admin\Attendances;
use App\Livewire\Admin\AttendanceSheet;
use App\Livewire\Admin\Devices;
use App\Livewire\Admin\Employees;
use App\Livewire\Admin\Kiosk;
use App\Livewire\Admin\Offices;
use App\Livewire\Admin\Reports;
use App\Livewire\Admin\Settings;
use App\Livewire\Admin\Shifts;
use App\Livewire\Employee\CheckIn;
use App\Livewire\Employee\FacePhoto;
use App\Livewire\Employee\History;
use Illuminate\Support\Facades\Route;
use Livewire\Volt\Volt;

Route::get('/', function () {
    return redirect()->route('login');
})->name('home');

Route::get('dashboard', function () {
    $user = auth()->user();

    if ($user->isKiosk()) {
        if ($user->office_id === null) {
            abort(403, 'Akun Petugas QR belum dihubungkan ke kantor.');
        }

        return redirect()->route('admin.kiosk', ['office' => $user->office_id]);
    }

    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware(['auth', EnsureUserHasRole::class.':admin'])->prefix('admin')->group(function () {
    Route::get('offices', Offices::class)->name('admin.offices');
    Route::get('shifts', Shifts::class)->name('admin.shifts');
    Route::get('employees', Employees::class)->name('admin.employees');
    Route::get('attendances', Attendances::class)->name('admin.attendances');
    Route::get('devices', Devices::class)->name('admin.devices');
    Route::get('lembar', AttendanceSheet::class)->name('admin.attendance-sheet');
    Route::get('reports', Reports::class)->name('admin.reports');
    Route::get('pengaturan', Settings::class)->name('admin.settings');
    Route::get('attendances/{attendance}/photos/{type}', AttendancePhotoController::class)
        ->name('admin.attendances.photo');
});

Route::middleware(['auth', EnsureUserHasRole::class.':admin,kiosk'])->prefix('admin')->group(function () {
    Route::get('kiosk/{office}', Kiosk::class)->name('admin.kiosk');
});

Route::middleware(['auth', 'throttle:attendance', EnsureUserHasRole::class.':employee'])->group(function () {
    Route::get('absen', CheckIn::class)->name('attendance.check-in');
    Route::get('riwayat', History::class)->name('attendance.history');
    Route::get('wajah', FacePhoto::class)->name('attendance.face');
});

Route::middleware(['auth', EnsureUserHasRole::class.':admin,employee'])->group(function () {
    Route::get('wajah/{user}/foto', FacePhotoController::class)->name('attendance.face-photo');
    Route::redirect('settings', 'settings/profile');

    Volt::route('settings/profile', 'settings.profile')->name('settings.profile');
    Volt::route('settings/password', 'settings.password')->name('settings.password');
    Volt::route('settings/appearance', 'settings.appearance')->name('settings.appearance');
});

require __DIR__.'/auth.php';
