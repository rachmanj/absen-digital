<?php

use App\Livewire\Admin\AttendanceSheet;
use App\Models\AttendanceCode;
use App\Models\HeroEmployeeCache;
use App\Models\Office;
use App\Models\User;
use App\Services\AttendanceService;
use Carbon\Carbon;
use Database\Seeders\HolidayCalendarSeeder;
use Database\Seeders\MatrixRuleSeeder;
use Database\Seeders\SiteSeeder;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;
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

it('flags a cross-office attendance without an approved LOT', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-16 08:05:00', 'Asia/Jakarta'));
    Storage::fake('local');

    [$ho, $bo] = reviewOffices();
    $user = reviewEmployee($ho);
    $service = app(AttendanceService::class);

    $service->checkInWithSelfie($user, -1.2295000, 116.8714000, 12, reviewSelfie(), request(), officeId: $bo->id);

    $code = AttendanceCode::query()->where('user_id', $user->id)->whereDate('work_date', '2026-12-16')->first();

    expect($code?->needs_review)->toBeTrue()
        ->and($code->review_reason)->toContain('tanpa LOT approved')
        ->and($code->final_code)->toBe('HOS2')
        ->and($code->traces()->where('rule_key', 'visit.no_lot')->exists())->toBeTrue();
});

it('does not flag a cross-office attendance covered by an approved official travel', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-16 08:05:00', 'Asia/Jakarta'));
    Storage::fake('local');

    [$ho, $bo] = reviewOffices();
    $user = reviewEmployee($ho, [
        'official_travels' => [[
            'status' => 'approved',
            'official_travel_date' => '2026-12-16',
            'duration' => '1 Day',
            'destination' => 'Balikpapan BO',
        ]],
        'leave_requests' => [],
        'overtime_requests' => [],
    ]);
    $service = app(AttendanceService::class);

    $service->checkInWithSelfie($user, -1.2295000, 116.8714000, 12, reviewSelfie(), request(), officeId: $bo->id);

    $code = AttendanceCode::query()->where('user_id', $user->id)->whereDate('work_date', '2026-12-16')->first();

    expect($code?->final_code)->toBe('HOS2')
        ->and($code->needs_review)->toBeFalse()
        ->and($code->review_reason)->toBeNull();
});

it('does not flag attendance at the home office', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-16 08:05:00', 'Asia/Jakarta'));
    Storage::fake('local');

    [$ho] = reviewOffices();
    $user = reviewEmployee($ho);
    $service = app(AttendanceService::class);

    $service->checkInWithSelfie($user, -1.2195000, 116.8614000, 12, reviewSelfie(), request(), officeId: $ho->id);

    $code = AttendanceCode::query()->where('user_id', $user->id)->whereDate('work_date', '2026-12-16')->first();

    expect($code?->needs_review)->toBeFalse()
        ->and($code->review_reason)->toBeNull();
});

it('stops showing the marker once an admin overrides the code', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-16 08:05:00', 'Asia/Jakarta'));
    Storage::fake('local');

    [$ho, $bo] = reviewOffices();
    $user = reviewEmployee($ho);
    $service = app(AttendanceService::class);

    $service->checkInWithSelfie($user, -1.2295000, 116.8714000, 12, reviewSelfie(), request(), officeId: $bo->id);

    $admin = User::factory()->admin()->create();

    Livewire::actingAs($admin)
        ->test(AttendanceSheet::class)
        ->set('from', '2026-12-16')
        ->set('to', '2026-12-16')
        ->call('openCell', $user->id, '2026-12-16')
        ->set('overrideCode', 'HOS2')
        ->set('overrideReason', 'Sudah diperiksa HR')
        ->call('saveOverride')
        ->assertHasNoErrors();

    $code = AttendanceCode::query()->where('user_id', $user->id)->whereDate('work_date', '2026-12-16')->first();

    expect($code->is_overridden)->toBeTrue()
        ->and($code->needs_review && ! $code->is_overridden)->toBeFalse();
});

it('renders the legend and review marker on the sheet for flagged cells', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-16 08:05:00', 'Asia/Jakarta'));
    Storage::fake('local');

    [$ho, $bo] = reviewOffices();
    $user = reviewEmployee($ho);
    $service = app(AttendanceService::class);

    $service->checkInWithSelfie($user, -1.2295000, 116.8714000, 12, reviewSelfie(), request(), officeId: $bo->id);

    $admin = User::factory()->admin()->create();

    Livewire::actingAs($admin)
        ->test(AttendanceSheet::class)
        ->set('from', '2026-12-16')
        ->set('to', '2026-12-16')
        ->assertSee('absen di kantor lain tanpa LOT approved, mohon diperiksa')
        ->assertSee('Absen di kantor lain (BO) tanpa LOT approved');
});

it('does not render the review marker when nothing is flagged', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-16 08:05:00', 'Asia/Jakarta'));
    Storage::fake('local');

    [$ho] = reviewOffices();
    $user = reviewEmployee($ho);
    $service = app(AttendanceService::class);

    $service->checkInWithSelfie($user, -1.2195000, 116.8614000, 12, reviewSelfie(), request(), officeId: $ho->id);

    $admin = User::factory()->admin()->create();

    Livewire::actingAs($admin)
        ->test(AttendanceSheet::class)
        ->set('from', '2026-12-16')
        ->set('to', '2026-12-16')
        ->assertDontSee('Absen di kantor lain (BO) tanpa LOT approved');
});

function reviewOffices(): array
{
    $ho = Office::factory()->create([
        'name' => 'Kantor Pusat HO',
        'site_code' => 'HO',
        'latitude' => -1.2195000,
        'longitude' => 116.8614000,
        'radius_meters' => 150,
    ]);

    $bo = Office::factory()->create([
        'name' => 'Kantor Cabang BO',
        'site_code' => 'BO',
        'latitude' => -1.2295000,
        'longitude' => 116.8714000,
        'radius_meters' => 150,
    ]);

    return [$ho, $bo];
}

function reviewEmployee(Office $office, ?array $activity = null): User
{
    $user = User::factory()->employee()->create(['office_id' => $office->id]);

    HeroEmployeeCache::query()->create([
        'nik' => $user->employee_code,
        'fullname' => $user->name,
        'project_code' => '000H',
        'is_active' => true,
        'synced_at' => now(),
        'raw' => ['activity' => $activity ?? ['leaves' => [], 'lots' => [], 'overtimes' => []]],
    ]);

    return $user->fresh(['office', 'shift']);
}

function reviewSelfie(): string
{
    $jpeg = (string) (new ImageManager(new Driver))->create(16, 16)->toJpeg();

    return 'data:image/jpeg;base64,'.base64_encode($jpeg);
}
