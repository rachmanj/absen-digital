<?php

use App\Livewire\Admin\AttendanceSheet;
use App\Models\AttendanceCode;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\HolidayCalendarSeeder;
use Database\Seeders\MatrixRuleSeeder;
use Database\Seeders\SiteSeeder;
use Livewire\Livewire;

it('shows employees and their attendance codes across the month', function () {
    $user = User::factory()->employee()->create([
        'name' => 'Siti Aminah',
        'employee_code' => '10022',
    ]);
    AttendanceCode::query()->create([
        'user_id' => $user->id,
        'work_date' => '2026-12-16',
        'day_type' => 'workday',
        'auto_code' => 'HO2',
        'final_code' => 'HO2',
    ]);

    $admin = User::factory()->admin()->create();

    Livewire::actingAs($admin)
        ->test(AttendanceSheet::class)
        ->set('from', '2026-12-01')
        ->set('to', '2026-12-31')
        ->assertSee('Siti Aminah')
        ->assertSee('10022')
        ->assertSee('HO2')
        ->assertSee('Rekap Absensi')
        ->assertSee('Refresh')
        ->call('exportExcel')
        ->assertFileDownloaded('rekap-absensi-2026-12-01-2026-12-31.xlsx')
        ->call('openCell', $user->id, '2026-12-16')
        ->assertSet('showCell', true)
        ->set('overrideCode', 'XX')
        ->set('overrideReason', 'Koreksi HR')
        ->call('saveOverride')
        ->assertHasNoErrors();

    expect(AttendanceCode::query()->where('user_id', $user->id)->whereDate('work_date', '2026-12-16')->first())
        ->final_code->toBe('XX')
        ->is_overridden->toBeTrue();
});

it('recomputes a blank workday from the monthly sheet', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-16 08:00:00', 'Asia/Jakarta'));

    $user = User::factory()->employee()->create(['employee_code' => '10023']);
    $admin = User::factory()->admin()->create();

    $this->seed([
        SiteSeeder::class,
        MatrixRuleSeeder::class,
        HolidayCalendarSeeder::class,
    ]);

    $user->office->update(['site_code' => 'HO']);

    Livewire::actingAs($admin)
        ->test(AttendanceSheet::class)
        ->set('from', '2026-12-16')
        ->set('to', '2026-12-16')
        ->call('recompute')
        ->assertSee('diperbarui');

    $code = AttendanceCode::query()->where('user_id', $user->id)->whereDate('work_date', '2026-12-16')->first();

    expect($code?->final_code)->toBeNull()
        ->and($code?->traces->contains(fn ($trace) => $trace->rule_key === 'presence.absent'))->toBeTrue();

    Carbon::setTestNow();
});
