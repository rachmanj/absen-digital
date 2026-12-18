<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FacePhotoController extends Controller
{
    public function __invoke(User $user): StreamedResponse
    {
        $viewer = auth()->user();

        abort_unless($viewer && ($viewer->isAdmin() || $viewer->is($user)), 403);
        abort_unless(is_string($user->face_photo) && $user->face_photo !== '' && Storage::disk('local')->exists($user->face_photo), 404);

        return Storage::disk('local')->response($user->face_photo, basename($user->face_photo), [
            'Content-Type' => 'image/jpeg',
            'Cache-Control' => 'private, max-age=0, no-store',
        ]);
    }
}
