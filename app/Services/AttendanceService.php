<?php

namespace App\Services;

use App\Enums\AttendanceMethod;
use App\Enums\AttendanceStatus;
use App\Enums\Role;
use App\Exceptions\AttendanceException;
use App\Models\Attendance;
use App\Models\FingerprintDevice;
use App\Models\Office;
use App\Models\Setting;
use App\Models\Shift;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;
use Throwable;

class AttendanceService
{
    public function __construct(
        private QrTokenService $qrTokens,
        private GeoService $geo,
        private FaceMatchService $faces,
        private AttendanceCodeEngine $codes,
        private LocationAnomalyService $anomalies,
    ) {}

    public function currentAttendance(User $user, ?Carbon $now = null): ?Attendance
    {
        $user->loadMissing('shift', 'office');

        if (! $user->shift) {
            return null;
        }

        $localNow = $now ?? now()->setTimezone($user->office?->timezoneName() ?? config('app.timezone'));
        $date = $this->attendanceDate($user->shift, $localNow);

        return $this->latestForDate($user, $date);
    }

    public function checkInWithQr(User $user, string $payload, Request $request): Attendance
    {
        $this->prepare($user);

        $office = $this->officeFromQrPayload($payload);

        if ($office === null || ! $office->is_active) {
            throw new AttendanceException('QR tidak valid, kedaluwarsa, sudah dipakai, atau bukan milik kantor Anda.');
        }

        $attendance = $this->consumeQr($office, $payload, fn () => $this->checkIn($user, $office, AttendanceMethod::Qr, $request));
        $this->recordCode($user, $attendance);

        return $attendance;
    }

    public function checkOutWithQr(User $user, string $payload, Request $request): Attendance
    {
        $this->prepare($user);

        $record = $this->currentAttendance($user);
        $office = $record?->office ?? $user->office;

        $attendance = $this->consumeQr($office, $payload, fn () => $this->checkOut($user, $office, AttendanceMethod::Qr, $request));
        $this->recordCode($user, $attendance);

        return $attendance;
    }

    public function checkInWithSelfie(User $user, float $latitude, float $longitude, float $accuracy, string $photo, Request $request, ?array $faceDescriptor = null, bool $faceMeasured = false, ?int $officeId = null): Attendance
    {
        $this->prepare($user);
        $resolved = $this->resolveOfficeForLocation($user, $latitude, $longitude, $accuracy, $officeId);
        $office = $resolved['office'];
        $distance = $resolved['distance'];
        $confidence = $this->resolveFaceConfidence($user, $faceDescriptor, $faceMeasured);
        $flags = $this->anomalies->flags($user, $latitude, $longitude, $accuracy);
        $path = $this->storePhoto($user, $photo);

        try {
            $attendance = $this->checkIn($user, $office, AttendanceMethod::Selfie, $request, [
                'check_in_lat' => $latitude,
                'check_in_lng' => $longitude,
                'check_in_accuracy' => $accuracy,
                'check_in_flags' => $flags === [] ? null : $flags,
                'check_in_distance' => $distance,
                'check_in_photo' => $path,
                'check_in_face_confidence' => $confidence,
            ]);
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($path);

            throw $exception;
        }

        $this->recordCode($user, $attendance);

        return $attendance;
    }

    public function checkOutWithSelfie(User $user, float $latitude, float $longitude, float $accuracy, string $photo, Request $request, ?array $faceDescriptor = null, bool $faceMeasured = false): Attendance
    {
        $this->prepare($user);
        $record = $this->currentAttendance($user);
        $office = $record?->office ?? $user->office;
        $distance = $this->assertSelfieLocation($office, $latitude, $longitude, $accuracy);
        $confidence = $this->resolveFaceConfidence($user, $faceDescriptor, $faceMeasured);
        $flags = $this->anomalies->flags($user, $latitude, $longitude, $accuracy);
        $path = $this->storePhoto($user, $photo);

        try {
            $attendance = $this->checkOut($user, $office, AttendanceMethod::Selfie, $request, [
                'check_out_lat' => $latitude,
                'check_out_lng' => $longitude,
                'check_out_accuracy' => $accuracy,
                'check_out_flags' => $flags === [] ? null : $flags,
                'check_out_distance' => $distance,
                'check_out_photo' => $path,
                'check_out_face_confidence' => $confidence,
            ]);
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($path);

            throw $exception;
        }

        $this->recordCode($user, $attendance);

        return $attendance;
    }

    public function checkInWithFingerprint(User $user, FingerprintDevice $device, ?Request $request = null, ?int $finger = null): Attendance
    {
        $this->prepare($user);

        $office = $device->office;

        if (! $office || ! $office->is_active) {
            throw new AttendanceException('Kantor perangkat tidak aktif.');
        }

        $attendance = $this->checkIn($user, $office, AttendanceMethod::Fingerprint, $request, [
            'check_in_device_id' => $device->id,
            'check_in_finger' => $finger,
        ]);
        $this->recordCode($user, $attendance);

        return $attendance;
    }

