<?php

namespace App\Livewire\Admin;

use App\Exports\AttendanceCodeSheetExport;
use App\Models\AttendanceCode;
use App\Models\HeroEmployeeCache;
use App\Models\User;
use App\Services\AttendanceCodeEngine;
use App\Services\DayTypeService;
use App\Support\AdminScope;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

#[Layout('components.layouts.app')]
#[Title('Rekap Absensi')]
class AttendanceSheet extends Component
{
    use WithPagination;

    /** @var list<string> */
    public const SUMMARY_CODES = ['HO2', 'HOS2', 'HOA2', '1901', '1902', '1903', '1904', '1905', '1906'];

    public string $from = '';

    public string $to = '';

    public string $officeId = '';

    public string $search = '';

    public bool $showCell = false;

    public ?int $selectedUserId = null;

    public string $selectedDate = '';

    public string $overrideCode = '';

    public string $overrideReason = '';

    public string $statusMessage = '';

    public function mount(): void
    {
        $this->from = now()->startOfMonth()->toDateString();
        $this->to = now()->endOfMonth()->toDateString();
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['from', 'to', 'officeId', 'search'], true)) {
            $this->resetPage();
            $this->statusMessage = '';
        }
    }

    public function recompute(AttendanceCodeEngine $engine): void
    {
        [$start, $end] = $this->period();

        $this->employeeQuery()->orderBy('name')->get()->each(function (User $user) use ($engine, $start, $end) {
            foreach ($start->daysUntil($end) as $date) {
                $engine->generateForUserDate($user, $date);
            }
        });

        $this->statusMessage = 'Rekap absensi '.$start->translatedFormat('d M Y').' – '.$end->translatedFormat('d M Y').' diperbarui.';
    }

    public function exportExcel(): BinaryFileResponse
    {
        [$start, $end] = $this->period();
        $employees = $this->employeeQuery()->orderBy('name')->get();
        $positions = HeroEmployeeCache::query()
            ->whereIn('nik', $employees->pluck('employee_code')->filter())
            ->pluck('position', 'nik');
        $codes = AttendanceCode::query()
            ->whereIn('user_id', $employees->pluck('id'))
            ->whereDate('work_date', '>=', $start->toDateString())
            ->whereDate('work_date', '<=', $end->toDateString())
            ->get()
            ->groupBy('user_id')
            ->map(fn ($rows) => $rows->keyBy(fn (AttendanceCode $code) => $code->work_date->toDateString()));

        $dates = iterator_to_array($start->daysUntil($end));
        $headings = ['No', 'Nama', 'NIK', 'Jabatan'];
        foreach ($dates as $date) {
            $headings[] = $date->format('d/m/Y');
        }
        array_push($headings, ...self::SUMMARY_CODES);

        $rows = [];
        foreach ($employees as $index => $employee) {
            $byDate = $codes->get($employee->id);
            $row = [
                $index + 1,
                $employee->name,
                $employee->employee_code,
                $positions->get($employee->employee_code),
            ];
            foreach ($dates as $date) {
                $row[] = $byDate?->get($date->toDateString())?->final_code;
            }
            foreach (self::SUMMARY_CODES as $summaryCode) {
                $count = $byDate?->where('final_code', $summaryCode)->count() ?? 0;
                $row[] = $count > 0 ? $count : null;
            }
            $rows[] = $row;
        }

        return Excel::download(
            new AttendanceCodeSheetExport($headings, $rows),
            sprintf('rekap-absensi-%s-%s.xlsx', $start->toDateString(), $end->toDateString()),
        );
    }

    public function openCell(int $userId, string $date): void
    {
        $this->scope()->employeeQuery()->findOrFail($userId);

        $date = Carbon::parse($date)->toDateString();
        $code = AttendanceCode::forUserDate($userId, $date);

        $this->selectedUserId = $userId;
        $this->selectedDate = $date;
        $this->overrideCode = (string) ($code->final_code ?? $code->auto_code ?? '');
        $this->overrideReason = (string) ($code->override_reason ?? '');
        $this->showCell = true;
        $this->resetValidation();
    }

    public function saveOverride(): void
    {
        $this->scope()->employeeQuery()->findOrFail($this->selectedUserId);

        $data = $this->validate([
            'overrideCode' => ['required', 'string', 'max:20'],
            'overrideReason' => ['required', 'string', 'max:500'],
        ]);

        $code = AttendanceCode::forUserDate($this->selectedUserId, $this->selectedDate);
        if (! $code->exists) {
            $code->day_type = app(DayTypeService::class)->classify(Carbon::parse($this->selectedDate), 'HO');
            $code->save();
        }

        $code->update([
            'final_code' => $data['overrideCode'],
            'is_overridden' => true,
            'override_reason' => $data['overrideReason'],
        ]);
        $code->traces()->create([
            'rule_key' => 'override.admin',
            'explanation' => $data['overrideReason'],
            'inputs' => ['code' => $data['overrideCode'], 'admin_id' => auth()->id()],
        ]);

        $this->showCell = false;
        $this->statusMessage = '';
    }

    public function render(DayTypeService $dayTypes)
    {
        [$start, $end, $rangeLimited] = $this->period();
        $days = [];

        foreach ($start->daysUntil($end) as $date) {
            $days[$date->toDateString()] = [
                'label' => $date->format('j/n'),
                'weekday' => $date->translatedFormat('D'),
                'type' => $dayTypes->classify($date, 'HO'),
            ];
        }

        $employees = $this->employeeQuery()->orderBy('name')->paginate(50);
        $codes = AttendanceCode::query()
            ->whereIn('user_id', $employees->pluck('id'))
            ->whereDate('work_date', '>=', $start->toDateString())
            ->whereDate('work_date', '<=', $end->toDateString())
            ->get()
            ->groupBy('user_id')
            ->map(fn ($rows) => $rows->keyBy(fn (AttendanceCode $code) => $code->work_date->toDateString()));

        $selectedCode = null;
        if ($this->showCell && $this->selectedUserId && $this->selectedDate !== '') {
            $candidate = AttendanceCode::forUserDate($this->selectedUserId, $this->selectedDate);
            $selectedCode = $candidate->exists ? $candidate->load('traces') : null;
        }

        return view('livewire.admin.attendance-sheet', [
            'employees' => $employees,
            'days' => $days,
            'codes' => $codes,
            'offices' => $this->scope()->officeQuery()->orderBy('name')->get(),
            'period' => $start->translatedFormat('d M Y').' – '.$end->translatedFormat('d M Y'),
            'rangeLimited' => $rangeLimited,
            'selectedCode' => $selectedCode,
            'selectedUser' => $this->selectedUserId ? $this->scope()->employeeQuery()->find($this->selectedUserId) : null,
            'positions' => HeroEmployeeCache::query()
                ->whereIn('nik', $employees->pluck('employee_code')->filter())
                ->pluck('position', 'nik'),
            'summaryCodes' => self::SUMMARY_CODES,
            'scopeMessage' => $this->scope()->scopeMessage(),
        ]);
    }

    /**
     * @return array{0: Carbon, 1: Carbon, 2: bool}
     */
    private function period(): array
    {
        $start = $this->safeDate($this->from) ?? now()->startOfMonth();
        $end = $this->safeDate($this->to) ?? now()->endOfMonth();

        if ($end->lt($start)) {
            [$start, $end] = [$end, $start];
        }

        $rangeLimited = $start->diffInDays($end) > 61;
        if ($rangeLimited) {
            $end = $start->copy()->addDays(61);
        }

        return [$start->copy()->startOfDay(), $end->copy()->startOfDay(), $rangeLimited];
    }

    private function safeDate(string $value): ?Carbon
    {
        if ($value === '') {
            return null;
        }

        try {
            return Carbon::parse($value)->startOfDay();
        } catch (\Throwable) {
            return null;
        }
    }

    private function employeeQuery(): Builder
    {
        $scope = $this->scope();

        return $scope->employeeQuery()
            ->where('is_active', true)
            ->when($scope->isGlobal() && $this->officeId !== '', fn (Builder $query) => $query->where('office_id', $this->officeId))
            ->when($this->search !== '', function (Builder $query) {
                $term = '%'.$this->search.'%';
                $query->where(function (Builder $inner) use ($term) {
                    $inner->where('name', 'like', $term)
                        ->orWhere('employee_code', 'like', $term);
                });
            });
    }

    private function scope(): AdminScope
    {
        return AdminScope::for(auth()->user());
    }
}
