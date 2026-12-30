<?php

namespace App\Console\Commands;

use App\Models\Attendance;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class PurgeAttendancePhotos extends Command
{
    protected $signature = 'attendance:purge-photos
        {--days= : Jumlah hari retensi (default dari config)}
        {--dry-run : Hitung saja, tanpa menghapus}';

    protected $description = 'Hapus foto selfie absensi yang lebih tua dari masa retensi.';

    public function handle(): int
    {
        $days = max(1, (int) ($this->option('days') ?: config('presensi.attendance_photo_retention_days', 7)));
        $dryRun = (bool) $this->option('dry-run');
        $cutoff = Carbon::today()->subDays($days);

        $processed = 0;
        $deleted = 0;
        $failed = 0;

        Attendance::query()
            ->whereDate('date', '<=', $cutoff->toDateString())
            ->where(fn ($query) => $query->whereNotNull('check_in_photo')->orWhereNotNull('check_out_photo'))
            ->chunkById(200, function ($attendances) use ($dryRun, &$processed, &$deleted, &$failed) {
                foreach ($attendances as $attendance) {
                    $changed = false;
                    $disk = Storage::disk('local');

                    foreach (['check_in_photo' => 'check_in_photo_purged_at', 'check_out_photo' => 'check_out_photo_purged_at'] as $column => $purgedColumn) {
                        $path = $attendance->{$column};

                        if (! is_string($path) || $path === '' || ! str_starts_with($path, 'attendance/')) {
                            continue;
                        }

                        if ($dryRun) {
                            $disk->exists($path) ? $deleted++ : $failed++;

                            continue;
                        }

                        if ($disk->exists($path)) {
                            $disk->delete($path);
                            $deleted++;
                        } else {
                            $failed++;
                        }

                        $attendance->{$column} = null;
                        $attendance->{$purgedColumn} = now();
                        $changed = true;
                    }

                    if (! $dryRun && $changed) {
                        $attendance->save();
                    }

                    $processed++;
                }
            });

        $suffix = $dryRun ? ' (dry-run)' : '';

        $this->info(sprintf(
            'Retensi %d hari (≤ %s): %d absensi diproses, %d berkas dihapus, %d gagal/berkas hilang.%s',
            $days,
            $cutoff->toDateString(),
            $processed,
            $deleted,
            $failed,
            $suffix,
        ));

        return self::SUCCESS;
    }
}