    public function checkOutWithFingerprint(User $user, FingerprintDevice $device, ?Request $request = null, ?int $finger = null): Attendance
    {
        $this->prepare($user);

        $office = $device->office;

        if (! $office || ! $office->is_active) {
            throw new AttendanceException('Kantor perangkat tidak aktif.');
        }

        $attendance = $this->checkOut($user, $office, AttendanceMethod::Fingerprint, $request, [
            'check_out_device_id' => $device->id,
            'check_out_finger' => $finger,
        ]);
        $this->recordCode($user, $attendance);

        return $attendance;
    }

    public function attendanceDate(Shift $shift, Carbon $now): Carbon
    {
        $now = $now->copy();

        if ($shift->isOvernight()) {
            $end = $now->copy()->setTimeFromTimeString($shift->endsAtLabel());

            if ($now->lt($end)) {
                return $now->copy()->subDay()->startOfDay();
            }
        }

        return $now->copy()->startOfDay();
    }

    public function lateMinutes(Shift $shift, Carbon $date, Carbon $checkIn): int
    {
        $start = $date->copy()->setTimeFromTimeString($shift->startsAtLabel());
        $deadline = $start->copy()->addMinutes($shift->late_tolerance_minutes);

        if ($checkIn->lessThanOrEqualTo($deadline)) {
            return 0;
        }

        return (int) ceil($deadline->diffInSeconds($checkIn) / 60);
    }

    public function earlyLeaveMinutes(Shift $shift, Carbon $date, Carbon $checkOut): int
    {
        $end = $date->copy()->setTimeFromTimeString($shift->endsAtLabel());

        if ($shift->isOvernight()) {
            $end->addDay();
        }

        if ($checkOut->greaterThanOrEqualTo($end)) {
            return 0;
        }

        return (int) ceil($checkOut->diffInSeconds($end) / 60);
    }

    private function checkIn(User $user, Office $office, AttendanceMethod $method, ?Request $request = null, array $extra = []): Attendance
    {
        $user->loadMissing('shift');
        $localNow = now()->setTimezone($office->timezoneName());
        $date = $this->attendanceDate($user->shift, $localNow);

        $existing = $this->latestForDate($user, $date);

        if ($existing && $existing->check_out_at === null) {
            throw new AttendanceException('Anda sudah absen masuk hari ini.');
        }

        if ($existing && ! Setting::enabled(Setting::ALLOW_REATTENDANCE)) {
            throw new AttendanceException('Anda sudah absen masuk hari ini.');
        }

        $lateMinutes = $this->lateMinutes($user->shift, $date, $localNow);

        try {
            return Attendance::query()->create([
                'user_id' => $user->id,
                'office_id' => $office->id,
                'shift_id' => $user->shift_id,
                'date' => $date->toDateString(),
                'session' => ($existing->session ?? 0) + 1,
                'check_in_at' => $localNow->copy()->setTimezone(config('app.timezone')),
                'check_in_method' => $method,
                'status' => $lateMinutes > 0 ? AttendanceStatus::Late : AttendanceStatus::OnTime,
                'late_minutes' => $lateMinutes,
                'ip_address' => $request?->ip(),
                'user_agent' => $request === null ? null : Str::limit((string) $request->userAgent(), 1000, ''),
                ...$extra,
            ]);
        } catch (QueryException $exception) {
            if ($this->isUniqueViolation($exception)) {
                throw new AttendanceException('Anda sudah absen masuk hari ini.');
            }

            throw $exception;
        }
    }

    private function checkOut(User $user, Office $office, AttendanceMethod $method, ?Request $request = null, array $extra = []): Attendance
    {
        $user->loadMissing('shift');
        $localNow = now()->setTimezone($office->timezoneName());
        $attendance = $this->currentAttendance($user, $localNow);

        if (! $attendance || ! $attendance->check_in_at) {
            throw new AttendanceException('Anda belum absen masuk.');
        }

        if ($attendance->check_out_at) {
            throw new AttendanceException('Anda sudah absen pulang hari ini.');
        }

        $attendance->fill([
            'check_out_at' => $localNow->copy()->setTimezone(config('app.timezone')),
            'check_out_method' => $method,
            'early_leave_minutes' => $this->earlyLeaveMinutes(
                $user->shift,
                Carbon::parse($attendance->date->format('Y-m-d'), $office->timezoneName())->startOfDay(),
                $localNow,
            ),
            ...$extra,
        ]);
        $attendance->save();

        return $attendance->refresh();
    }

