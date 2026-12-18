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

    public function enroll(User $user, string $photo, array $descriptor): void
    {
        if (! $this->isDescriptor($descriptor)) {
            throw new AttendanceException('Wajah tidak terdeteksi. Unggah foto wajah yang jelas dan menghadap kamera.');
        }

        $path = $this->storePhoto($user, $photo);
        $previous = $user->face_photo;

        $user->update([
            'face_photo' => $path,
            'face_descriptor' => array_map(fn (mixed $value): float => round((float) $value, 6), $descriptor),
        ]);

        if (is_string($previous) && $previous !== '' && $previous !== $path) {
            Storage::disk('local')->delete($previous);
        }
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
