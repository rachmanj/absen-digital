<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\Office;
use App\Models\Shift;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            SiteSeeder::class,
            MatrixRuleSeeder::class,
            SiteDaytypeCodeSeeder::class,
            HolidayCalendarSeeder::class,
        ]);

        $office = Office::query()->create([
            'name' => 'Kantor Pusat',
            'address' => 'Jakarta',
            'latitude' => -6.2000000,
            'longitude' => 106.8166660,
            'radius_meters' => 150,
            'timezone' => 'Asia/Jakarta',
            'site_code' => 'HO',
            'qr_secret' => Str::random(40),
            'qr_nonce' => Str::random(16),
            'is_active' => true,
        ]);

        $morning = Shift::query()->create([
            'name' => 'Pagi',
            'start_time' => '08:00:00',
            'end_time' => '17:00:00',
            'late_tolerance_minutes' => 10,
            'work_days' => [1, 2, 3, 4, 5],
        ]);

        Shift::query()->create([
            'name' => 'Malam',
            'start_time' => '22:00:00',
            'end_time' => '06:00:00',
            'late_tolerance_minutes' => 10,
            'work_days' => [1, 2, 3, 4, 5],
        ]);

        User::factory()->create([
            'name' => 'Admin Absen',
            'email' => 'admin@absen.test',
            'password' => 'password',
            'role' => Role::Admin,
            'is_active' => true,
        ]);

        User::factory()->create([
            'name' => 'Budi Santoso',
            'email' => 'budi@absen.test',
            'password' => 'password',
            'role' => Role::Employee,
            'employee_code' => 'EMP001',
            'phone' => '081234567890',
            'office_id' => $office->id,
            'shift_id' => $morning->id,
            'is_active' => true,
        ]);
    }
}