    private function consumeQr(Office $office, string $payload, callable $record): Attendance
    {
        return DB::transaction(function () use ($office, $payload, $record) {
            $locked = Office::query()->whereKey($office->id)->lockForUpdate()->firstOrFail();

            if (! $locked->is_active || ! $this->qrTokens->verify($locked, $payload)) {
                throw new AttendanceException('QR tidak valid, kedaluwarsa, sudah dipakai, atau bukan milik kantor Anda.');
            }

            $attendance = $record();
            $this->qrTokens->rotate($locked);

            return $attendance;
        });
    }

    private function prepare(User $user): Office
    {
        $user->loadMissing('office', 'shift');

        if ($user->role !== Role::Employee) {
            throw new AttendanceException('Hanya karyawan yang dapat melakukan absen.');
        }

        if (! $user->is_active) {
            throw new AttendanceException('Akun Anda tidak aktif.');
        }

        if (! $user->office_id || ! $user->shift_id) {
            throw new AttendanceException('Akun belum dihubungkan ke kantor dan shift. Hubungi admin.');
        }

        if (! $user->office || ! $user->office->is_active) {
            throw new AttendanceException('Kantor Anda sedang tidak aktif.');
        }

        return $user->office;
    }

    private function assertSelfieLocation(Office $office, float $latitude, float $longitude, float $accuracy): float
    {
        $maxAccuracy = (float) config('attendance.gps_accuracy_max_meters');

        if ($accuracy < 0 || $accuracy > $maxAccuracy) {
            throw new AttendanceException('Akurasi GPS terlalu rendah ('.round($accuracy).' m). Pindah ke area terbuka lalu coba lagi.');
        }

        if ($latitude < -90 || $latitude > 90 || $longitude < -180 || $longitude > 180) {
            throw new AttendanceException('Lokasi GPS tidak valid.');
        }

        $distance = $this->geo->distanceMeters(
            $latitude,
            $longitude,
            (float) $office->latitude,
            (float) $office->longitude,
        );

        if ($distance > (float) $office->radius_meters) {
            throw new AttendanceException('Anda berada di luar radius kantor ('.number_format($distance, 0, ',', '.').' m).');
        }

        return round($distance, 2);
    }

    private function officeFromQrPayload(string $payload): ?Office
    {
        $parts = explode('.', trim($payload), 4);
        $officeId = $parts[0] ?? '';

        if (! ctype_digit($officeId)) {
            return null;
        }

        return Office::query()->find((int) $officeId);
    }

    /**
     * @return list<array{office: Office, distance: float}>
     */
    private function selfieOfficeCandidates(float $latitude, float $longitude, float $accuracy): array
    {
        $maxAccuracy = (float) config('attendance.gps_accuracy_max_meters');

        if ($accuracy < 0 || $accuracy > $maxAccuracy) {
            throw new AttendanceException('Akurasi GPS terlalu rendah ('.round($accuracy).' m). Pindah ke area terbuka lalu coba lagi.');
        }

        if ($latitude < -90 || $latitude > 90 || $longitude < -180 || $longitude > 180) {
            throw new AttendanceException('Lokasi GPS tidak valid.');
        }

        $candidates = [];

        foreach (Office::query()->where('is_active', true)->orderBy('id')->get() as $office) {
            $distance = $this->geo->distanceMeters(
                $latitude,
                $longitude,
                (float) $office->latitude,
                (float) $office->longitude,
            );

            if ($distance <= (float) $office->radius_meters) {
                $candidates[] = [
                    'office' => $office,
                    'distance' => round($distance, 2),
                ];
            }
        }

        usort($candidates, fn ($a, $b) => $a['distance'] <=> $b['distance'] ?: ($a['office']->id <=> $b['office']->id));

        return $candidates;
    }

    /**
     * @return list<array{id: int, name: string, distance: float}>
     */
    public function officeCandidatesForLocation(float $latitude, float $longitude, float $accuracy): array
    {
        try {
            $candidates = $this->selfieOfficeCandidates($latitude, $longitude, $accuracy);
        } catch (AttendanceException) {
            return [];
        }

        return array_map(
            fn (array $candidate) => [
                'id' => $candidate['office']->id,
                'name' => $candidate['office']->name,
                'distance' => $candidate['distance'],
            ],
            $candidates,
        );
    }

