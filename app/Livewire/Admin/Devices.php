<?php

namespace App\Livewire\Admin;

use App\Models\FingerprintDevice;
use App\Support\AdminScope;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app')]
#[Title('Perangkat Sidik Jari')]
class Devices extends Component
{
    use WithPagination;

    public bool $showForm = false;

    public ?int $editingId = null;

    public string $name = '';

    public string $office_id = '';

    public string $serial_no = '';

    public string $notes = '';

    public bool $is_active = true;

    public ?string $issuedToken = null;

    public string $errorMessage = '';

    public function create(): void
    {
        $this->guardWrite();

        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(int $deviceId): void
    {
        $this->guardWrite();

        $device = $this->deviceQuery()->findOrFail($deviceId);
        $this->editingId = $device->id;
        $this->name = $device->name;
        $this->office_id = (string) $device->office_id;
        $this->serial_no = (string) $device->serial_no;
        $this->notes = (string) $device->notes;
        $this->is_active = $device->is_active;
        $this->errorMessage = '';
        $this->showForm = true;
    }

    public function save(): void
    {
        $this->guardWrite();

        $data = $this->validate([
            'name' => ['required', 'string', 'max:100'],
            'office_id' => ['required', 'integer', 'exists:offices,id'],
            'serial_no' => [
                'nullable',
                'string',
                'max:64',
                Rule::unique('fingerprint_devices', 'serial_no')->ignore($this->editingId),
            ],
            'notes' => ['nullable', 'string'],
            'is_active' => ['boolean'],
        ]);

        $data['serial_no'] = $data['serial_no'] ?: null;
        $data['notes'] = $data['notes'] ?: null;

        if ($this->editingId) {
            $this->deviceQuery()->findOrFail($this->editingId)->update($data);
        } else {
            FingerprintDevice::query()->create([
                ...$data,
                'token_hash' => null,
            ]);
        }

        $this->showForm = false;
        $this->resetForm();
    }

    public function toggleActive(int $deviceId): void
    {
        $this->guardWrite();

        $device = $this->deviceQuery()->findOrFail($deviceId);
        $device->update(['is_active' => ! $device->is_active]);
    }

    public function issueToken(int $deviceId): void
    {
        $this->guardWrite();

        $device = $this->deviceQuery()->findOrFail($deviceId);
        $token = FingerprintDevice::issueToken();

        $device->update(['token_hash' => $token['hash']]);

        $this->issuedToken = $token['plain'];
    }

    public function dismissToken(): void
    {
        $this->issuedToken = null;
    }

    public function render()
    {
        $scope = $this->scope();

        return view('livewire.admin.devices', [
            'devices' => $scope->officeQuery()->with('office')->orderBy('name')->paginate(10),
            'offices' => $scope->officeQuery()->orderBy('name')->get(),
            'readOnly' => ! $scope->isGlobal(),
            'scopeMessage' => $scope->scopeMessage(),
        ]);
    }

    private function deviceQuery()
    {
        return FingerprintDevice::query()->whereIn('office_id', $this->scope()->officeQuery()->select('id'));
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
        $this->office_id = '';
        $this->serial_no = '';
        $this->notes = '';
        $this->is_active = true;
        $this->resetValidation();
    }
}
