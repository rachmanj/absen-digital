<?php

return [

    /*
    | Jendela waktu QR kiosk. Token jendela saat ini dan satu jendela
    | sebelumnya diterima, jadi screenshot QR yang lama tidak berlaku.
    */
    'qr_window_seconds' => (int) env('ATTENDANCE_QR_WINDOW', 30),

    'gps_accuracy_max_meters' => (int) env('ATTENDANCE_GPS_ACCURACY_MAX', 100),

];
