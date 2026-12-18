<?php

use App\Exceptions\AttendanceException;
use App\Jobs\SyncHeroEmployees;
use App\Livewire\Admin\Attendances;
use App\Livewire\Employee\History;
use App\Models\Attendance;
use App\Models\AttendanceCode;
use App\Models\HeroEmployeeCache;
use App\Models\User;
use App\Services\AttendanceCodeEngine;
use App\Services\AttendanceService;
use App\Services\QrTokenService;
use Carbon\Carbon;
use Database\Seeders\HolidayCalendarSeeder;
use Database\Seeders\MatrixRuleSeeder;
use Database\Seeders\SiteSeeder;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed([
        SiteSeeder::class,
        MatrixRuleSeeder::class,
        HolidayCalendarSeeder::class,
    ]);
});

afterEach(function () {
    Carbon::setTestNow();
});

it('assigns HO2 when a head office employee checks in at their own site', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-16 08:05:00', 'Asia/Jakarta'));

    $user = employeeAt('HO', '10022');
    $service = app(AttendanceService::class);
    $tokens = app(QrTokenService::class);
    $payload = $tokens->payload($user->office);

    $service->checkInWithQr($user, $payload, request());

    expect(fn () => $service->checkInWithQr($user, $payload, request()))
        ->toThrow(AttendanceException::class, 'QR tidak valid');

    $code = AttendanceCode::query()->where('user_id', $user->id)->whereDate('work_date', '2026-12-16')->first();

    expect($code?->final_code)->toBe('HO2')
        ->and($code->home_site_code)->toBe('HO')
        ->and($code->visit_site_code)->toBeNull()
        ->and($code->traces->pluck('rule_key'))->toContain('matrix.visit');

    Livewire::actingAs($user)
        ->test(History::class)
        ->assertSee('HO2');
});

it('uses the visit matrix when HERO records an official travel', function () {
    $user = employeeAt('HO', '10022');
    rememberActivity($user, '000H', [
        'leaves' => [],
        'lots' => [
            ['start_date' => '2026-12-16', 'end_date' => '2026-12-16', 'site_code' => 'BO'],
        ],
        'overtimes' => [],
    ]);
    present($user, '2026-12-16');

    $code = app(AttendanceCodeEngine::class)->generateForUserDate($user, Carbon::parse('2026-12-16'));

    expect($code->final_code)->toBe('HOS2')
        ->and($code->visit_site_code)->toBe('BO')
        ->and($code->traces->pluck('rule_key')->all())->not->toContain('overtime.HOS2');
});

it('assigns leave from HERO even when the employee did not check in', function () {
    $user = employeeAt('HO', '10022');
    rememberActivity($user, '000H', [
        'leaves' => [[
            'start_date' => '2026-12-16',
            'end_date' => '2026-12-16',
            'code' => '1901',
            'type_name' => 'Cuti Tahunan',
        ]],
        'lots' => [],
        'overtimes' => [],
    ]);

    $code = app(AttendanceCodeEngine::class)->generateForUserDate($user, Carbon::parse('2026-12-16'));

    expect($code->final_code)->toBe('1901')
        ->and(Attendance::query()->where('user_id', $user->id)->count())->toBe(0);
});

it('leaves saturday blank unless verified overtime upgrades the code', function () {
    $user = employeeAt('HO', '10022');
    $engine = app(AttendanceCodeEngine::class);

    $blank = $engine->generateForUserDate($user, Carbon::parse('2026-12-19'));

    expect($blank->final_code)->toBeNull()
        ->and($blank->day_type)->toBe('saturday');

    rememberActivity($user, 'HO', [
        'leaves' => [],
        'lots' => [],
        'overtimes' => [
            ['date' => '2026-12-19', 'hours' => 8],
        ],
    ]);

    $overtime = $engine->generateForUserDate($user->fresh(), Carbon::parse('2026-12-19'));

    expect($overtime->final_code)->toBe('HOS2');
});

it('leaves a workday blank when there is no check-in and no leave', function () {
    $user = employeeAt('HO', '10022');

    $code = app(AttendanceCodeEngine::class)->generateForUserDate($user, Carbon::parse('2026-12-16'));

    expect($code->final_code)->toBeNull()
        ->and($code->auto_code)->toBeNull()
        ->and($code->traces->pluck('rule_key'))->toContain('presence.absent');
});

