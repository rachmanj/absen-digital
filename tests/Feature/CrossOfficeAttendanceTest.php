<?php

use App\Exceptions\AttendanceException;
use App\Models\Attendance;
use App\Models\AttendanceCode;
use App\Models\HeroEmployeeCache;
use App\Models\Office;
use App\Models\User;
use App\Services\AttendanceService;
use App\Services\QrTokenService;
use Carbon\Carbon;
use Database\Seeders\HolidayCalendarSeeder;
use Database\Seeders\MatrixRuleSeeder;
use Database\Seeders\SiteSeeder;
use Illuminate\Support\Facades\Storage;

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

it('menerima selfie karyawan HO di radius kantor BO dan memberi kode HOS2', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-16 08:05:00', 'Asia/Jakarta'));
    Storage::fake('local');

    [$ho, $bo] = xoffOffices();
    $user = xoffEmployee($ho);
    $service = app(AttendanceService::class);

    $attendance = $service->checkInWithSelfie($user, -1.2295000, 116.8714000, 12, selfieDataUrl(), request(), officeId: $bo->id);

    expect($attendance->office_id)->toBe($bo->id);

    $code = AttendanceCode::query()->where('user_id', $user->id)->whereDate('work_date', '2026-12-16')->first();

    expect($code?->final_code)->toBe('HOS2')
        ->and($code->visit_site_code)->toBe('BO')
        ->and($code->home_site_code)->toBe('HO');

    $trace = $code->traces()->where('rule_key', 'site.visit_attendance')->first();

    expect($trace)->not->toBeNull()
        ->and($trace->inputs['attendance_office_id'])->toBe($bo->id)
        ->and($trace->inputs['office_site'])->toBe('BO')
        ->and($trace->inputs['home_site'])->toBe('HO')
        ->and($trace->inputs['code'])->toBe('HOS2');
});

it('menerima QR kiosk kantor BO dipakai karyawan HO', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-16 08:05:00', 'Asia/Jakarta'));

    [$ho, $bo] = xoffOffices();
    $user = xoffEmployee($ho);
    $service = app(AttendanceService::class);
    $tokens = app(QrTokenService::class);

    $attendance = $service->checkInWithQr($user, $tokens->payload($bo), request());

    expect($attendance->office_id)->toBe($bo->id);

    $code = AttendanceCode::query()->where('user_id', $user->id)->whereDate('work_date', '2026-12-16')->first();

    expect($code?->final_code)->toBe('HOS2')
        ->and($code->traces()->where('rule_key', 'site.visit_attendance')->exists())->toBeTrue();
});

it('menolak QR kantor non-aktif dengan pesan yang sama', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-16 08:05:00', 'Asia/Jakarta'));

    [$ho, $bo] = xoffOffices();
    $user = xoffEmployee($ho);
    $bo->update(['is_active' => false]);

    $service = app(AttendanceService::class);
    $tokens = app(QrTokenService::class);

    expect(fn () => $service->checkInWithQr($user, $tokens->payload($bo->fresh()), request()))
        ->toThrow(AttendanceException::class, 'QR tidak valid, kedaluwarsa, sudah dipakai, atau bukan milik kantor Anda.');

    expect(Attendance::query()->where('user_id', $user->id)->count())->toBe(0);
});

it('menolak selfie di luar radius semua kantor aktif', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-16 08:05:00', 'Asia/Jakarta'));
    Storage::fake('local');

    [$ho, $bo] = xoffOffices();
    $user = xoffEmployee($ho);
    $service = app(AttendanceService::class);

    expect(fn () => $service->checkInWithSelfie($user, -1.2500000, 116.9000000, 12, selfieDataUrl(), request()))
        ->toThrow(AttendanceException::class, 'Anda berada di luar radius kantor');

    expect(Attendance::query()->where('user_id', $user->id)->count())->toBe(0);
});

