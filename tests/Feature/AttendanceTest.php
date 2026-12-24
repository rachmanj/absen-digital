<?php

use App\Enums\AttendanceMethod;
use App\Enums\AttendanceStatus;
use App\Exceptions\AttendanceException;
use App\Livewire\Admin\Employees;
use App\Livewire\Admin\Reports;
use App\Livewire\Admin\Settings;
use App\Livewire\Employee\CheckIn;
use App\Livewire\Employee\FacePhoto;
use App\Models\Attendance;
use App\Models\Office;
use App\Models\Setting;
use App\Models\Shift;
use App\Models\User;
use App\Services\AttendanceService;
use App\Services\FaceMatchService;
use App\Services\GeoService;
use App\Services\QrTokenService;
use App\Services\ReportService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;
use Livewire\Livewire;

afterEach(function () {
    Carbon::setTestNow();
});

it('measures distance between coordinates', function () {
    $geo = app(GeoService::class);

    expect($geo->distanceMeters(-6.2, 106.8, -6.2, 106.8))->toBeLessThan(1);

    $oneDegreeNorth = $geo->distanceMeters(0, 0, 1, 0);

    expect($oneDegreeNorth)->toBeGreaterThan(110000)->toBeLessThan(112000);
});

it('accepts a current qr token and rejects an expired or foreign one', function () {
    Carbon::setTestNow(Carbon::parse('2026-03-16 08:00:00', 'Asia/Jakarta'));

    $user = User::factory()->employee()->create();
    $service = app(AttendanceService::class);
    $tokens = app(QrTokenService::class);
    $payload = $tokens->payload($user->office);

    $attendance = $service->checkInWithQr($user, $payload, request());

    expect($attendance->check_in_method)->toBe(AttendanceMethod::Qr)
        ->and($attendance->status)->toBe(AttendanceStatus::OnTime)
        ->and($attendance->check_in_photo)->toBeNull()
        ->and($attendance->ip_address)->not->toBeNull();

    Carbon::setTestNow(Carbon::parse('2026-03-16 08:05:00', 'Asia/Jakarta'));
    $other = User::factory()->employee()->create(['shift_id' => $user->shift_id]);
    $stale = $tokens->payload($other->office, Carbon::parse('2026-03-16 08:00:00', 'Asia/Jakarta')->getTimestamp());

    expect(fn () => $service->checkInWithQr($other, $stale, request()))
        ->toThrow(AttendanceException::class);

    $inactive = Office::factory()->create(['is_active' => false]);

    expect(fn () => $service->checkInWithQr($other, $tokens->payload($inactive), request()))
        ->toThrow(AttendanceException::class, 'QR tidak valid');

    $third = User::factory()->employee()->create(['shift_id' => $user->shift_id]);
    $cross = $service->checkInWithQr($other, $tokens->payload($third->office), request());

    expect($cross->office_id)->toBe($third->office_id);
});

it('submits a face photo through the employee page', function () {
    $user = User::factory()->employee()->create();
    $descriptor = array_fill(0, FaceMatchService::DIMENSIONS, 0.1);

    Livewire::actingAs($user)
        ->test(FacePhoto::class)
        ->call('save', selfieDataUrl(), json_encode($descriptor))
        ->assertSet('successMessage', 'Foto dikirim. Menunggu persetujuan admin sebelum dipakai sebagai acuan.');

    expect($user->fresh()->face_photo_pending)->not->toBeNull();
});

it('keeps a replacement face photo pending until an admin approves it', function () {
    $current = array_fill(0, FaceMatchService::DIMENSIONS, 0.1);
    $user = User::factory()->employee()->create([
        'face_photo' => 'faces/existing.jpg',
        'face_descriptor' => $current,
    ]);
    Storage::disk('local')->put('faces/existing.jpg', 'old');

    $faces = app(FaceMatchService::class);
    $replacement = array_fill(0, FaceMatchService::DIMENSIONS, 0.4);
    $faces->submit($user, selfieDataUrl(), $replacement);
    $user->refresh();
    $pendingPath = $user->face_photo_pending;

    expect($user->face_descriptor[0])->toEqual(0.1)
        ->and($pendingPath)->not->toBeNull();

    expect(fn () => $faces->submit($user, selfieDataUrl(), $replacement))
        ->toThrow(AttendanceException::class, 'menunggu persetujuan');

    $admin = User::factory()->admin()->create();

    Livewire::actingAs($admin)
        ->test(Employees::class)
        ->call('rejectFace', $user->id);

    $user->refresh();

    expect($user->face_photo_pending)->toBeNull()
        ->and($user->face_descriptor[0])->toEqual(0.1)
        ->and(Storage::disk('local')->exists($pendingPath))->toBeFalse();

    $faces->submit($user, selfieDataUrl(), $replacement);
    $user->refresh();
    $pendingPath = $user->face_photo_pending;

    Livewire::actingAs($admin)
        ->test(Employees::class)
        ->call('approveFace', $user->id);

    $user->refresh();

    expect($user->face_photo)->toBe($pendingPath)
        ->and($user->face_descriptor[0])->toEqual(0.4)
        ->and($user->face_photo_pending)->toBeNull()
        ->and(Storage::disk('local')->exists('faces/existing.jpg'))->toBeFalse();
});

