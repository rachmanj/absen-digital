<?php

namespace App\Livewire\Admin;

use App\Models\Setting;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Pengaturan')]
class Settings extends Component
{
    public bool $allowReattendance = false;

    public function mount(): void
    {
        $this->allowReattendance = Setting::enabled(Setting::ALLOW_REATTENDANCE);
    }

    public function updatedAllowReattendance(bool $enabled): void
    {
        Setting::putBool(Setting::ALLOW_REATTENDANCE, $enabled);
    }

    public function render()
    {
        return view('livewire.admin.settings');
    }
}
