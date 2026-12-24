<?php

use App\Enums\AttendanceStatus;
use App\Livewire\Admin\Offices;
use App\Models\Attendance;
use App\Models\Office;
use App\Models\Shift;
use App\Models\User;
use App\Services\AttendanceService;
use App\Services\QrTokenService;
use Carbon\Carbon;
use Livewire\Livewire;

afterEach(function () {
    Carbon::setTestNow();
});

it('marks a WITA office check-in late using the office timezone', function () {
    $office = Office::factory()->create(['timezone' => 'Asia/Makassar']);
    $shift = Shift::factory()->create([
        'start_time' => '08:00:00',
        'end_time' => '17:00:00',
        'late_tolerance_minutes' => 0,
        'work_days' => [1, 2, 3, 4, 5],
    ]);
    $user = User::factory()->employee()->create([
        'office_id' => $office->id,
        'shift_id' => $shift->id,
    ]);

    Carbon::setTestNow(Carbon::parse('2026-12-18 08:20:00', 'Asia/Makassar'));

    $attendance = app(AttendanceService::class)->checkInWithQr(
        $user,
        app(QrTokenService::class)->payload($office),
        request(),
    );

    expect($attendance->status)->toBe(AttendanceStatus::Late)
        ->and($attendance->late_minutes)->toBe(20)
        ->and($attendance->check_in_at->format('Y-m-d H:i:s'))->toBe('2026-12-18 07:20:00');
});

it('marks the same instant in a WIB office on time', function () {
    $office = Office::factory()->create(['timezone' => 'Asia/Jakarta']);
    $shift = Shift::factory()->create([
        'start_time' => '08:00:00',
        'end_time' => '17:00:00',
        'late_tolerance_minutes' => 0,
        'work_days' => [1, 2, 3, 4, 5],
    ]);
    $user = User::factory()->employee()->create([
        'office_id' => $office->id,
        'shift_id' => $shift->id,
    ]);

    Carbon::setTestNow(Carbon::parse('2026-12-18 07:20:00', 'Asia/Jakarta'));

    $attendance = app(AttendanceService::class)->checkInWithQr(
        $user,
        app(QrTokenService::class)->payload($office),
        request(),
    );

    expect($attendance->status)->toBe(AttendanceStatus::OnTime)
        ->and($attendance->late_minutes)->toBe(0);
});

it('converts the local check-in accessor to the office timezone', function () {
    $office = Office::factory()->create(['timezone' => 'Asia/Makassar']);
    $shift = Shift::factory()->create([
        'start_time' => '08:00:00',
        'end_time' => '17:00:00',
        'late_tolerance_minutes' => 0,
        'work_days' => [1, 2, 3, 4, 5],
    ]);
    $user = User::factory()->employee()->create([
        'office_id' => $office->id,
        'shift_id' => $shift->id,
    ]);

    $attendance = Attendance::factory()->create([
        'user_id' => $user->id,
        'office_id' => $office->id,
        'shift_id' => $shift->id,
        'date' => '2026-12-18',
        'check_in_at' => '2026-12-18 07:20:00',
    ]);

    expect($attendance->checkInLocal()->format('H:i'))->toBe('08:20');
});

it('saves the timezone through the offices component', function () {
    $admin = User::factory()->admin()->create();

    Livewire::actingAs($admin)
        ->test(Offices::class)
        ->set('name', 'Head Office')
        ->set('latitude', '-1.2653450')
        ->set('longitude', '116.8312660')
        ->set('radius_meters', '100')
        ->set('timezone', 'Asia/Makassar')
        ->call('save')
        ->assertHasNoErrors();

    $this->assertDatabaseHas('offices', [
        'name' => 'Head Office',
        'timezone' => 'Asia/Makassar',
    ]);
});

it('rejects an invalid timezone through the offices component', function () {
    $admin = User::factory()->admin()->create();

    Livewire::actingAs($admin)
        ->test(Offices::class)
        ->set('name', 'Head Office')
        ->set('latitude', '-1.2653450')
        ->set('longitude', '116.8312660')
        ->set('radius_meters', '100')
        ->set('timezone', 'Mars/Olympus')
        ->call('save')
        ->assertHasErrors(['timezone']);
});
