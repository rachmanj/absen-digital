<?php

namespace App\Livewire\Admin;

use App\Enums\Role;
use App\Exceptions\AttendanceException;
use App\Models\Shift;
use App\Models\User;
use App\Services\FaceMatchService;
use App\Support\AdminScope;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app')]
#[Title('Karyawan')]
class Employees extends Component
{
    use WithPagination;

    public bool $showForm = false;

    public ?int $editingId = null;

    public string $name = '';

    public string $email = '';

    public string $password = '';

    public string $employee_code = '';

    public string $phone = '';

    public string $office_id = '';

    public string $shift_id = '';

    public bool $is_active = true;

    public string $role = 'employee';

    public string $faceMessage = '';

    public function create(): void
    {
        $this->resetForm();
        $scope = $this->scope();

        if (! $scope->isGlobal()) {
            $this->office_id = (string) $scope->officeId();
        }

        $this->showForm = true;
    }

    public function edit(int $userId): void
    {
        $user = $this->employeesQuery(includeKiosk: true)->findOrFail($userId);
        $this->editingId = $user->id;
        $this->name = $user->name;
        $this->email = $user->email;
        $this->password = '';
        $this->employee_code = (string) $user->employee_code;
        $this->phone = (string) $user->phone;
        $this->office_id = (string) $user->office_id;
        $this->shift_id = (string) $user->shift_id;
        $this->is_active = $user->is_active;
        $this->role = $user->role->value;
        $this->showForm = true;
    }

    public function save(): void
    {
        $scope = $this->scope();

        $officeRule = $scope->isGlobal()
            ? ['required', 'exists:offices,id']
            : ['required', 'in:'.$scope->officeId()];

        $existing = $this->editingId
            ? $this->employeesQuery(includeKiosk: true)->findOrFail($this->editingId)
            : null;

        $isKiosk = $existing
            ? $existing->role === Role::Kiosk
            : $this->role === Role::Kiosk->value;

        $employeeCodeRules = $isKiosk
            ? ['nullable', 'string', 'max:50']
            : ['required', 'string', 'max:50'];

        if (filled($this->employee_code)) {
            $employeeCodeRules[] = Rule::unique('users', 'employee_code')->ignore($this->editingId);
        }

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->editingId)],
            'employee_code' => $employeeCodeRules,
            'phone' => ['nullable', 'string', 'max:30'],
            'office_id' => $officeRule,
            'shift_id' => $isKiosk ? ['nullable', 'exists:shifts,id'] : ['required', 'exists:shifts,id'],
            'is_active' => ['boolean'],
            'password' => [$this->editingId ? 'nullable' : 'required', 'string', 'min:8'],
        ];

        if (! $this->editingId) {
            $rules['role'] = ['required', Rule::in([Role::Employee->value, Role::Kiosk->value])];
        }

        $data = $this->validate($rules);

        $payload = [
            'name' => $data['name'],
            'email' => $data['email'],
            'employee_code' => $isKiosk ? ($data['employee_code'] ?: null) : $data['employee_code'],
            'phone' => $data['phone'] ?: null,
            'office_id' => $scope->isGlobal() ? $data['office_id'] : $scope->officeId(),
            'shift_id' => $isKiosk ? ($data['shift_id'] ?: null) : $data['shift_id'],
            'is_active' => $data['is_active'],
            'role' => $existing ? $existing->role : Role::from($data['role']),
        ];

        if ($data['password']) {
            $payload['password'] = $data['password'];
        }

        if ($existing) {
            $existing->update($payload);
        } else {
            User::query()->create([
                ...$payload,
                'email_verified_at' => now(),
            ]);
        }

        $this->showForm = false;
        $this->resetForm();
    }

    public function approveFace(int $userId, FaceMatchService $faces): void
    {
        $this->reviewFace($userId, fn (User $user) => $faces->approve($user));
    }

    public function rejectFace(int $userId, FaceMatchService $faces): void
    {
        $this->reviewFace($userId, fn (User $user) => $faces->reject($user));
    }

    public function render()
    {
        $scope = $this->scope();

        return view('livewire.admin.employees', [
            'employees' => $this->employeesQuery(includeKiosk: true)->with(['office', 'shift'])->orderBy('name')->paginate(10),
            'offices' => $scope->officeQuery()->orderBy('name')->get(),
            'shifts' => Shift::query()->orderBy('name')->get(),
            'scopeMessage' => $scope->scopeMessage(),
            'readOnlyOffice' => ! $scope->isGlobal(),
        ]);
    }

    private function reviewFace(int $userId, callable $review): void
    {
        $this->faceMessage = '';

        try {
            $review($this->employeesQuery()->findOrFail($userId));
        } catch (AttendanceException $exception) {
            $this->faceMessage = $exception->getMessage();
        }
    }

    private function employeesQuery(bool $includeKiosk = false)
    {
        return $this->scope()->employeeQuery($includeKiosk);
    }

    private function scope(): AdminScope
    {
        return AdminScope::for(auth()->user());
    }

    private function resetForm(): void
    {
        $this->editingId = null;
        $this->name = '';
        $this->email = '';
        $this->password = '';
        $this->employee_code = '';
        $this->phone = '';
        $this->office_id = '';
        $this->shift_id = '';
        $this->is_active = true;
        $this->role = 'employee';
        $this->resetValidation();
    }
}
