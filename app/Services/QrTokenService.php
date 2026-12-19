<?php

namespace App\Services;

use App\Models\Office;
use Illuminate\Support\Str;

class QrTokenService
{
    public function payload(Office $office, ?int $timestamp = null): string
    {
        $nonce = (string) $office->qr_nonce;
        $window = $this->window($timestamp ?? now()->getTimestamp());

        return $office->id.'.'.$window.'.'.$nonce.'.'.$this->sign($office, $window, $nonce);
    }

    public function verify(Office $office, string $payload, ?int $timestamp = null): bool
    {
        $parts = explode('.', trim($payload), 4);

        if (count($parts) !== 4) {
            return false;
        }

        [$officeId, $window, $nonce, $token] = $parts;

        if (! ctype_digit($officeId) || ! ctype_digit($window) || $nonce === '') {
            return false;
        }

        if ((int) $officeId !== $office->id || ! hash_equals((string) $office->qr_nonce, $nonce)) {
            return false;
        }

        $window = (int) $window;
        $current = $this->window($timestamp ?? now()->getTimestamp());

        $previousAccepted = $window === $current - 1 && (bool) config('attendance.qr_accept_previous_window');

        if ($window !== $current && ! $previousAccepted) {
            return false;
        }

        return hash_equals($this->sign($office, $window, $nonce), $token);
    }

    public function rotate(Office $office): void
    {
        $office->update([
            'qr_nonce' => Str::random(16),
        ]);
    }

    private function sign(Office $office, int $window, string $nonce): string
    {
        return substr(hash_hmac('sha256', $office->id.'|'.$window.'|'.$nonce, $office->qr_secret), 0, 32);
    }

    private function window(int $timestamp): int
    {
        $seconds = max(1, (int) config('attendance.qr_window_seconds'));

        return intdiv($timestamp, $seconds);
    }
}
