<?php

namespace App\Livewire\Employee;

use App\Exceptions\AttendanceException;
use App\Services\FaceMatchService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Throwable;

#[Layout('components.layouts.employee')]
#[Title('Foto wajah')]
class FacePhoto extends Component
{
    public string $errorMessage = '';

    public string $successMessage = '';

    public function save(string $photo, string $descriptorJson = '[]', ?FaceMatchService $faces = null): void
    {
        $this->errorMessage = '';
        $this->successMessage = '';

        $faces ??= app(FaceMatchService::class);

        try {
            $descriptor = json_decode($descriptorJson, true);

            if (! is_array($descriptor)) {
                throw new AttendanceException('Data wajah tidak valid. Coba lagi.');
            }

            $faces->submit(auth()->user(), $photo, $descriptor);
            $this->successMessage = 'Foto dikirim. Menunggu persetujuan admin sebelum dipakai sebagai acuan.';
        } catch (AttendanceException $exception) {
            $this->errorMessage = $exception->getMessage();
        } catch (Throwable $exception) {
            report($exception);
            $this->errorMessage = 'Gagal mengunggah foto. Coba foto lebih kecil atau muat ulang halaman.';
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
