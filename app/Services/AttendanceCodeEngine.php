<?php

namespace App\Services;

use App\Exceptions\MatrixRuleNotFoundException;
use App\Models\Attendance;
use App\Models\AttendanceCode;
use App\Models\HeroEmployeeCache;
use App\Models\Office;
use App\Models\Site;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Throwable;

class AttendanceCodeEngine
{
    private const LEAVE_CODES = [
        'annual_leave' => '1901',
        'paid_permission' => '1902',
        'unpaid_permission' => '1903',
        'sick_paid' => '1904',
        'sick_unpaid' => '1905',
        'absent' => '1906',
        'cuti' => '1901',
        'izin' => '1902',
        'sakit' => '1904',
        'mangkir' => '1906',
    ];

    private const OVERTIME_CODES = ['HOS2', 'HOA2'];

    public function __construct(
        private DayTypeService $dayTypeService,
        private MatrixResolver $matrixResolver,
        private HeroActivityNormalizer $normalizer,
    ) {}

    public function generateForMonth(User $user, Carbon $month): void
    {
        $start = $month->copy()->startOfMonth()->startOfDay();
        $end = $start->copy()->endOfMonth();

        foreach (CarbonPeriod::create($start, $end) as $date) {
            $this->generateForUserDate($user, $date);
        }
    }

    public function generateForUserDate(User $user, Carbon $date): AttendanceCode
    {
        $user->loadMissing('office');
        $date = $date->copy()->startOfDay();

        $homeSite = $this->resolveHomeSite($user);
        $activity = $this->activityFor($user);
        $presence = $this->presenceFor($user, $date);
        $lotVisitSite = $this->resolveVisitSite($date, $activity);
        $dayType = $this->dayTypeService->classify($date, $homeSite ?? ($user->office?->site_code ?: 'HO'));

        $attendanceOffice = $this->attendanceOfficeFor($user, $date);
        $officeSite = $attendanceOffice?->site_code;
        $effectiveVisitSite = $lotVisitSite;
        $visitFromAttendance = false;

        if ($officeSite && $homeSite !== null && $officeSite !== $homeSite) {
            $effectiveVisitSite = $officeSite;
            $visitFromAttendance = true;
        }

        $needsReview = $visitFromAttendance && $lotVisitSite === null;

        $code = AttendanceCode::forUserDate($user->id, $date->toDateString());

        if ($code->exists && $code->is_overridden) {
            return $code;
        }

        $code->fill([
            'home_site_code' => $homeSite,
            'visit_site_code' => $effectiveVisitSite,
            'day_type' => $dayType,
            'overtime_hours' => null,
            'needs_review' => $needsReview,
            'review_reason' => $needsReview ? "Absen di kantor lain ({$officeSite}) tanpa LOT approved" : null,
        ]);
        $code->save();
        $code->traces()->delete();

        $leave = $this->resolveLeave($date, $activity);
        if ($leave) {
            $this->trace($code, 'leave.'.$leave['code'], $leave['explanation'], $leave['inputs']);
            $this->saveCode($code, $leave['code']);

            return $code->refresh();
        }

        $hasPresence = $presence['check_in'] !== null;

        if ($this->dayTypeService->isWeekendOrHoliday($dayType) && ! $hasPresence) {
            $overtime = $this->resolveOvertimeUpgrade($activity, $date, $homeSite, $lotVisitSite);
            if ($overtime['code']) {
                $this->trace($code, 'overtime.'.$overtime['code'], $overtime['explanation'], $overtime['inputs']);
                $this->saveCode($code, $overtime['code']);
                $this->applyOvertimeHours($code, $presence, $homeSite ?? '', $activity, $date);

                return $code->refresh();
            }

            $this->trace($code, 'daytype.'.$dayType, "Hari non-kerja ({$dayType}) tanpa lembur", [
                'day_type' => $dayType,
            ]);
            $this->saveCode($code, null);

            return $code->refresh();
        }

        if (! $hasPresence) {
            $this->trace($code, 'presence.absent', 'Tidak ada absen masuk — dikosongkan untuk ditinjau HR', [
                'nik' => $user->employee_code,
                'date' => $date->toDateString(),
            ]);
            $this->saveCode($code, null);

            return $code->refresh();
        }

        if ($homeSite === null) {
            $this->trace($code, 'site.missing', 'Site rumah tidak ditemukan dari HERO maupun kantor karyawan', [
                'employee_code' => $user->employee_code,
                'office_id' => $user->office_id,
            ]);
            $this->saveCode($code, null);

            return $code->refresh();
        }

        try {
            $matrix = $this->matrixResolver->resolve($homeSite, $effectiveVisitSite, $date);
            $baseCode = $matrix['code'];
            $this->trace($code, 'matrix.visit', "Matriks {$homeSite} × ".($effectiveVisitSite ?? $homeSite)." → {$baseCode}", [
                'home_site' => $homeSite,
                'visit_site' => $effectiveVisitSite ?? $homeSite,
                'code' => $baseCode,
                'home_source' => $this->homeSource($user, $homeSite),
            ]);

            if ($visitFromAttendance) {
                $this->trace($code, 'site.visit_attendance', "Absen di kantor lain — kunjungan {$homeSite} × {$officeSite} → {$baseCode}", [
                    'attendance_office_id' => $attendanceOffice?->id,
                    'office_site' => $officeSite,
                    'home_site' => $homeSite,
                    'code' => $baseCode,
                ]);

                if ($lotVisitSite === null) {
                    $this->trace($code, 'visit.no_lot', 'Absen di kantor lain tanpa LOT approved — perlu diperiksa admin', [
                        'attendance_office_id' => $attendanceOffice?->id,
                        'office_site' => $officeSite,
                        'home_site' => $homeSite,
                    ]);
                }
            }
        } catch (MatrixRuleNotFoundException $exception) {
            $this->trace($code, 'matrix.missing', "Tidak ada aturan matriks untuk {$exception->homeSite} × {$exception->visitSite}", [
                'home_site' => $exception->homeSite,
                'visit_site' => $exception->visitSite,
            ]);
            $this->saveCode($code, null);

            return $code->refresh();
        }

        $overtime = $this->resolveOvertimeUpgrade($activity, $date, $homeSite, $lotVisitSite);
        $final = $overtime['code'] ?: $baseCode;

        if ($overtime['code']) {
            $this->trace($code, 'overtime.'.$overtime['code'], $overtime['explanation'], $overtime['inputs']);
        }

        $this->saveCode($code, $final);
        $this->applyOvertimeHours($code, $presence, $homeSite, $activity, $date);

        return $code->refresh();
    }

