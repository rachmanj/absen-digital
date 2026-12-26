<?php

namespace App\Enums;

enum Role: string
{
    case Admin = 'admin';
    case Employee = 'employee';
    case Kiosk = 'kiosk';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::Employee => 'Karyawan',
            self::Kiosk => 'Petugas QR',
        };
    }
}
