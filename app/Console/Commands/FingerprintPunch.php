<?php

namespace App\Console\Commands;

use App\Exceptions\AttendanceException;
use App\Exceptions\FingerprintException;
use App\Models\FingerprintDevice;
use App\Models\User;
use App\Services\FingerprintAttendanceService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class FingerprintPunch extends Command
{
    protected $signature = 'fingerprint:punch {pin} {--device=} {--direction=auto} {--score=95} {--finger=2} {--at=}';

    protected $description = 'Simulasikan punch sidik jari tanpa perangkat keras';

    public function handle(FingerprintAttendanceService $service): int
    {
        $pin = trim($this->argument('pin'));

        $user = User::query()
            ->whereRaw('LOWER(TRIM(employee_code)) = ?', [mb_strtolower($pin)])
            ->first();

        if (! $user) {
            $this->error('Karyawan dengan NIK tersebut tidak ditemukan.');

            return self::FAILURE;
        }

        try {
            $device = $this->resolveDevice($service);
        } catch (FingerprintException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $punchedAt = $this->option('at') ? Carbon::parse($this->option('at')) : null;

        try {
            $attendance = $service->record(
                $user,
                $device,
                (string) ($this->option('direction') ?? 'auto'),
                (int) $this->option('score'),
                (int) $this->option('finger'),
                $punchedAt,
                null,
                $pin,
                null,
            );
        } catch (AttendanceException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $action = $attendance->check_out_at !== null ? 'check_out' : 'check_in';

        $this->info("Punch {$action} tercatat (attendance #{$attendance->id}) untuk {$user->name}.");

        return self::SUCCESS;
    }

    private function resolveDevice(FingerprintAttendanceService $service): FingerprintDevice
    {
        $device = $this->option('device');

        if (! $device) {
            throw new FingerprintException('Berikan --device=<id|serial>.');
        }

        $model = ctype_digit((string) $device)
            ? FingerprintDevice::query()->find((int) $device)
            : FingerprintDevice::query()->where('serial_no', $device)->first();

        if (! $model) {
            throw new FingerprintException('Perangkat tidak dikenal.');
        }

        if (! $model->is_active) {
            throw new FingerprintException('Perangkat tidak aktif.');
        }

        return $model;
    }
}
