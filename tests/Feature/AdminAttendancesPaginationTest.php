<?php

use App\Livewire\Admin\Attendances;
use App\Models\Attendance;
use App\Models\AttendanceCode;
use App\Models\User;
use Livewire\Livewire;

it('paginates the attendance table across pages', function () {
    $admin = User::factory()->admin()->create();
    createAttendances('2026-12-20', 20);

    $component = Livewire::actingAs($admin)
        ->test(Attendances::class)
        ->set('from', '2026-12-20')
        ->set('to', '2026-12-20');

    $pageOne = $component->viewData('attendances');

    expect($pageOne->total())->toBe(20)
        ->and($pageOne->count())->toBe(15)
        ->and($pageOne->hasPages())->toBeTrue();

    $component->assertSee('Menampilkan 1–15 dari 20 absensi');

    $component->call('setPage', 2);

    $pageTwo = $component->viewData('attendances');

    expect($pageTwo->count())->toBe(5)
        ->and($pageTwo->currentPage())->toBe(2);

    $component->assertSee('Menampilkan 16–20 dari 20 absensi');
});

it('shows every row and resets to page one when per page is raised', function () {
    $admin = User::factory()->admin()->create();
    createAttendances('2026-12-20', 20);

    $component = Livewire::actingAs($admin)
        ->test(Attendances::class)
        ->set('from', '2026-12-20')
        ->set('to', '2026-12-20')
        ->call('setPage', 2);

    expect($component->viewData('attendances')->currentPage())->toBe(2);

    $component->set('perPage', 25);

    $result = $component->viewData('attendances');

    expect($result->count())->toBe(20)
        ->and($result->currentPage())->toBe(1)
        ->and($result->hasPages())->toBeFalse();

    $component->assertSee('Menampilkan 1–20 dari 20 absensi');
});

it('falls back to 15 rows when per page is not in the allowed list', function () {
    $admin = User::factory()->admin()->create();
    createAttendances('2026-12-20', 20);

    $component = Livewire::actingAs($admin)
        ->test(Attendances::class)
        ->set('from', '2026-12-20')
        ->set('to', '2026-12-20')
        ->set('perPage', 999);

    $result = $component->viewData('attendances');

    expect($result->perPage())->toBe(15)
        ->and($result->count())->toBe(15);
});

it('paginates the unattended codes list without truncating', function () {
    $admin = User::factory()->admin()->create();
    createUnattendedCodes('2026-12-20', 25);

    $component = Livewire::actingAs($admin)
        ->test(Attendances::class)
        ->set('from', '2026-12-20')
        ->set('to', '2026-12-20');

    $pageOne = $component->viewData('unattended');

    expect($pageOne->total())->toBe(25)
        ->and($pageOne->count())->toBe(10);

    $component->assertSee('Kode tanpa absen masuk (25)')
        ->assertSee('Menampilkan 1–10 dari 25');

    $component->call('setPage', 2, 'unattendedPage');

    $pageTwo = $component->viewData('unattended');

    expect($pageTwo->count())->toBe(10)
        ->and($pageTwo->currentPage())->toBe(2);

    $component->assertSee('Menampilkan 11–20 dari 25');
});

it('keeps the attendance page independent from the unattended list page', function () {
    $admin = User::factory()->admin()->create();
    createAttendances('2026-12-20', 20);
    createUnattendedCodes('2026-12-20', 25);

    $component = Livewire::actingAs($admin)
        ->test(Attendances::class)
        ->set('from', '2026-12-20')
        ->set('to', '2026-12-20');

    $component->call('setPage', 2);
    $component->call('setPage', 2, 'unattendedPage');

    expect($component->viewData('attendances')->currentPage())->toBe(2)
        ->and($component->viewData('attendances')->count())->toBe(5)
        ->and($component->viewData('unattended')->currentPage())->toBe(2)
        ->and($component->viewData('unattended')->count())->toBe(10);
});

function createAttendances(string $date, int $count): void
{
    foreach (range(1, $count) as $i) {
        $user = User::factory()->employee()->create();

        Attendance::factory()->create([
            'user_id' => $user->id,
            'office_id' => $user->office_id,
            'shift_id' => $user->shift_id,
            'date' => $date,
            'check_in_at' => $date.' 08:00:00',
        ]);
    }
}

function createUnattendedCodes(string $date, int $count): void
{
    foreach (range(1, $count) as $i) {
        $user = User::factory()->employee()->create();

        AttendanceCode::create([
            'user_id' => $user->id,
            'work_date' => $date,
            'final_code' => '1901',
        ]);
    }
}