    public function recordFailure(User $user, Carbon $date, Throwable $exception): void
    {
        $code = AttendanceCode::forUserDate($user->id, $date->copy()->startOfDay()->toDateString());

        if ($code->exists && $code->is_overridden) {
            return;
        }

        $code->auto_code = null;
        $code->final_code = null;
        $code->needs_review = false;
        $code->review_reason = null;
        $code->save();
        $code->traces()->delete();
        $code->traces()->create([
            'rule_key' => 'engine.error',
            'explanation' => 'Penghitungan kode gagal dan dikosongkan.',
            'inputs' => ['message' => $exception->getMessage()],
        ]);
    }

    /**
     * @param  array{check_in: ?Carbon, check_out: ?Carbon}  $presence
     */
    private function applyOvertimeHours(AttendanceCode $code, array $presence, string $homeSite, array $activity, Carbon $date): void
    {
        $value = $code->final_code ?? $code->auto_code;

        if (! in_array($value, self::OVERTIME_CODES, true)) {
            $code->overtime_hours = null;
            $code->save();

            return;
        }

        $code->overtime_hours = $this->calculateOvertimeHours(
            $presence['check_in'],
            $presence['check_out'],
            $homeSite,
            $activity,
            $date,
        );
        $code->save();
    }

    private function calculateOvertimeHours(?Carbon $checkIn, ?Carbon $checkOut, string $homeSite, array $activity, Carbon $date): float
    {
        if (! $checkIn || ! $checkOut) {
            return 0.0;
        }

        foreach ($activity['overtimes'] ?? $activity['overtime'] ?? [] as $ot) {
            $otDate = $ot['date'] ?? $ot['work_date'] ?? null;
            if ($otDate !== $date->toDateString()) {
                continue;
            }

            $otHours = (float) ($ot['hours'] ?? $ot['duration_hours'] ?? 0);
            if ($otHours >= 24 && str_contains(strtoupper($homeSite), 'MESS')) {
                return 0.0;
            }
        }

        $in = $checkIn->copy();
        $out = $checkOut->copy();
        if ($out->lessThan($in)) {
            $out->addDay();
        }

        $workedHours = abs($in->diffInMinutes($out)) / 60;
        if ($workedHours < 7.0) {
            return 0.0;
        }

        return round(max(0, $workedHours - 8.0), 2);
    }

