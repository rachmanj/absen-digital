<?php

namespace App\Livewire\Admin;

use App\Enums\AttendanceMethod;
use App\Models\Attendance;
use App\Models\AttendanceCode;
use App\Models\MatrixRule;
use App\Models\Office;
use App\Models\User;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app')]
#[Title('Absensi')]
class Attendances extends Component
{
    use WithPagination;

    public string $from = '';

    public string $to = '';

    public string $officeId = '';

    public string $method = '';

    public string $search = '';

    public int $perPage = 15;

    public bool $showOverride = false;

    public ?int $overrideCodeId = null;

    public string $overrideCode = '';

    public string $overrideReason = '';

    public bool $showTrace = false;

    public ?int $traceCodeId = null;

    public function mount(): void
    {
        $this->from = now()->toDateString();
        $this->to = now()->toDateString();
    }

    public function updated(string $property): void
    {
        if ($property === 'perPage') {
            if (! in_array($this->perPage, [15, 25, 50, 100], true)) {
                $this->perPage = 15;
            }
            $this->resetPage();
            $this->setPage(1, 'unattendedPage');
        }

        if (in_array($property, ['from', 'to', 'officeId', 'method', 'search'], true)) {
            $this->resetPage();
            $this->setPage(1, 'unattendedPage');
        }
    }

    public function openOverride(int $userId, string $workDate): void
    {
        User::query()->findOrFail($userId);

        $code = AttendanceCode::forUserDate($userId, $workDate);
        if (! $code->exists) {
            $code->is_overridden = false;
            $code->save();
        }

        $this->overrideCodeId = $code->id;
        $this->overrideCode = (string) ($code->final_code ?? $code->auto_code ?? '');
        $this->overrideReason = (string) ($code->override_reason ?? '');
        $this->showOverride = true;
    }

    public function saveOverride(): void
    {
        $data = $this->validate([
            'overrideCode' => ['required', 'string', Rule::in($this->codeOptions())],
            'overrideReason' => ['required', 'string', 'max:500'],
        ]);

        $code = AttendanceCode::query()->findOrFail($this->overrideCodeId);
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

        $this->showOverride = false;
    }

    public function openTrace(int $codeId): void
    {
        $this->traceCodeId = $codeId;
        $this->showTrace = true;
    }

    public function render()
    {
        $attendances = Attendance::query()
            ->with(['user', 'office', 'shift'])
            ->when($this->from !== '', fn ($query) => $query->whereDate('date', '>=', $this->from))
            ->when($this->to !== '', fn ($query) => $query->whereDate('date', '<=', $this->to))
            ->when($this->officeId !== '', fn ($query) => $query->where('office_id', $this->officeId))
            ->when($this->method !== '', function ($query) {
                $query->where(function ($inner) {
                    $inner->where('check_in_method', $this->method)
                        ->orWhere('check_out_method', $this->method);
                });
            })
            ->when($this->search !== '', function ($query) {
                $term = '%'.$this->search.'%';
                $query->whereHas('user', function ($user) use ($term) {
                    $user->where('name', 'like', $term)
                        ->orWhere('employee_code', 'like', $term);
                });
            })
            ->orderByDesc('date')
            ->orderByDesc('check_in_at')
            ->paginate($this->perPage);

        $userIds = $attendances->pluck('user_id')->unique()->filter()->values();
        $dates = $attendances->pluck('date')->map(fn ($date) => $date->toDateString())->unique()->values();
        $codes = ($userIds->isEmpty() || $dates->isEmpty())
            ? collect()
            : AttendanceCode::query()
                ->with('traces')
                ->whereIn('user_id', $userIds)
                ->where(function ($query) use ($dates) {
                    foreach ($dates as $date) {
                        $query->orWhereDate('work_date', $date);
                    }
                })
                ->get()
                ->keyBy(fn (AttendanceCode $code) => $code->user_id.'|'.$code->work_date->toDateString());

        $unattended = AttendanceCode::query()
            ->with(['user.office', 'traces'])
            ->when($this->from !== '', fn ($query) => $query->whereDate('work_date', '>=', $this->from))
            ->when($this->to !== '', fn ($query) => $query->whereDate('work_date', '<=', $this->to))
            ->when($this->officeId !== '', fn ($query) => $query->whereHas('user', fn ($user) => $user->where('office_id', $this->officeId)))
            ->when($this->search !== '', function ($query) {
                $term = '%'.$this->search.'%';
                $query->whereHas('user', function ($user) use ($term) {
                    $user->where('name', 'like', $term)
                        ->orWhere('employee_code', 'like', $term);
                });
            })
            ->whereDoesntHave('user.attendances', function ($query) {
                $query->whereColumn('attendances.date', 'attendance_codes.work_date');
            })
            ->orderByDesc('work_date')
            ->paginate(10, ['*'], 'unattendedPage');

        return view('livewire.admin.attendances', [
            'attendances' => $attendances,
            'codes' => $codes,
            'unattended' => $unattended,
            'traceCode' => $this->traceCodeId
                ? AttendanceCode::query()->with(['traces', 'user'])->find($this->traceCodeId)
                : null,
            'offices' => Office::query()->orderBy('name')->get(),
            'methods' => AttendanceMethod::cases(),
            'codeOptions' => $this->codeOptions(),
        ]);
    }

    /**
     * @return list<string>
     */
    private function codeOptions(): array
    {
        return MatrixRule::query()
            ->whereNotNull('code')
            ->distinct()
            ->pluck('code')
            ->merge(['1901', '1902', '1903', '1904', '1905', '1906'])
            ->merge(
                AttendanceCode::query()
                    ->whereNotNull('final_code')
                    ->distinct()
                    ->pluck('final_code')
            )
            ->filter(fn ($code) => filled($code))
            ->unique()
            ->sort()
            ->values()
            ->all();
    }
}
