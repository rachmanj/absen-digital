<?php

namespace App\Livewire\Employee;

use App\Exceptions\AttendanceException;
use App\Services\FaceMatchService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.employee')]
#[Title('Foto wajah')]
class FacePhoto extends Component
{
    public string $errorMessage = '';

    public string $successMessage = '';

    public function save(string $photo, array $descriptor, FaceMatchService $faces): void
    {
        $this->errorMessage = '';
        $this->successMessage = '';

        try {
            $faces->enroll(auth()->user(), $photo, $descriptor);
            $this->successMessage = 'Foto wajah tersimpan. Selfie absen berikutnya dibandingkan dengan foto ini.';
        } catch (AttendanceException $exception) {
            $this->errorMessage = $exception->getMessage();
        }
    }

    public function render()
    {
        return view('livewire.employee.face-photo', [
            'hasPhoto' => filled(auth()->user()->face_photo),
        ]);
    }
}
