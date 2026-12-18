<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Jobs\SyncHeroEmployees;
use App\Models\User;
use App\Services\AttendanceCodeEngine;
use Carbon\Carbon;
use Illuminate\Console\Command;

class RecomputeAttendanceCodes extends Command
{
    protected $signature = 'attendance:codes {--user=} {--month=} {--sync}';

    protected $description = 'Hitung ulang kode absensi bulan berjalan, opsional setelah sinkron HERO';

    public function handle(AttendanceCodeEngine $engine): int
    {
        $month = $this->month();
        if (! $month) {
            $this->error('Format --month adalah YYYY-MM.');

            return self::FAILURE;
        }

        $users = User::query()
            ->where('role', Role::Employee)
            ->where('is_active', true);

        $userOption = $this->option('user');
        if ($userOption) {
            $users->where(function ($query) use ($userOption) {
                $query->where('employee_code', $userOption);
                if (ctype_digit((string) $userOption)) {
                    $query->orWhere('id', (int) $userOption);
                }
            });
        }

        $users = $users->get();

        if ($userOption && $users->isEmpty()) {
            $this->error('Karyawan tidak ditemukan.');

            return self::FAILURE;
        }

        if ($this->option('sync')) {
            SyncHeroEmployees::dispatchSync(
                year: $month->year,
                month: $month->month,
                userId: $userOption ? $users->first()?->id : null,
            );
        }

        foreach ($users as $user) {
            $engine->generateForMonth($user, $month);
        }

        $this->info("Kode absensi {$month->format('Y-m')} dihitung untuk {$users->count()} karyawan.");

        return self::SUCCESS;
    }

    private function month(): ?Carbon
    {
        $value = $this->option('month');
        if (! $value) {
            return now()->startOfMonth();
        }

        if (! preg_match('/^\d{4}-\d{2}$/', (string) $value)) {
            return null;
        }

        return Carbon::createFromFormat('Y-m', $value)->startOfMonth();
    }
}