it('keeps an admin override when checkout recalculates the day', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-16 08:05:00', 'Asia/Jakarta'));

    $user = employeeAt('HO', '10022');
    $service = app(AttendanceService::class);
    $tokens = app(QrTokenService::class);

    $service->checkInWithQr($user, $tokens->payload($user->office->fresh()), request());

    $admin = User::factory()->admin()->create();

    Livewire::actingAs($admin)
        ->test(Attendances::class)
        ->set('from', '2026-12-16')
        ->set('to', '2026-12-16')
        ->call('openOverride', $user->id, '2026-12-16')
        ->assertSee('1901')
        ->set('overrideCode', 'XX')
        ->set('overrideReason', 'Koreksi HR')
        ->call('saveOverride')
        ->assertHasErrors(['overrideCode'])
        ->set('overrideCode', '1901')
        ->call('saveOverride')
        ->assertHasNoErrors();

    Carbon::setTestNow(Carbon::parse('2026-12-16 17:05:00', 'Asia/Jakarta'));
    $service->checkOutWithQr($user->fresh(), $tokens->payload($user->office->fresh()), request());

    $code = AttendanceCode::query()->where('user_id', $user->id)->whereDate('work_date', '2026-12-16')->first();

    expect($code->final_code)->toBe('1901')
        ->and($code->is_overridden)->toBeTrue()
        ->and($code->override_reason)->toBe('Koreksi HR');
});

it('collapses multiple sessions on the same date into one attendance code', function () {
    $user = employeeAt('HO', '10022');
    present($user, '2026-12-16', session: 1, checkIn: '2026-12-16 08:00:00', checkOut: '2026-12-16 12:00:00');
    present($user, '2026-12-16', session: 2, checkIn: '2026-12-16 13:00:00', checkOut: '2026-12-16 18:00:00');

    app(AttendanceCodeEngine::class)->generateForUserDate($user, Carbon::parse('2026-12-16'));

    expect(AttendanceCode::query()->where('user_id', $user->id)->count())->toBe(1)
        ->and(AttendanceCode::query()->first()->final_code)->toBe('HO2');
});

it('stores nested HERO activity and resolves the head office alias', function () {
    $user = employeeAt('HO', '10022');

    Http::fake([
        'http://localhost:8080/api/employees/by-nik/10022' => Http::response([
            'status' => 'success',
            'data' => [
                'id' => 'hero-1',
                'nik' => '10022',
                'employee' => ['fullname' => 'Budi Santoso'],
                'position' => [
                    'position_name' => 'Staff',
                    'department' => ['department_name' => 'HR'],
                ],
                'project' => ['project_code' => '000H'],
                'is_active' => true,
            ],
        ]),
        'http://localhost:8080/api/workforce/employees/by-nik/10022/activity*' => Http::response([
            'status' => 'success',
            'data' => [
                'leave_requests' => [[
                    'status' => 'approved',
                    'start_date' => '2026-12-16',
                    'end_date' => '2026-12-16',
                    'leave_type' => ['name' => 'Cuti Tahunan', 'category' => 'annual'],
                ]],
                'official_travels' => [],
                'overtime_requests' => [],
            ],
        ]),
    ]);

    SyncHeroEmployees::dispatchSync(year: 2026, month: 12, userId: $user->id);

    $cache = HeroEmployeeCache::query()->where('nik', '10022')->first();

    expect($cache?->project_code)->toBe('000H')
        ->and($cache->fullname)->toBe('Budi Santoso')
        ->and($cache->raw['activity']['leaves'][0]['code'])->toBe('1901');

    $code = app(AttendanceCodeEngine::class)->generateForUserDate($user->fresh(), Carbon::parse('2026-12-16'));

    expect($code->final_code)->toBe('1901')
        ->and($code->home_site_code)->toBe('HO');
});

it('appends hero project code to the user display name', function () {
    $user = User::factory()->employee()->create(['name' => 'Budi', 'employee_code' => '10022']);
    rememberActivity($user, '000H', ['leaves' => []]);

    expect($user->fresh()->load('heroEmployeeCache')->displayName())->toBe('Budi (000H)');
});

it('shows only the user name when hero project code is missing', function () {
    $user = User::factory()->employee()->create(['name' => 'Budi', 'employee_code' => '10022']);

    expect($user->displayName())->toBe('Budi');
});

function employeeAt(string $siteCode, string $nik): User
{
    $user = User::factory()->employee()->create(['employee_code' => $nik]);
    $user->office->update([
        'site_code' => $siteCode,
        'timezone' => 'Asia/Jakarta',
    ]);

    return $user->fresh(['office', 'shift']);
}

function rememberActivity(User $user, string $projectCode, array $activity): void
{
    HeroEmployeeCache::query()->updateOrCreate(
        ['nik' => $user->employee_code],
        [
            'fullname' => $user->name,
            'project_code' => $projectCode,
            'is_active' => true,
            'synced_at' => now(),
            'raw' => ['activity' => $activity],
        ],
    );
}

function present(User $user, string $date, int $session = 1, string $checkIn = '2026-12-16 08:00:00', ?string $checkOut = null): void
{
    Attendance::factory()->create([
        'user_id' => $user->id,
        'office_id' => $user->office_id,
        'shift_id' => $user->shift_id,
        'date' => $date,
        'session' => $session,
        'check_in_at' => $checkIn,
        'check_out_at' => $checkOut,
    ]);
}
