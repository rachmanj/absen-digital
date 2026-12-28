<?php

use App\Enums\AttendanceMethod;
use App\Exceptions\AttendanceException;
use App\Exceptions\FingerprintException;
use App\Models\Attendance;
use App\Models\AttendanceCode;
use App\Models\EmployeeFingerprint;
use App\Models\FingerprintDevice;
use App\Models\FingerprintPunch;
use App\Models\Office;
use App\Models\Setting;
use App\Models\Site;
use App\Models\User;
use App\Services\FingerprintAttendanceService;
use App\Services\ReportService;
use Carbon\Carbon;
use Database\Seeders\HolidayCalendarSeeder;
use Database\Seeders\MatrixRuleSeeder;
use Database\Seeders\SiteSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

afterEach(function () {
    Carbon::setTestNow();
});

it('labels the fingerprint method as sidik jari', function () {
    expect(AttendanceMethod::Fingerprint->label())->toBe('Sidik jari')
        ->and(AttendanceMethod::Fingerprint->value)->toBe('fingerprint');
});

it('hashes device tokens and rejects a wrong or inactive device', function () {
    expect(FingerprintDevice::hashToken('secret-token'))->toBe(hash('sha256', 'secret-token'));

    [$device, $token] = fingerprintDevice();
    [$inactive, $inactiveToken] = fingerprintDevice(active: false);
    $service = app(FingerprintAttendanceService::class);

    expect($service->resolveDevice($device->serial_no, $token)->id)->toBe($device->id)
        ->and(fn () => $service->resolveDevice($device->serial_no, 'wrong-token'))->toThrow(FingerprintException::class)
        ->and(fn () => $service->resolveDevice('', $token))->toThrow(FingerprintException::class)
        ->and(fn () => $service->resolveDevice('unknown-serial', $token))->toThrow(FingerprintException::class)
        ->and(fn () => $service->resolveDevice($inactive->serial_no, $inactiveToken))->toThrow(FingerprintException::class, 'tidak aktif');
});

it('encrypts the fingerprint template at rest', function () {
    $user = User::factory()->employee()->create();
    $model = EmployeeFingerprint::query()->create([
        'user_id' => $user->id,
        'finger_index' => 1,
        'template_iso2' => 'ISO-19794-2-PLAINTEXT',
        'enrolled_at' => now(),
    ]);

    $raw = DB::table('employee_fingerprints')->where('id', $model->id)->value('template_iso2');

    expect($raw)->not->toBe('ISO-19794-2-PLAINTEXT')
        ->and($raw)->not->toContain('PLAINTEXT')
        ->and($model->fresh()->template_iso2)->toBe('ISO-19794-2-PLAINTEXT');
});

it('records a fingerprint check-in with the device and the daily code', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-16 08:05:00', 'Asia/Jakarta'));
    $this->seed([SiteSeeder::class, MatrixRuleSeeder::class, HolidayCalendarSeeder::class]);

    $office = Office::factory()->create(['site_code' => 'HO']);
    $user = User::factory()->employee()->create(['office_id' => $office->id, 'employee_code' => '10022']);
    enrollFingerprint($user);
    [$device] = fingerprintDevice($office);
    enableFingerprint();

    $attendance = app(FingerprintAttendanceService::class)->record($user, $device, 'in', 95, 2);

    expect($attendance->check_in_method)->toBe(AttendanceMethod::Fingerprint)
        ->and($attendance->check_in_device_id)->toBe($device->id)
        ->and($attendance->check_in_finger)->toBe(2);

    $code = AttendanceCode::query()->where('user_id', $user->id)->whereDate('work_date', '2026-12-16')->first();

    expect($code?->final_code)->toBe('HO2');
});

it('records a fingerprint check-out with the device', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-16 08:05:00', 'Asia/Jakarta'));

    $office = Office::factory()->create();
    $user = User::factory()->employee()->create(['office_id' => $office->id]);
    enrollFingerprint($user);
    [$device] = fingerprintDevice($office);
    enableFingerprint();

    $service = app(FingerprintAttendanceService::class);
    $service->record($user, $device, 'in', 95, 2);

    Carbon::setTestNow(Carbon::parse('2026-12-16 17:05:00', 'Asia/Jakarta'));

    $attendance = $service->record($user, $device, 'out', 95, 2);

    expect($attendance->check_out_method)->toBe(AttendanceMethod::Fingerprint)
        ->and($attendance->check_out_device_id)->toBe($device->id)
        ->and($attendance->check_out_finger)->toBe(2);
});

