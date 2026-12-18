<?php

namespace App\Services;

use App\Exceptions\AttendanceException;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;
use Throwable;

class FaceMatchService
{
    public const DIMENSIONS = 128;

    private const MATCH_DISTANCE = 0.6;

    public function submit(User $user, string $photo, array $descriptor): void
    {
        if ($this->hasPending($user)) {
            throw new AttendanceException('Pengajuan foto wajah masih menunggu persetujuan admin.');
        }

        if (! $this->isDescriptor($descriptor)) {
            throw new AttendanceException('Wajah tidak terdeteksi. Unggah foto wajah yang jelas dan menghadap kamera.');
        }

        $path = $this->storePhoto($user, $photo);

        $user->update([
            'face_photo_pending' => $path,
            'face_descriptor_pending' => $this->normalize($descriptor),
            'face_submitted_at' => now(),
        ]);
    }

    public function approve(User $user): void
    {
        if (! $this->hasPending($user) || ! $this->isDescriptor($user->face_descriptor_pending)) {
            throw new AttendanceException('Tidak ada pengajuan foto wajah.');
        }

        $previous = $user->face_photo;
        $approvedPath = $user->face_photo_pending;

        $user->update([
            'face_photo' => $approvedPath,
            'face_descriptor' => $user->face_descriptor_pending,
            'face_photo_pending' => null,
            'face_descriptor_pending' => null,
            'face_submitted_at' => null,
        ]);

        if (is_string($previous) && $previous !== '' && $previous !== $approvedPath) {
            Storage::disk('local')->delete($previous);
        }
    }

    public function reject(User $user): void
    {
        if (! $this->hasPending($user)) {
            throw new AttendanceException('Tidak ada pengajuan foto wajah.');
        }

        $pending = $user->face_photo_pending;

        $user->update([
            'face_photo_pending' => null,
            'face_descriptor_pending' => null,
            'face_submitted_at' => null,
        ]);

        if (is_string($pending) && $pending !== '') {
            Storage::disk('local')->delete($pending);
        }
    }

    public function hasPending(User $user): bool
    {
        return is_string($user->face_photo_pending) && $user->face_photo_pending !== '';
    }

    /**
     * @param  list<float>|null  $reference
     * @param  list<float>|null  $probe
     */
    public function confidence(?array $reference, ?array $probe): ?int
    {
        if (! $this->isDescriptor($reference)) {
            return null;
        }

        if (! $this->isDescriptor($probe)) {
            return 0;
        }

        $sum = 0.0;

        for ($index = 0; $index < self::DIMENSIONS; $index++) {
            $delta = (float) $reference[$index] - (float) $probe[$index];
            $sum += $delta * $delta;
        }

        $distance = sqrt($sum);

        return (int) max(0, min(100, (int) round((1 - ($distance / self::MATCH_DISTANCE)) * 100)));
    }

    /**
     * @param  list<mixed>|null  $descriptor
     */
    public function isDescriptor(?array $descriptor): bool
    {
        if ($descriptor === null || count($descriptor) !== self::DIMENSIONS) {
            return false;
        }

        foreach ($descriptor as $value) {
            if (! is_numeric($value) || ! is_finite((float) $value)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  list<mixed>  $descriptor
     * @return list<float>
     */
    private function normalize(array $descriptor): array
    {
        return array_map(fn (mixed $value): float => round((float) $value, 6), $descriptor);
    }

    private function storePhoto(User $user, string $photo): string
    {
        if (! preg_match('#^data:image/(jpeg|jpg|png|webp);base64,#i', $photo)) {
            throw new AttendanceException('Foto wajah wajib diisi.');
        }

        $encoded = substr($photo, (int) strpos($photo, ',') + 1);
        $binary = base64_decode($encoded, true);

        if ($binary === false || $binary === '') {
            throw new AttendanceException('Foto wajah tidak valid.');
        }

        if (strlen($binary) > 3 * 1024 * 1024) {
            throw new AttendanceException('Ukuran foto terlalu besar.');
        }

        try {
            $image = (new ImageManager(new Driver))->read($binary);
            $image->scaleDown(width: 800);
            $jpeg = (string) $image->toJpeg(75);
        } catch (Throwable) {
            throw new AttendanceException('Foto wajah tidak valid.');
        }

        $path = 'faces/'.$user->id.'/'.Str::uuid().'.jpg';
        Storage::disk('local')->put($path, $jpeg);

        return $path;
    }
}
