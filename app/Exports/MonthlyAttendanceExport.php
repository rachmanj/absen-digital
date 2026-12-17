<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

class MonthlyAttendanceExport implements FromArray, ShouldAutoSize, WithHeadings
{
    /**
     * @param  list<list<int|string|null>>  $rows
     */
    public function __construct(private readonly array $rows) {}

    public function array(): array
    {
        return $this->rows;
    }

    public function headings(): array
    {
        return [
            'Nama',
            'Kode',
            'Kantor',
            'Shift',
            'Hadir',
            'Terlambat',
            'Menit Terlambat',
            'Menit Pulang Cepat',
            'Tidak Hadir',
            'Absen QR',
            'Absen Selfie',
        ];
    }
}
