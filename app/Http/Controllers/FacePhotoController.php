<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\AdminScope;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FacePhotoController extends Controller
{
    public function __invoke(Request $request, User $user): StreamedResponse
    {
        $viewer = auth()->user();
        $path = $request->query('status') === 'pending' ? $user->face_photo_pending : $user->face_photo;

        abort_unless($viewer && ($viewer->is($user) || AdminScope::for($viewer)->canAccessEmployee($user)), 403);
        abort_unless(is_string($path) && $path !== '' && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, basename($path), [
            'Content-Type' => 'image/jpeg',
            'Cache-Control' => 'private, max-age=0, no-store',
        ]);
    }
}
