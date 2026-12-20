<?php

use App\Models\Attendance;
use App\Models\Office;
use App\Models\User;
use Carbon\Carbon;

afterEach(function () {
    Carbon::setTestNow();
});

it('shows the two attendance action buttons', function () {
    $user = User::factory()->employee()->create();

    $this->actingAs($user)
        ->get(route('attendance.check-in'))
        ->assertOk()
        ->assertSee('Selfie + Lokasi')
        ->assertSee('Scan QR Kantor');
});

it('shows the office timezone label', function () {
    $wita = Office::factory()->create(['timezone' => 'Asia/Makassar']);
    $witaUser = User::factory()->employee()->create(['office_id' => $wita->id]);

    $this->actingAs($witaUser)
        ->get(route('attendance.check-in'))
        ->assertOk()
        ->assertSee('WITA');

    $wib = Office::factory()->create(['timezone' => 'Asia/Jakarta']);
    $wibUser = User::factory()->employee()->create(['office_id' => $wib->id]);

    $this->actingAs($wibUser)
        ->get(route('attendance.check-in'))
        ->assertOk()
        ->assertSee('WIB');
});

it('renders the bottom tab bar pointing to real routes', function () {
    $user = User::factory()->employee()->create();

    $this->actingAs($user)
        ->get(route('attendance.check-in'))
        ->assertOk()
        ->assertSee(route('attendance.check-in'))
        ->assertSee(route('attendance.history'))
        ->assertSee(route('attendance.face'))
        ->assertSee(route('settings.password'));
});

it('renders the last attendance history rows', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-18 12:00:00', 'Asia/Makassar'));

    $office = Office::factory()->create(['timezone' => 'Asia/Makassar']);
    $user = User::factory()->employee()->create(['office_id' => $office->id]);

    Attendance::factory()->create([
        'user_id' => $user->id,
        'office_id' => $office->id,
        'shift_id' => $user->shift_id,
        'date' => '2026-12-17',
        'check_in_at' => '2026-12-17 06:55:00',
        'check_out_at' => '2026-12-17 09:05:00',
    ]);

    $this->actingAs($user)
        ->get(route('attendance.check-in'))
        ->assertOk()
        ->assertSee('Masuk 07:55', false)
        ->assertSee('Pulang 10:05', false);
});

it('shows an empty message when there is no history', function () {
    $user = User::factory()->employee()->create();

    $this->actingAs($user)
        ->get(route('attendance.check-in'))
        ->assertOk()
        ->assertSee('Belum ada riwayat. Absen dulu untuk melihat catatan.');
});
