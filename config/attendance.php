<?php

return [

    /*
    | Jendela waktu QR kiosk dalam detik. Hanya token dari jendela saat ini
    | yang diterima, sehingga screenshot QR yang lama tidak berlaku. Bila
    | ATTENDANCE_QR_ACCEPT_PREVIOUS diaktifkan, satu jendela sebelumnya juga
    | diterima.
    */
    'qr_window_seconds' => (int) env('ATTENDANCE_QR_WINDOW', 30),

    /*
    | Izinkan token QR dari satu jendela sebelumnya (mis. untuk toleransi
    | jeda pemindaian). Default false agar QR tidak bisa di-share.
    */
    'qr_accept_previous_window' => (bool) env('ATTENDANCE_QR_ACCEPT_PREVIOUS', false),

    'gps_accuracy_max_meters' => (int) env('ATTENDANCE_GPS_ACCURACY_MAX', 100),

    /*
    | Ambang kecocokan wajah (0..100) agar absen selfie diterima untuk
    | karyawan yang sudah punya foto acuan.
    */
    'face_min_confidence' => (int) env('ATTENDANCE_FACE_MIN_CONFIDENCE', 60),

    /*
    | Wajibkan wajah terukur dan cocok saat karyawan sudah punya foto acuan.
    */
    'face_required_when_enrolled' => (bool) env('ATTENDANCE_FACE_REQUIRED', true),

];
