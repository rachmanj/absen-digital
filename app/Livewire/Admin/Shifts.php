<?php

namespace App\Livewire\Admin;

use App\Models\Shift;
use App\Support\AdminScope;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app')]
#[Title('Shift')]
class Shifts extends Component
{
    use WithPagination;

    public bool $showForm = false;

    public ?int $editingId = null;

    public string $name = '';

    public string $start_time = '08:00';

    public string $end_time = '17:00';

    public int $late_tolerance_minutes = 10;

    /** @var list<int|string> */
    public array $workDays = [1, 2, 3, 4, 5];

    public string $errorMessage = '';

    public function create(): void
    {
        $this->guardWrite();

        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(int $shiftId): void
    {
        $this->guardWrite();

        $shift = Shift::query()->findOrFail($shiftId);
        $this->editingId = $shift->id;
        $this->name = $shift->name;
        $this->start_time = $shift->startsAtLabel();
        $this->end_time = $shift->endsAtLabel();
        $this->late_tolerance_minutes = $shift->late_tolerance_minutes;
        $this->workDays = array_map('intval', $shift->work_days ?? []);
        $this->errorMessage = '';
        $this->showForm = true;
    }

    public function save(): void
    {
        $this->guardWrite();

        $data = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i'],
            'late_tolerance_minutes' => ['required', 'integer', 'min:0', 'max:180'],
            'workDays' => ['required', 'array', 'min:1'],
            'workDays.*' => ['integer', 'between:1,7'],
        ]);

        $payload = [
            'name' => $data['name'],
            'start_time' => $data['start_time'],
            'end_time' => $data['end_time'],
            'late_tolerance_minutes' => $data['late_tolerance_minutes'],
            'work_days' => array_values(array_unique(array_map('intval', $data['workDays']))),
        ];

        if ($this->editingId) {
            Shift::query()->findOrFail($this->editingId)->update($payload);
        } else {
            Shift::query()->create($payload);
        }

        $this->showForm = false;
        $this->resetForm();
    }

    public function delete(int $shiftId): void
    {
        $this->guardWrite();

        $shift = Shift::query()->findOrFail($shiftId);

        if ($shift->users()->exists() || $shift->attendances()->exists()) {
            $this->errorMessage = 'Shift masih dipakai karyawan atau riwayat absen.';

            return;
        }

        $shift->delete();
        $this->errorMessage = '';
    }

    public function render()
    {
        $scope = $this->scope();

        return view('livewire.admin.shifts', [
            'shifts' => Shift::query()->orderBy('name')->paginate(10),
            'dayLabels' => [
                1 => 'Senin',
                2 => 'Selasa',
                3 => 'Rabu',
                4 => 'Kamis',
                5 => 'Jumat',
                6 => 'Sabtu',
                7 => 'Minggu',
            ],
            'readOnly' => ! $scope->isGlobal(),
            'scopeMessage' => $scope->scopeMessage(),
        ]);
    }

    private function scope(): AdminScope
    {
        return AdminScope::for(auth()->user());
    }

    private function guardWrite(): void
    {
        abort_unless($this->scope()->isGlobal(), 403);
    }

    private function resetForm(): void
    {
        $this->editingId = null;
        $this->name = '';
        $this->start_time = '08:00';
        $this->end_time = '17:00';
        $this->late_tolerance_minutes = 10;
        $this->workDays = [1, 2, 3, 4, 5];
        $this->resetValidation();
    }
}