it('stores how closely a selfie matches the employee face photo', function () {
    Storage::fake('local');

    $reference = array_fill(0, FaceMatchService::DIMENSIONS, 0.1);
    $user = User::factory()->employee()->create([
        'face_descriptor' => $reference,
    ]);
    $service = app(AttendanceService::class);
    $photo = selfieDataUrl();

    $matched = $service->checkInWithSelfie($user, -6.2, 106.816666, 12, $photo, request(), $reference, true);

    expect($matched->check_in_face_confidence)->toBe(100)
        ->and(app(FaceMatchService::class)->confidence(null, $reference))->toBeNull();
});

it('rejects a selfie without a photo, outside the office, or with poor gps accuracy', function () {
    Carbon::setTestNow(Carbon::parse('2026-03-16 08:00:00', 'Asia/Jakarta'));
    Storage::fake('local');

    $office = Office::factory()->create([
        'latitude' => -6.2,
        'longitude' => 106.816666,
        'radius_meters' => 100,
    ]);
    $user = User::factory()->employee()->create(['office_id' => $office->id]);
    $service = app(AttendanceService::class);
    $photo = selfieDataUrl();

    expect(fn () => $service->checkInWithSelfie($user, -6.2, 106.816666, 10, '', request()))
        ->toThrow(AttendanceException::class, 'Foto selfie wajib diisi.');

    expect(fn () => $service->checkInWithSelfie($user, -6.3, 106.9, 10, $photo, request()))
        ->toThrow(AttendanceException::class);

    expect(fn () => $service->checkInWithSelfie($user, -6.2, 106.816666, 250, $photo, request()))
        ->toThrow(AttendanceException::class, 'Akurasi GPS terlalu rendah');
});

it('checks in with qr and checks out with a selfie inside the office', function () {
    Storage::fake('local');
    Carbon::setTestNow(Carbon::parse('2026-03-16 08:00:00', 'Asia/Jakarta'));

    $office = Office::factory()->create([
        'latitude' => -6.2,
        'longitude' => 106.816666,
        'radius_meters' => 150,
    ]);
    $user = User::factory()->employee()->create(['office_id' => $office->id]);
    $service = app(AttendanceService::class);

    $checkedIn = $service->checkInWithQr($user, app(QrTokenService::class)->payload($office), request());

    Carbon::setTestNow(Carbon::parse('2026-03-16 17:00:00', 'Asia/Jakarta'));

    $checkedOut = $service->checkOutWithSelfie($user, -6.2, 106.816666, 12, selfieDataUrl(), request());

    expect($checkedIn->check_in_method)->toBe(AttendanceMethod::Qr)
        ->and($checkedOut->check_out_method)->toBe(AttendanceMethod::Selfie)
        ->and($checkedOut->early_leave_minutes)->toBe(0)
        ->and($checkedOut->check_out_photo)->not->toBeNull()
        ->and(Storage::disk('local')->exists($checkedOut->check_out_photo))->toBeTrue();
});

it('rejects a qr token after it has been used for attendance', function () {
    Carbon::setTestNow(Carbon::parse('2026-03-16 08:00:00', 'Asia/Jakarta'));

    $user = User::factory()->employee()->create();
    $service = app(AttendanceService::class);
    $tokens = app(QrTokenService::class);
    $payload = $tokens->payload($user->office);

    $service->checkInWithQr($user, $payload, request());

    $colleague = User::factory()->employee()->create([
        'office_id' => $user->office_id,
        'shift_id' => $user->shift_id,
    ]);

    expect(fn () => $service->checkInWithQr($colleague, $payload, request()))
        ->toThrow(AttendanceException::class);

    $fresh = $tokens->payload($user->office->fresh());

    expect($fresh)->not->toBe($payload);

    $service->checkInWithQr($colleague, $fresh, request());
});

it('rejects a second check-in on the same shift date', function () {
    Carbon::setTestNow(Carbon::parse('2026-03-16 08:00:00', 'Asia/Jakarta'));

    $user = User::factory()->employee()->create();
    $service = app(AttendanceService::class);
    $payload = app(QrTokenService::class)->payload($user->office);

    $service->checkInWithQr($user, $payload, request());

    $nextPayload = app(QrTokenService::class)->payload($user->office->fresh());

    expect(fn () => $service->checkInWithQr($user, $nextPayload, request()))
        ->toThrow(AttendanceException::class, 'sudah absen masuk');
});

