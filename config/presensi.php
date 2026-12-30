<?php

return [

    /*
    |--------------------------------------------------------------------------
    | HERO project_code → kode site
    |--------------------------------------------------------------------------
    |
    | ARKA HERO kadang memakai kode proyek yang berbeda dari kode site
    | (misalnya Head Office memakai 000H di HERO dan HO di matriks).
    |
    */

    'site_code_aliases' => [
        '000H' => 'HO',
    ],

    /*
    |--------------------------------------------------------------------------
    | Retensi foto selfie absensi
    |--------------------------------------------------------------------------
    |
    | Foto selfie absensi dihapus otomatis setelah jumlah hari ini (dihitung
    | dari tanggal absen), sedangkan data kecocokan wajah tetap disimpan.
    |
    */

    'attendance_photo_retention_days' => (int) env('ATTENDANCE_PHOTO_RETENTION_DAYS', 7),

];