    /**
     * @return array{office: Office, distance: float}
     */
    private function resolveOfficeForLocation(User $user, float $latitude, float $longitude, float $accuracy, ?int $preferredOfficeId = null): array
    {
        $candidates = $this->selfieOfficeCandidates($latitude, $longitude, $accuracy);

        if ($preferredOfficeId !== null) {
            foreach ($candidates as $candidate) {
                if ($candidate['office']->id === $preferredOfficeId) {
                    return $candidate;
                }
            }

            $target = Office::query()->find($preferredOfficeId);
            $distance = $target
                ? $this->geo->distanceMeters($latitude, $longitude, (float) $target->latitude, (float) $target->longitude)
                : 0.0;

            throw new AttendanceException('Anda berada di luar radius kantor ('.number_format($distance, 0, ',', '.').' m).');
        }

        if ($candidates === []) {
            throw new AttendanceException('Anda berada di luar radius kantor ('.number_format($this->nearestOfficeDistance($user, $latitude, $longitude), 0, ',', '.').' m).');
        }

        $closest = $candidates[0];

        if ($user->office_id !== null) {
            $own = null;

            foreach ($candidates as $candidate) {
                if ($candidate['office']->id === $user->office_id) {
                    $own = $candidate;

                    break;
                }
            }

            if ($own !== null && ($own['distance'] - $closest['distance']) < 0.5) {
                return $own;
            }
        }

        return $closest;
    }

    private function nearestOfficeDistance(User $user, float $latitude, float $longitude): float
    {
        $nearest = Office::query()
            ->where('is_active', true)
            ->orderBy('id')
            ->get()
            ->map(fn (Office $office) => [
                'office' => $office,
                'distance' => $this->geo->distanceMeters($latitude, $longitude, (float) $office->latitude, (float) $office->longitude),
            ])
            ->sortBy('distance')
            ->first();

        $target = $nearest['office'] ?? $user->office;

        if (! $target) {
            return 0.0;
        }

        return $this->geo->distanceMeters($latitude, $longitude, (float) $target->latitude, (float) $target->longitude);
    }

    private function resolveFaceConfidence(User $user, ?array $faceDescriptor, bool $faceMeasured): ?int
    {
        if (! $this->faces->isDescriptor($user->face_descriptor)) {
            return null;
        }

        if ($faceMeasured) {
            $confidence = $this->faces->confidence($user->face_descriptor, $faceDescriptor);
            $minimum = (int) config('attendance.face_min_confidence');

            if ($confidence === null || $confidence < $minimum) {
                throw new AttendanceException("Wajah tidak cocok dengan foto acuan (skor {$confidence} dari 100). Coba lagi di tempat terang.");
            }

            return $confidence;
        }

        if (config('attendance.face_required_when_enrolled')) {
            throw new AttendanceException('Wajah tidak terbaca. Pastikan wajah terlihat jelas lalu coba lagi.');
        }

        return null;
    }

    private function storePhoto(User $user, string $photo): string
    {
        if (! preg_match('#^data:image/(jpeg|jpg|png|webp);base64,#i', $photo)) {
            throw new AttendanceException('Foto selfie wajib diisi.');
        }

        $encoded = substr($photo, (int) strpos($photo, ',') + 1);
        $binary = base64_decode($encoded, true);

        if ($binary === false || $binary === '') {
            throw new AttendanceException('Foto selfie tidak valid.');
        }

        if (strlen($binary) > 3 * 1024 * 1024) {
            throw new AttendanceException('Ukuran foto terlalu besar.');
        }

        try {
            $image = (new ImageManager(new Driver))->read($binary);
            $image->scaleDown(width: 800);
            $jpeg = (string) $image->toJpeg(75);
        } catch (Throwable) {
            throw new AttendanceException('Foto selfie tidak valid.');
        }

        $path = 'attendance/'.$user->id.'/'.Str::uuid().'.jpg';
        Storage::disk('local')->put($path, $jpeg);

        return $path;
    }

    private function latestForDate(User $user, Carbon $date): ?Attendance
    {
        return Attendance::query()
            ->where('user_id', $user->id)
            ->whereDate('date', $date->toDateString())
            ->orderByDesc('session')
            ->first();
    }

    private function recordCode(User $user, Attendance $attendance): void
    {
        $date = Carbon::parse($attendance->date->toDateString())->startOfDay();

        try {
            $this->codes->generateForUserDate($user, $date);
        } catch (Throwable $exception) {
            Log::error('Attendance code generation failed', [
                'user_id' => $user->id,
                'date' => $date->toDateString(),
                'message' => $exception->getMessage(),
            ]);

            try {
                $this->codes->recordFailure($user, $date, $exception);
            } catch (Throwable $inner) {
                Log::error('Attendance code failure trace could not be saved', [
                    'message' => $inner->getMessage(),
                ]);
            }
        }
    }

    private function isUniqueViolation(QueryException $exception): bool
    {
        $sqlState = (string) ($exception->errorInfo[0] ?? '');
        $driverCode = (int) ($exception->errorInfo[1] ?? 0);

        return $sqlState === '23000' || $driverCode === 1062 || str_contains($exception->getMessage(), 'UNIQUE');
    }
}