it('lets an employee check in again after checkout when the admin allows it', function () {
    Carbon::setTestNow(Carbon::parse('2026-03-16 08:00:00', 'Asia/Jakarta'));

    $user = User::factory()->employee()->create();
    $service = app(AttendanceService::class);
    $tokens = app(QrTokenService::class);

    $service->checkInWithQr($user, $tokens->payload($user->office), request());

    Carbon::setTestNow(Carbon::parse('2026-03-16 17:00:00', 'Asia/Jakarta'));
    $service->checkOutWithQr($user, $tokens->payload($user->office->fresh()), request());

    expect(fn () => $service->checkInWithQr($user, $tokens->payload($user->office->fresh()), request()))
        ->toThrow(AttendanceException::class, 'sudah absen masuk');

    Setting::putBool(Setting::ALLOW_REATTENDANCE, true);

    Carbon::setTestNow(Carbon::parse('2026-03-16 18:00:00', 'Asia/Jakarta'));
    $again = $service->checkInWithQr($user, $tokens->payload($user->office->fresh()), request());

    expect($again->session)->toBe(2)
        ->and(Attendance::query()->where('user_id', $user->id)->count())->toBe(2);

    Livewire::actingAs($user)
        ->test(CheckIn::class)
        ->assertDontSee('Absen kembali');

    Carbon::setTestNow(Carbon::parse('2026-03-16 19:00:00', 'Asia/Jakarta'));
    $service->checkOutWithQr($user, $tokens->payload($user->office->fresh()), request());

    Livewire::actingAs($user)
        ->test(CheckIn::class)
        ->assertSee('Absen kembali')
        ->call('startAgain')
        ->assertSet('reattending', true)
        ->assertSee('Scan QR Kantor');
});

it('saves the reattendance switch from the admin settings page', function () {
    $admin = User::factory()->admin()->create();

    Livewire::actingAs($admin)
        ->test(Settings::class)
        ->set('allowReattendance', true);

    expect(Setting::enabled(Setting::ALLOW_REATTENDANCE))->toBeTrue();

    $this->actingAs($admin)->get(route('admin.settings'))->assertOk();
});

it('marks a morning check-in late after the tolerance', function () {
    Carbon::setTestNow(Carbon::parse('2026-03-16 08:11:00', 'Asia/Jakarta'));

    $user = User::factory()->employee()->create();
    $attendance = app(AttendanceService::class)->checkInWithQr(
        $user,
        app(QrTokenService::class)->payload($user->office),
        request(),
    );

    expect($attendance->status)->toBe(AttendanceStatus::Late)
        ->and($attendance->late_minutes)->toBe(1);
});

it('keeps an overnight shift on the start date and counts a late arrival', function () {
    Carbon::setTestNow(Carbon::parse('2026-03-16 22:20:00', 'Asia/Jakarta'));

    $shift = Shift::factory()->overnight()->create();
    $user = User::factory()->employee()->create(['shift_id' => $shift->id]);
    $service = app(AttendanceService::class);

    $attendance = $service->checkInWithQr($user, app(QrTokenService::class)->payload($user->office), request());

    expect($attendance->date->toDateString())->toBe('2026-03-16')
        ->and($attendance->late_minutes)->toBe(10);

    Carbon::setTestNow(Carbon::parse('2026-03-17 05:30:00', 'Asia/Jakarta'));

    $earlyMorning = $service->checkOutWithQr($user, app(QrTokenService::class)->payload($user->office->fresh()), request());

    expect($earlyMorning->date->toDateString())->toBe('2026-03-16')
        ->and($earlyMorning->early_leave_minutes)->toBe(30);
});

it('counts absences and attendance methods in the monthly report', function () {
    Carbon::setTestNow(Carbon::parse('2026-03-04 09:00:00', 'Asia/Jakarta'));

    $user = User::factory()->employee()->create();

    Attendance::factory()->create([
        'user_id' => $user->id,
        'office_id' => $user->office_id,
        'shift_id' => $user->shift_id,
        'date' => '2026-03-02',
        'check_in_at' => '2026-03-02 08:00:00',
        'check_in_method' => AttendanceMethod::Selfie,
        'status' => AttendanceStatus::OnTime,
    ]);

    $row = app(ReportService::class)->rows(2026, 3, $user->office_id)[0];

    expect($row['present'])->toBe(1)
        ->and($row['absent'])->toBe(2)
        ->and($row['selfie'])->toBe(1)
        ->and($row['qr'])->toBe(0);
});

