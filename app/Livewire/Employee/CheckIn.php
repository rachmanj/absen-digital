<?php

namespace App\Livewire\Employee;

use App\Enums\AttendanceStatus;
use App\Exceptions\AttendanceException;
use App\Models\Attendance;
use App\Models\Setting;
use App\Services\AttendanceService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.employee')]
#[Title('Absen')]
class CheckIn extends Component
{
    public string $phase = 'choose';

    public string $errorMessage = '';

    public string $successMessage = '';

    public bool $reattending = false;

    public function startAgain(AttendanceService $attendance): void
    {
        $this->errorMessage = '';
        $this->successMessage = '';

        if (! Setting::enabled(Setting::ALLOW_REATTENDANCE)) {
            $this->errorMessage = 'Absen kembali sedang tidak diizinkan.';

            return;
        }

        $record = $attendance->currentAttendance(auth()->user());

        if (! $record?->check_in_at || ! $record->check_out_at) {
            return;
        }

        $this->reattending = true;
        $this->phase = 'choose';
    }

    public function submitQr(string $payload, AttendanceService $attendance): void
    {
        $this->submit(function () use ($payload, $attendance) {
            $user = auth()->user();

            return $this->needsCheckOut($attendance)
                ? $attendance->checkOutWithQr($user, $payload, request())
                : $attendance->checkInWithQr($user, $payload, request());
        });
    }

    public function submitSelfie(float $latitude, float $longitude, float $accuracy, string $photo, string $descriptorJson = '[]', bool $faceMeasured = false, ?AttendanceService $attendance = null, ?int $officeId = null): void
    {
        $attendance ??= app(AttendanceService::class);
        $decoded = json_decode($descriptorJson, true);
        $probe = is_array($decoded) && $decoded !== [] ? $decoded : null;

        $this->submit(function () use ($latitude, $longitude, $accuracy, $photo, $probe, $faceMeasured, $attendance, $officeId) {
            $user = auth()->user();

            return $this->needsCheckOut($attendance)
                ? $attendance->checkOutWithSelfie($user, $latitude, $longitude, $accuracy, $photo, request(), $probe, $faceMeasured)
                : $attendance->checkInWithSelfie($user, $latitude, $longitude, $accuracy, $photo, request(), $probe, $faceMeasured, officeId: $officeId);
        });
    }

    public function selfieOffices(float $latitude, float $longitude, float $accuracy): array
    {
        return app(AttendanceService::class)->officeCandidatesForLocation($latitude, $longitude, $accuracy);
    }

    public function render(AttendanceService $attendance)
    {
        $user = auth()->user()->loadMissing('office', 'shift');
        $record = $attendance->currentAttendance($user);
        $allowReattendance = Setting::enabled(Setting::ALLOW_REATTENDANCE);

        $timezone = $user->office?->timezoneName() ?? config('app.timezone');
        $officeNow = now()->copy()->setTimezone($timezone);

        $history = Attendance::query()
            ->where('user_id', $user->id)
            ->orderByDesc('check_in_at')
            ->limit(2)
            ->get();

        return view('livewire.employee.check-in', [
            'user' => $user,
            'attendance' => $record,
            'placeName' => $record?->office?->name ?? $user->office?->name,
            'action' => $this->actionFor($record, $allowReattendance),
            'allowReattendance' => $allowReattendance,
            'timezone' => $timezone,
            'zoneLabel' => $officeNow->format('T'),
            'officeNow' => $officeNow,
            'history' => $history,
        ]);
    }

    private function submit(callable $callback): void
    {
        $this->errorMessage = '';
        $this->successMessage = '';
        $checkingOut = $this->needsCheckOut(app(AttendanceService::class));

        try {
            /** @var Attendance $attendance */
            $attendance = $callback();
            $this->successMessage = $this->successText($attendance, $checkingOut);
            $this->phase = 'choose';
            $this->reattending = false;
        } catch (AttendanceException $exception) {
            $this->errorMessage = $exception->getMessage();
        }
    }

    private function needsCheckOut(AttendanceService $attendance): bool
    {
        $record = $attendance->currentAttendance(auth()->user());

        return $record?->check_in_at !== null && $record->check_out_at === null;
    }

    private function actionFor(?Attendance $attendance, bool $allowReattendance): string
    {
        if (! $attendance?->check_in_at) {
            return 'in';
        }

        if (! $attendance->check_out_at) {
            return 'out';
        }

        return $allowReattendance ? 'again' : 'done';
    }

    private function successText(Attendance $attendance, bool $checkOut): string
    {
        if ($checkOut) {
            return $attendance->early_leave_minutes > 0
                ? "Absen pulang tercatat. Pulang lebih cepat {$attendance->early_leave_minutes} menit."
                : 'Absen pulang tercatat.';
        }

        if ($attendance->status === AttendanceStatus::Late) {
            return "Absen masuk tercatat. Terlambat {$attendance->late_minutes} menit.";
        }

        return 'Absen masuk tercatat. Tepat waktu.';
    }
}
