<?php

namespace App\Livewire\Employee;

use App\Models\Attendance;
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
        return view('livewire.employee.history', [
            'attendances' => Attendance::query()
                ->with(['office', 'shift'])
                ->where('user_id', auth()->id())
                ->orderByDesc('date')
                ->paginate(15),
        ]);
    }
}