it('keeps admin and employee pages separated', function () {
    $admin = User::factory()->admin()->create();
    $employee = User::factory()->employee()->create();
    $attendance = Attendance::factory()->create([
        'user_id' => $employee->id,
        'office_id' => $employee->office_id,
        'shift_id' => $employee->shift_id,
    ]);

    $this->get(route('attendance.check-in'))->assertRedirect(route('login'));

    $this->actingAs($employee)->get(route('admin.offices'))->assertForbidden();
    $this->actingAs($employee)->get(route('admin.attendances.photo', [$attendance, 'check-in']))->assertForbidden();
    $this->actingAs($employee)->get(route('attendance.check-in'))->assertOk();

    $this->actingAs($admin)->get(route('attendance.check-in'))->assertForbidden();
    $this->actingAs($admin)->get(route('admin.offices'))->assertOk();
    $this->actingAs($admin)->get(route('admin.kiosk', $employee->office))->assertOk();
    $this->actingAs($admin)->get(route('admin.reports'))->assertOk();
    $this->actingAs($admin)->get(route('admin.attendances.photo', [$attendance, 'check-in']))->assertNotFound();
});

it('downloads the monthly excel report', function () {
    $admin = User::factory()->admin()->create();

    Livewire::actingAs($admin)
        ->test(Reports::class)
        ->call('exportExcel')
        ->assertFileDownloaded('rekap-absen-'.now()->format('Y-m').'.xlsx');
});

it('rejects a selfie when the face does not match the enrolled photo', function () {
    Storage::fake('local');

    $reference = array_fill(0, FaceMatchService::DIMENSIONS, 0.1);
    $user = User::factory()->employee()->create(['face_descriptor' => $reference]);
    $service = app(AttendanceService::class);

    $probe = $reference;
    $probe[0] = 2;

    expect(fn () => $service->checkInWithSelfie($user, -6.2, 106.816666, 12, selfieDataUrl(), request(), $probe, true))
        ->toThrow(AttendanceException::class, 'Wajah tidak cocok');
});

it('accepts a selfie when the face matches the enrolled photo', function () {
    Storage::fake('local');

    $reference = array_fill(0, FaceMatchService::DIMENSIONS, 0.1);
    $user = User::factory()->employee()->create(['face_descriptor' => $reference]);
    $service = app(AttendanceService::class);

    $attendance = $service->checkInWithSelfie($user, -6.2, 106.816666, 12, selfieDataUrl(), request(), $reference, true);

    expect($attendance->check_in_face_confidence)->toBe(100);
});

it('allows a selfie when the employee has no enrolled face photo', function () {
    Storage::fake('local');

    $user = User::factory()->employee()->create(['face_descriptor' => null]);
    $service = app(AttendanceService::class);
    $reference = array_fill(0, FaceMatchService::DIMENSIONS, 0.1);

    $attendance = $service->checkInWithSelfie($user, -6.2, 106.816666, 12, selfieDataUrl(), request(), $reference, true);

    expect($attendance->check_in_face_confidence)->toBeNull();
});

it('rejects a qr token from the previous window by default', function () {
    Carbon::setTestNow(Carbon::parse('2026-03-16 08:00:30', 'Asia/Jakarta'));

    $user = User::factory()->employee()->create();
    $tokens = app(QrTokenService::class);
    $payload = $tokens->payload($user->office, Carbon::parse('2026-03-16 08:00:00', 'Asia/Jakarta')->getTimestamp());

    expect($tokens->verify($user->office, $payload))->toBeFalse();

    expect(fn () => app(AttendanceService::class)->checkInWithQr($user, $payload, request()))
        ->toThrow(AttendanceException::class);
});

it('flags a check-in with suspiciously perfect gps accuracy', function () {
    Storage::fake('local');

    $user = User::factory()->employee()->create();

    $attendance = app(AttendanceService::class)->checkInWithSelfie($user, -6.2, 106.816666, 2, selfieDataUrl(), request());

    expect($attendance->check_in_flags)->toContain('accuracy_too_perfect');
});

it('flags repeated coordinates on the following attendance', function () {
    Storage::fake('local');
    Carbon::setTestNow(Carbon::parse('2026-03-16 08:00:00', 'Asia/Jakarta'));

    $user = User::factory()->employee()->create();
    $service = app(AttendanceService::class);

    $service->checkInWithSelfie($user, -6.2, 106.816666, 20, selfieDataUrl(), request());

    Carbon::setTestNow(Carbon::parse('2026-03-16 17:00:00', 'Asia/Jakarta'));

    $checkout = $service->checkOutWithSelfie($user, -6.2, 106.816666, 20, selfieDataUrl(), request());

    expect($checkout->check_out_flags)->toContain('coords_repeat');
});

function selfieDataUrl(): string
{
    $jpeg = (string) (new ImageManager(new Driver))->create(16, 16)->toJpeg();

    return 'data:image/jpeg;base64,'.base64_encode($jpeg);
}