it('tidak mengubah absen di kantor sendiri dan kantor tanpa site_code', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-16 08:05:00', 'Asia/Jakarta'));
    Storage::fake('local');

    [$ho, $bo] = xoffOffices();
    $user = xoffEmployee($ho);
    $service = app(AttendanceService::class);
    $tokens = app(QrTokenService::class);

    $attendance = $service->checkInWithQr($user, $tokens->payload($ho), request());

    expect($attendance->office_id)->toBe($ho->id);

    $code = AttendanceCode::query()->where('user_id', $user->id)->whereDate('work_date', '2026-12-16')->first();

    expect($code?->final_code)->toBe('HO2')
        ->and($code->visit_site_code)->toBeNull()
        ->and($code->traces()->where('rule_key', 'site.visit_attendance')->exists())->toBeFalse();

    $third = Office::factory()->create([
        'name' => 'Kantor Tanpa Kode',
        'site_code' => null,
        'latitude' => -1.2195000,
        'longitude' => 116.8614000,
        'radius_meters' => 150,
    ]);

    $user2 = xoffEmployee($ho);
    $attendance2 = $service->checkInWithSelfie($user2, -1.2195000, 116.8614000, 12, selfieDataUrl(), request(), officeId: $third->id);

    expect($attendance2->office_id)->toBe($third->id);

    $code2 = AttendanceCode::query()->where('user_id', $user2->id)->whereDate('work_date', '2026-12-16')->first();

    expect($code2?->final_code)->toBe('HO2')
        ->and($code2->visit_site_code)->toBeNull()
        ->and($code2->traces()->where('rule_key', 'site.visit_attendance')->exists())->toBeFalse();
});

it('absen pulang lintas kantor memakai kantor check-in', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-16 08:05:00', 'Asia/Jakarta'));
    Storage::fake('local');

    [$ho, $bo] = xoffOffices();
    $service = app(AttendanceService::class);
    $tokens = app(QrTokenService::class);

    $userA = xoffEmployee($ho);
    $service->checkInWithQr($userA, $tokens->payload($bo), request());

    Carbon::setTestNow(Carbon::parse('2026-12-16 17:05:00', 'Asia/Jakarta'));

    $checkedOut = $service->checkOutWithSelfie($userA, -1.2295000, 116.8714000, 12, selfieDataUrl(), request());

    expect($checkedOut->office_id)->toBe($bo->id);

    Carbon::setTestNow(Carbon::parse('2026-12-16 08:05:00', 'Asia/Jakarta'));
    $userB = xoffEmployee($ho);
    $service->checkInWithQr($userB, $tokens->payload($bo->fresh()), request());

    Carbon::setTestNow(Carbon::parse('2026-12-16 17:05:00', 'Asia/Jakarta'));

    expect(fn () => $service->checkOutWithSelfie($userB, -1.2195000, 116.8614000, 12, selfieDataUrl(), request()))
        ->toThrow(AttendanceException::class, 'Anda berada di luar radius kantor');

    Carbon::setTestNow(Carbon::parse('2026-12-16 08:05:00', 'Asia/Jakarta'));
    $userC = xoffEmployee($ho);
    $service->checkInWithQr($userC, $tokens->payload($bo->fresh()), request());

    Carbon::setTestNow(Carbon::parse('2026-12-16 17:05:00', 'Asia/Jakarta'));

    $checkedOutC = $service->checkOutWithQr($userC, $tokens->payload($bo->fresh()), request());

    expect($checkedOutC->office_id)->toBe($bo->id);
});

it('memilih kantor terdekat otomatis tanpa pilihan kantor saat selfie di radius kantor BO', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-16 08:05:00', 'Asia/Jakarta'));
    Storage::fake('local');

    [$ho, $bo] = xoffOffices();
    $user = xoffEmployee($ho);
    $service = app(AttendanceService::class);

    $attendance = $service->checkInWithSelfie($user, -1.2295000, 116.8714000, 12, selfieDataUrl(), request());

    expect($attendance->office_id)->toBe($bo->id);

    $code = AttendanceCode::query()->where('user_id', $user->id)->whereDate('work_date', '2026-12-16')->first();

    expect($code?->final_code)->toBe('HOS2');
});

it('memilih kantor paling dekat bila dua kantor seradius', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-16 08:05:00', 'Asia/Jakarta'));
    Storage::fake('local');

    [$ho, $bo] = xoffOffices();
    $boNear = Office::factory()->create([
        'name' => 'Kantor Cabang BO Dekat',
        'site_code' => 'BO',
        'latitude' => -1.2290000,
        'longitude' => 116.8710000,
        'radius_meters' => 150,
    ]);
    $user = xoffEmployee($ho);
    $service = app(AttendanceService::class);

    $attendance = $service->checkInWithSelfie($user, -1.2291000, 116.8711000, 12, selfieDataUrl(), request());

    expect($attendance->office_id)->toBe($boNear->id);
});

function xoffOffices(): array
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

function xoffEmployee(Office $office): User
{
    $user = User::factory()->employee()->create(['office_id' => $office->id]);

    HeroEmployeeCache::query()->create([
        'nik' => $user->employee_code,
        'fullname' => $user->name,
        'project_code' => '000H',
        'is_active' => true,
        'synced_at' => now(),
        'raw' => ['activity' => ['leaves' => [], 'lots' => [], 'overtimes' => []]],
    ]);

    return $user->fresh(['office', 'shift']);
}