    /**
     * @param  array<string, mixed>  $activity
     * @return ?array{code: string, explanation: string, inputs: array<string, mixed>}
     */
    private function resolveLeave(Carbon $date, array $activity): ?array
    {
        $dateStr = $date->toDateString();

        foreach ($activity['leaves'] ?? [] as $leave) {
            $start = $leave['start_date'] ?? $leave['date_from'] ?? null;
            $end = $leave['end_date'] ?? $leave['date_to'] ?? $start;

            if (! $start || $dateStr < $start || $dateStr > ($end ?? $start)) {
                continue;
            }

            $type = $leave['type_name'] ?? $leave['type'] ?? $leave['leave_type'] ?? 'annual_leave';
            $code = $leave['code']
                ?? self::LEAVE_CODES[$type]
                ?? self::LEAVE_CODES[strtolower((string) $type)]
                ?? '1901';

            return [
                'code' => (string) $code,
                'explanation' => "Cuti ({$type}) dari aktivitas HERO",
                'inputs' => ['leave' => $leave, 'type' => $type],
            ];
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $activity
     * @return array{code: ?string, explanation: string, inputs: array<string, mixed>}
     */
    private function resolveOvertimeUpgrade(array $activity, Carbon $date, ?string $homeSite, ?string $visitSite): array
    {
        $overtimes = $activity['overtimes'] ?? $activity['overtime'] ?? [];

        foreach ($overtimes as $ot) {
            $otDate = $ot['date'] ?? $ot['work_date'] ?? null;
            if ($otDate !== $date->toDateString()) {
                continue;
            }

            $hours = (float) ($ot['hours'] ?? $ot['duration_hours'] ?? 0);
            if ($hours < 7) {
                continue;
            }

            $isVisit = $visitSite && $homeSite && $visitSite !== $homeSite;
            $code = $isVisit ? 'HOA2' : 'HOS2';

            return [
                'code' => $code,
                'explanation' => "Lembur terverifikasi ({$hours} jam) — naik menjadi {$code}",
                'inputs' => ['overtime' => $ot],
            ];
        }

        return ['code' => null, 'explanation' => '', 'inputs' => []];
    }

    /**
     * @param  array<string, mixed>  $activity
     */
    private function resolveVisitSite(Carbon $date, array $activity): ?string
    {
        $dateStr = $date->toDateString();

        foreach ($activity['lots'] ?? [] as $lot) {
            $start = $lot['start_date'] ?? $lot['date'] ?? null;
            $end = $lot['end_date'] ?? $start;

            if ($start && $dateStr >= $start && $dateStr <= ($end ?? $start)) {
                return $lot['site_code'] ?? $lot['destination_site'] ?? $lot['visit_site'] ?? null;
            }
        }

        return null;
    }

    private function attendanceOfficeFor(User $user, Carbon $date): ?Office
    {
        $row = Attendance::query()
            ->where('user_id', $user->id)
            ->whereDate('date', $date->toDateString())
            ->orderBy('check_in_at')
            ->first();

        if (! $row) {
            return null;
        }

        return Office::query()->find($row->office_id);
    }

    private function resolveHomeSite(User $user): ?string
    {
        $cache = $this->cacheFor($user);
        $resolved = Site::resolveCode($cache?->project_code);

        if ($resolved && Site::query()->where('code', $resolved)->exists()) {
            return $resolved;
        }

        $officeSite = $user->office?->site_code;
        if ($officeSite && Site::query()->where('code', $officeSite)->exists()) {
            return $officeSite;
        }

        return null;
    }

    private function homeSource(User $user, string $homeSite): string
    {
        $cache = $this->cacheFor($user);
        $resolved = Site::resolveCode($cache?->project_code);

        if ($resolved === $homeSite && Site::query()->where('code', $resolved)->exists()) {
            return 'hero';
        }

        return 'office';
    }

    private function cacheFor(User $user): ?HeroEmployeeCache
    {
        if ($user->employee_code === null || $user->employee_code === '') {
            return null;
        }

        return HeroEmployeeCache::query()->where('nik', $user->employee_code)->first();
    }

    /**
     * @return array<string, mixed>
     */
    private function activityFor(User $user): array
    {
        $activity = $this->cacheFor($user)?->raw['activity'] ?? [];

        if (! is_array($activity)) {
            return ['leaves' => [], 'lots' => [], 'overtimes' => []];
        }

        return $this->normalizer->normalize($activity);
    }

    /**
     * @return array{check_in: ?Carbon, check_out: ?Carbon}
     */
    private function presenceFor(User $user, Carbon $date): array
    {
        $records = Attendance::query()
            ->where('user_id', $user->id)
            ->whereDate('date', $date->toDateString())
            ->get();

        $checkIn = $records
            ->filter(fn (Attendance $row) => $row->check_in_at !== null)
            ->sortBy(fn (Attendance $row) => $row->check_in_at->getTimestamp())
            ->first();

        $checkOut = $records
            ->filter(fn (Attendance $row) => $row->check_out_at !== null)
            ->sortByDesc(fn (Attendance $row) => $row->check_out_at->getTimestamp())
            ->first();

        return [
            'check_in' => $checkIn?->check_in_at,
            'check_out' => $checkOut?->check_out_at,
        ];
    }

    /**
     * @param  array<string, mixed>  $inputs
     */
    private function trace(AttendanceCode $code, string $ruleKey, string $explanation, array $inputs): void
    {
        $code->traces()->create([
            'rule_key' => $ruleKey,
            'explanation' => $explanation,
            'inputs' => $inputs,
        ]);
    }

    private function saveCode(AttendanceCode $code, ?string $value): void
    {
        $code->auto_code = $value;
        if (! $code->is_overridden) {
            $code->final_code = $value;
        }
        $code->save();
    }
}
