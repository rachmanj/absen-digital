<?php

namespace Database\Factories;

use App\Enums\AttendanceMethod;
use App\Enums\AttendanceStatus;
use App\Models\Attendance;
use App\Models\Office;
use App\Models\Shift;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Attendance>
 */
class AttendanceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->employee(),
            'office_id' => Office::factory(),
            'shift_id' => Shift::factory(),
            'date' => now()->toDateString(),
            'session' => 1,
            'check_in_at' => now(),
            'check_in_method' => AttendanceMethod::Qr,
            'status' => AttendanceStatus::OnTime,
            'late_minutes' => 0,
            'early_leave_minutes' => 0,
        ];
    }
}
