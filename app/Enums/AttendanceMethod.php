<?php

namespace App\Enums;

enum AttendanceMethod: string
{
    case Qr = 'qr';
    case Selfie = 'selfie';
    case Fingerprint = 'fingerprint';

    public function label(): string
    {
        return match ($this) {
            self::Qr => 'QR',
            self::Selfie => 'Selfie',
            self::Fingerprint => 'Sidik jari',
        };
    }
}
