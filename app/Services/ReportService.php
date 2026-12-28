<?php

namespace App\Services;

use App\Enums\AttendanceMethod;
use App\Enums\AttendanceStatus;
use App\Enums\Role;
use App\Models\Attendance;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class ReportService
{
    /**
     * @return list<array{name: string, employee_code: ?string, office: ?string, shift: ?string, present: int, late: int, late_minutes: int, early_leave_minutes: int, absent: int, qr: int, selfie: int, fingerprint: int}>
     */
    public function rows(int $year, int $month, ?int $officeId = null): array
    {
        $employees = User::query()
            ->with(['office', 'shift'])
            ->where('role', Role::Employee)
            ->when($officeId, fn ($query) => $query->where('office_id', $officeId))
            ->orderBy('name')
            ->get();

        $start = Carbon::create($year, $month, 1)->startOfDay();
        $end = $start->copy()->endOfMonth()->startOfDay();

        $attendances = Attendance::query()
            ->whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->whereIn('user_id', $employees->pluck('id'))
            ->get()
            ->groupBy('user_id');

        return $employees->map(function (User $user) use ($start, $end, $attendances) {
            $today = now()->setTimezone($user->office?->timezoneName() ?? config('app.timezone'))->startOfDay();
            $until = $this->countUntil($start, $end, $today);

            /** @var Collection<int, Attendance> $records */
            $records = $attendances->get($user->id, collect());
            $workDays = array_map('intval', $user->shift?->work_days ?? []);
            $presentDates = $records
                ->filter(fn (Attendance $attendance) => $attendance->check_in_at !== null)
                ->map(fn (Attendance $attendance) => $attendance->date->toDateString());

            $absent = 0;

            if ($until->gte($start)) {
                for ($day = $start->copy(); $day->lte($until); $day->addDay()) {
                    if (! in_array($day->dayOfWeekIso, $workDays, true)) {
                        continue;
                    }

                    if (! $presentDates->contains($day->toDateString())) {
                        $absent++;
                    }
                }
            }

            return [
                'name' => $user->name,
                'employee_code' => $user->employee_code,
                'office' => $user->office?->name,
                'shift' => $user->shift?->name,
                'present' => $presentDates->unique()->count(),
                'late' => $records->filter(fn (Attendance $attendance) => $attendance->status === AttendanceStatus::Late)->count(),
                'late_minutes' => (int) $records->sum('late_minutes'),
                'early_leave_minutes' => (int) $records->sum('early_leave_minutes'),
                'absent' => $absent,
                'qr' => $records->filter(fn (Attendance $attendance) => $attendance->check_in_method === AttendanceMethod::Qr)->count(),
                'selfie' => $records->filter(fn (Attendance $attendance) => $attendance->check_in_method === AttendanceMethod::Selfie)->count(),
                'fingerprint' => $records->filter(fn (Attendance $attendance) => $attendance->check_in_method === AttendanceMethod::Fingerprint)->count(),
            ];
        })->values()->all();
    }

    /**
     * @return list<list<int|string|null>>
     */
    public function spreadsheetRows(int $year, int $month, ?int $officeId = null): array
    {
        return array_map(fn (array $row) => array_values($row), $this->rows($year, $month, $officeId));
    }

    private function countUntil(Carbon $start, Carbon $end, Carbon $today): Carbon
    {
        if ($start->gt($today)) {
            return $start->copy()->subDay();
        }

        return $today->lt($end) ? $today : $end;
    }
}
