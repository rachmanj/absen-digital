<?php

namespace App\Livewire\Employee;

use App\Models\Attendance;
use App\Models\AttendanceCode;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.employee')]
#[Title('Riwayat absen')]
class History extends Component
{
    use WithPagination;

    public function render()
    {
        $attendances = Attendance::query()
            ->with(['office', 'shift'])
            ->where('user_id', auth()->id())
            ->orderByDesc('date')
            ->paginate(15);

        $dates = $attendances->pluck('date')->map(fn ($date) => $date->toDateString())->unique()->values();
        $codes = $dates->isEmpty()
            ? collect()
            : AttendanceCode::query()
                ->where('user_id', auth()->id())
                ->where(function ($query) use ($dates) {
                    foreach ($dates as $date) {
                        $query->orWhereDate('work_date', $date);
                    }
                })
                ->get()
                ->keyBy(fn (AttendanceCode $code) => $code->work_date->toDateString());

        return view('livewire.employee.history', [
            'attendances' => $attendances,
            'codes' => $codes,
        ]);
    }
}
