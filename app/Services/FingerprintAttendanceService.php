<?php

namespace App\Services;

use App\Exceptions\AttendanceException;
use App\Exceptions\FingerprintException;
use App\Models\Attendance;
use App\Models\EmployeeFingerprint;
use App\Models\FingerprintDevice;
use App\Models\FingerprintPunch;
use App\Models\Setting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class FingerprintAttendanceService
{
    public function __construct(private AttendanceService $attendance) {}

    public function resolveDevice(?string $serial, ?string $token): FingerprintDevice
    {
        $serial = trim((string) $serial);

        if ($serial === '') {
            throw new FingerprintException('Serial perangkat tidak ditemukan.');
        }

        $device = FingerprintDevice::query()->where('serial_no', $serial)->first();

        if (! $device) {
            throw new FingerprintException('Perangkat tidak dikenal.');
        }

        if (! $device->is_active) {
            throw new FingerprintException('Perangkat tidak aktif.');
        }

        if ($device->token_hash === null || $token === null || ! hash_equals($device->token_hash, FingerprintDevice::hashToken($token))) {
            throw new FingerprintException('Token perangkat tidak sah.');
        }

        return $device;
    }

    public function record(User $user, FingerprintDevice $device, string $direction = 'auto', ?int $score = null, ?int $finger = null, ?Carbon $punchedAt = null, ?Request $request = null, ?string $pin = null, ?string $rawPayload = null): Attendance
    {
        if (! Setting::enabled(Setting::FINGERPRINT_ENABLED)) {
            throw new AttendanceException('Absen sidik jari belum diaktifkan. Hubungi admin.');
        }

        if (! $user->is_active) {
            throw new AttendanceException('Akun Anda tidak aktif.');
        }

        if (! EmployeeFingerprint::query()->where('user_id', $user->id)->active()->exists()) {
            throw new AttendanceException('Anda belum mendaftarkan sidik jari. Hubungi admin.');
        }

        $punchedAt = $punchedAt ?? now();
        $pin = $pin ?? (string) $user->employee_code;
        $direction = $this->normalizeDirection($direction);

        $existing = FingerprintPunch::query()
            ->where('device_id', $device->id)
            ->where('pin', $pin)
            ->where('punched_at', $punchedAt)
            ->where('direction', $direction)
            ->first();

        if ($existing) {
            if ($existing->processed_at !== null && $existing->attendance_id !== null) {
                return $existing->attendance()->firstOrFail();
            }

            throw new AttendanceException($existing->error ?: 'Punch sidik jari sudah tercatat namun belum selesai diproses.');
        }

        $action = $this->resolveAction($user, $direction, $punchedAt);

        return DB::transaction(function () use ($user, $device, $direction, $score, $finger, $punchedAt, $request, $pin, $rawPayload, $action) {
            $punch = FingerprintPunch::query()->create([
                'device_id' => $device->id,
                'pin' => $pin,
                'user_id' => $user->id,
                'punched_at' => $punchedAt,
                'direction' => $direction,
                'score' => $score,
                'finger' => $finger,
                'raw_payload' => $rawPayload,
                'received_at' => now(),
            ]);

            try {
                $attendance = $action === 'in'
                    ? $this->attendance->checkInWithFingerprint($user, $device, $request, $finger)
                    : $this->attendance->checkOutWithFingerprint($user, $device, $request, $finger);

                $punch->update([
                    'attendance_id' => $attendance->id,
                    'processed_at' => now(),
                ]);
            } catch (Throwable $exception) {
                $punch->update(['error' => Str::limit($exception->getMessage(), 255, '')]);

                throw $exception;
            }

            try {
                $device->update(['last_seen_at' => now()]);
            } catch (Throwable) {
                // Kegagalan memperbarui last_seen_at tidak boleh menggagalkan absensi.
            }

            return $attendance;
        });
    }

    private function normalizeDirection(string $direction): string
    {
        return match (mb_strtolower(trim($direction))) {
            'in' => 'in',
            'out' => 'out',
            default => 'auto',
        };
    }

    private function resolveAction(User $user, string $direction, Carbon $punchedAt): string
    {
        if ($direction === 'in') {
            return 'in';
        }

        if ($direction === 'out') {
            return 'out';
        }

        $attendance = $this->attendance->currentAttendance($user, $punchedAt);

        if ($attendance === null || $attendance->check_out_at !== null) {
            return 'in';
        }

        return 'out';
    }
}
