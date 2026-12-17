<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Rekap absen {{ $period }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #111; }
        h1 { font-size: 16px; margin-bottom: 8px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #ccc; padding: 4px 6px; text-align: left; }
        th { background: #f3f3f3; }
    </style>
</head>
<body>
    <h1>Rekap absen {{ $period }}</h1>
    <table>
        <thead>
            <tr>
                <th>Nama</th>
                <th>Kode</th>
                <th>Kantor</th>
                <th>Hadir</th>
                <th>Terlambat</th>
                <th>Menit terlambat</th>
                <th>Menit pulang cepat</th>
                <th>Tidak hadir</th>
                <th>QR</th>
                <th>Selfie</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $row)
                <tr>
                    <td>{{ $row['name'] }}</td>
                    <td>{{ $row['employee_code'] }}</td>
                    <td>{{ $row['office'] }}</td>
                    <td>{{ $row['present'] }}</td>
                    <td>{{ $row['late'] }}</td>
                    <td>{{ $row['late_minutes'] }}</td>
                    <td>{{ $row['early_leave_minutes'] }}</td>
                    <td>{{ $row['absent'] }}</td>
                    <td>{{ $row['qr'] }}</td>
                    <td>{{ $row['selfie'] }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="10">Tidak ada data.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
