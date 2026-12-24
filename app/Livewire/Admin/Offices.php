<?php

namespace App\Livewire\Admin;

use App\Models\Office;
use App\Models\Site;
use App\Support\AdminScope;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app')]
#[Title('Kantor')]
class Offices extends Component
{
    use WithPagination;

    public bool $showForm = false;

    public ?int $editingId = null;

    public string $name = '';

    public string $address = '';

    public string $latitude = '-6.2000000';

    public string $longitude = '106.8166660';

    public int $radius_meters = 100;

    public string $timezone = 'Asia/Jakarta';

    public string $site_code = '';

    public bool $is_active = true;

    public string $errorMessage = '';

    public function create(): void
    {
        $this->guardWrite();

        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(int $officeId): void
    {
        $office = Office::query()->findOrFail($officeId);
        $this->editingId = $office->id;
        $this->name = $office->name;
        $this->address = (string) $office->address;
        $this->latitude = (string) $office->latitude;
        $this->longitude = (string) $office->longitude;
        $this->radius_meters = $office->radius_meters;
        $this->timezone = $office->timezone ?: 'Asia/Jakarta';
        $this->site_code = (string) $office->site_code;
        $this->is_active = $office->is_active;
        $this->errorMessage = '';
        $this->showForm = true;
    }

    public function save(): void
    {
        $this->guardWrite();

        $data = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:500'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'radius_meters' => ['required', 'integer', 'min:10', 'max:5000'],
            'timezone' => ['required', 'timezone'],
            'site_code' => array_values(array_filter([
                'nullable',
                $this->site_code !== '' ? 'exists:sites,code' : null,
            ])),
            'is_active' => ['boolean'],
        ]);

        $data['site_code'] = $data['site_code'] ?: null;

        if ($this->editingId) {
            Office::query()->findOrFail($this->editingId)->update($data);
        } else {
            Office::query()->create([
                ...$data,
                'qr_secret' => Str::random(40),
                'qr_nonce' => Str::random(16),
            ]);
        }

        $this->showForm = false;
        $this->resetForm();
    }

    public function rotateSecret(int $officeId): void
    {
        $this->guardWrite();

        Office::query()->findOrFail($officeId)->update([
            'qr_secret' => Str::random(40),
        ]);
    }

    public function delete(int $officeId): void
    {
        $this->guardWrite();

        $office = Office::query()->findOrFail($officeId);

        if ($office->users()->exists() || $office->attendances()->exists()) {
            $this->errorMessage = 'Kantor masih dipakai karyawan atau riwayat absen.';

            return;
        }

        $office->delete();
        $this->errorMessage = '';
    }

    public function render()
    {
        $scope = $this->scope();

        return view('livewire.admin.offices', [
            'offices' => $scope->officeQuery()->with('site')->orderBy('name')->paginate(10),
            'sites' => Site::query()->orderBy('code')->get(),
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
        $this->address = '';
        $this->latitude = '-6.2000000';
        $this->longitude = '106.8166660';
        $this->radius_meters = 100;
        $this->timezone = 'Asia/Jakarta';
        $this->site_code = '';
        $this->is_active = true;
        $this->resetValidation();
    }
}