it('resolves the auto direction to check-in then check-out', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-16 08:05:00', 'Asia/Jakarta'));

    $office = Office::factory()->create();
    $user = User::factory()->employee()->create(['office_id' => $office->id]);
    enrollFingerprint($user);
    [$device] = fingerprintDevice($office);
    enableFingerprint();

    $service = app(FingerprintAttendanceService::class);

    $checkIn = $service->record($user, $device);
    expect($checkIn->check_in_method)->toBe(AttendanceMethod::Fingerprint)
        ->and($checkIn->check_out_at)->toBeNull();

    Carbon::setTestNow(Carbon::parse('2026-12-16 17:05:00', 'Asia/Jakarta'));

    $checkOut = $service->record($user, $device);
    expect($checkOut->check_out_method)->toBe(AttendanceMethod::Fingerprint);
});

it('deduplicates an identical punch and returns the same attendance', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-16 08:05:00', 'Asia/Jakarta'));

    $office = Office::factory()->create();
    $user = User::factory()->employee()->create(['office_id' => $office->id]);
    enrollFingerprint($user);
    [$device] = fingerprintDevice($office);
    enableFingerprint();

    $service = app(FingerprintAttendanceService::class);
    $punchedAt = Carbon::parse('2026-12-16 08:05:00', 'Asia/Jakarta');

    $first = $service->record($user, $device, 'in', 95, 2, $punchedAt);
    $second = $service->record($user, $device, 'in', 95, 2, $punchedAt);

    expect($second->id)->toBe($first->id)
        ->and(Attendance::query()->where('user_id', $user->id)->count())->toBe(1)
        ->and(FingerprintPunch::query()->count())->toBe(1);
});

it('rejects a punch when fingerprint attendance is disabled', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-16 08:05:00', 'Asia/Jakarta'));

    $office = Office::factory()->create();
    $user = User::factory()->employee()->create(['office_id' => $office->id]);
    enrollFingerprint($user);
    [$device] = fingerprintDevice($office);

    expect(fn () => app(FingerprintAttendanceService::class)->record($user, $device, 'in', 95, 2))
        ->toThrow(AttendanceException::class, 'belum diaktifkan');
});

it('rejects a user without an active fingerprint', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-16 08:05:00', 'Asia/Jakarta'));

    $office = Office::factory()->create();
    $user = User::factory()->employee()->create(['office_id' => $office->id]);
    [$device] = fingerprintDevice($office);
    enableFingerprint();

    expect(fn () => app(FingerprintAttendanceService::class)->record($user, $device, 'in', 95, 2))
        ->toThrow(AttendanceException::class, 'belum mendaftarkan sidik jari');

    enrollFingerprint($user)->update(['revoked_at' => now()]);

    expect(fn () => app(FingerprintAttendanceService::class)->record($user, $device, 'in', 95, 2))
        ->toThrow(AttendanceException::class, 'belum mendaftarkan sidik jari');
});

it('accepts a punch through the api and stores score and finger', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-16 08:05:00', 'Asia/Jakarta'));

    $office = Office::factory()->create();
    $user = User::factory()->employee()->create(['office_id' => $office->id, 'employee_code' => '10022']);
    enrollFingerprint($user);
    [$device, $token] = fingerprintDevice($office);
    enableFingerprint();

    $response = $this->postJson('/api/fingerprint/punch', [
        'pin' => ' 10022 ',
        'direction' => 'in',
        'score' => 88,
        'finger' => 3,
    ], [
        'X-Device-Serial' => $device->serial_no,
        'X-Device-Token' => $token,
    ]);

    $response->assertOk()
        ->assertJson([
            'status' => 'ok',
            'action' => 'check_in',
            'user_id' => $user->id,
        ]);

    $punch = FingerprintPunch::query()->first();

    expect($response->json('attendance_id'))->not->toBeNull()
        ->and($punch->score)->toBe(88)
        ->and($punch->finger)->toBe(3)
        ->and($punch->raw_payload)->not->toContain($token);
});

