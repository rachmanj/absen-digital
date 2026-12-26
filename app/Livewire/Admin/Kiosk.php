<?php

namespace App\Livewire\Admin;

use App\Models\Office;
use App\Services\QrTokenService;
use App\Support\AdminScope;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

#[Layout('components.layouts.kiosk')]
#[Title('Kiosk QR')]
class Kiosk extends Component
{
    public Office $office;

    public function mount(Office $office): void
    {
        $user = auth()->user();

        if ($user->isKiosk()) {
            abort_unless($user->office_id === $office->id, 403);
        } else {
            abort_unless(AdminScope::for($user)->canAccessOffice($office->id), 403);
        }

        abort_unless($office->is_active, 404);

        $this->office = $office;
    }

    public function render()
    {
        $payload = app(QrTokenService::class)->payload($this->office);

        return view('livewire.admin.kiosk', [
            'qr' => QrCode::size(420)->margin(1)->generate($payload),
            'windowSeconds' => (int) config('attendance.qr_window_seconds'),
        ]);
    }
}
