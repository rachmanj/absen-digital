<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Support\AdminScope;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttendancePhotoController extends Controller
{
    public function __invoke(Attendance $attendance, string $type): StreamedResponse
    {
        $viewer = auth()->user();
        $scope = AdminScope::for($viewer);
        abort_unless($viewer && $scope->canAccessEmployee($attendance->user), 403);

        $path = match ($type) {
            'check-in' => $attendance->check_in_photo,
            'check-out' => $attendance->check_out_photo,
            default => null,
        };

        abort_unless(is_string($path) && $path !== '' && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, basename($path), [
            'Content-Type' => 'image/jpeg',
            'Cache-Control' => 'private, max-age=0, no-store',
        ]);
    }
}