it('rejects a punch with a bad device token and an unknown pin', function () {
    $office = Office::factory()->create();
    $user = User::factory()->employee()->create(['office_id' => $office->id]);
    enrollFingerprint($user);
    [$device, $token] = fingerprintDevice($office);
    enableFingerprint();

    $this->postJson('/api/fingerprint/punch', ['pin' => $user->employee_code], [
        'X-Device-Serial' => $device->serial_no,
        'X-Device-Token' => 'wrong-token',
    ])->assertStatus(403)->assertJsonStructure(['error']);

    $this->postJson('/api/fingerprint/punch', ['pin' => 'UNKNOWN'], [
        'X-Device-Serial' => $device->serial_no,
        'X-Device-Token' => $token,
    ])->assertStatus(422)->assertJson(['error' => 'NIK tidak dikenal.']);

    $this->postJson('/api/fingerprint/punch', ['pin' => $user->employee_code, 'score' => 999], [
        'X-Device-Serial' => $device->serial_no,
        'X-Device-Token' => $token,
    ])->assertStatus(422);
});

it('pairs a device and issues a hashed token via artisan', function () {
    $site = Site::query()->firstOrCreate(['code' => 'HO'], ['name' => 'Head Office', 'profile' => 'office', 'base_present_code' => 'HO2']);
    Office::factory()->create(['site_code' => $site->code]);

    $this->artisan('fingerprint:pair', ['name' => 'Reader A', '--serial' => 'SR-A'])
        ->expectsOutputToContain('Token')
        ->assertSuccessful();

    $device = FingerprintDevice::query()->where('serial_no', 'SR-A')->first();

    expect($device)->not->toBeNull()
        ->and($device->token_hash)->not->toBeNull()
        ->and(strlen($device->token_hash))->toBe(64)
        ->and($device->last_seen_at)->toBeNull();
});

it('records attendance through the fingerprint:punch command', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-16 08:05:00', 'Asia/Jakarta'));

    $office = Office::factory()->create();
    $user = User::factory()->employee()->create(['office_id' => $office->id, 'employee_code' => '10022']);
    enrollFingerprint($user);
    [$device] = fingerprintDevice($office);
    enableFingerprint();

    $this->artisan('fingerprint:punch', ['pin' => '10022', '--device' => $device->id])
        ->assertSuccessful();

    expect(Attendance::query()->where('user_id', $user->id)->count())->toBe(1)
        ->and(Attendance::query()->first()->check_in_method)->toBe(AttendanceMethod::Fingerprint);
});

it('counts fingerprint attendances in the monthly report', function () {
    Carbon::setTestNow(Carbon::parse('2026-03-04 09:00:00', 'Asia/Jakarta'));

    $user = User::factory()->employee()->create();

    Attendance::factory()->create([
        'user_id' => $user->id,
        'office_id' => $user->office_id,
        'shift_id' => $user->shift_id,
        'date' => '2026-03-02',
        'check_in_at' => '2026-03-02 08:00:00',
        'check_in_method' => AttendanceMethod::Fingerprint,
        'status' => \App\Enums\AttendanceStatus::OnTime,
    ]);

    $row = app(ReportService::class)->rows(2026, 3, $user->office_id)[0];

    expect($row['fingerprint'])->toBe(1)
        ->and($row['qr'])->toBe(0)
        ->and($row['selfie'])->toBe(0)
        ->and($row['present'])->toBe(1);
});

function enableFingerprint(): void
{
    Setting::putBool(Setting::FINGERPRINT_ENABLED, true);
}

function enrollFingerprint(User $user): EmployeeFingerprint
{
    return EmployeeFingerprint::query()->create([
        'user_id' => $user->id,
        'finger_index' => 2,
        'template_iso2' => 'ISO-19794-2-'.$user->id,
        'enrolled_at' => now(),
    ]);
}

function fingerprintDevice(?Office $office = null, bool $active = true): array
{
    $token = FingerprintDevice::issueToken();
    $device = FingerprintDevice::query()->create([
        'name' => 'Reader '.Str::random(4),
        'office_id' => ($office ?? Office::factory()->create())->id,
        'serial_no' => 'SR-'.Str::random(10),
        'token_hash' => $token['hash'],
        'is_active' => $active,
    ]);

    return [$device, $token['plain']];
}
