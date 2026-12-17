<?php

namespace Database\Factories;

use App\Models\Shift;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Shift>
 */
class ShiftFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'Pagi',
            'start_time' => '08:00:00',
            'end_time' => '17:00:00',
            'late_tolerance_minutes' => 10,
            'work_days' => [1, 2, 3, 4, 5],
        ];
    }

    public function overnight(): static
    {
        return $this->state(fn () => [
            'name' => 'Malam',
            'start_time' => '22:00:00',
            'end_time' => '06:00:00',
        ]);
    }
}
