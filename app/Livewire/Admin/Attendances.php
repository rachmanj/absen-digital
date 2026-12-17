<?php

namespace App\Livewire\Admin;

use App\Enums\AttendanceMethod;
use App\Models\Attendance;
use App\Models\Office;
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

    public function mount(): void
    {
        $this->from = now()->toDateString();
        $this->to = now()->toDateString();
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['from', 'to', 'officeId', 'method', 'search'], true)) {
            $this->resetPage();
        }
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
            ->paginate(15);

        return view('livewire.admin.attendances', [
            'attendances' => $attendances,
            'offices' => Office::query()->orderBy('name')->get(),
            'methods' => AttendanceMethod::cases(),
        ]);
    }
}
