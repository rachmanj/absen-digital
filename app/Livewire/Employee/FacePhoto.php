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
            $faces->submit(auth()->user(), $photo, $descriptor);
            $this->successMessage = 'Foto dikirim. Menunggu persetujuan admin sebelum dipakai sebagai acuan.';
        } catch (AttendanceException $exception) {
            $this->errorMessage = $exception->getMessage();
        }
    }

    public function render()
    {
        $user = auth()->user();

        return view('livewire.employee.face-photo', [
            'hasPhoto' => filled($user->face_photo),
            'hasPending' => filled($user->face_photo_pending),
        ]);
    }
}
