<?php

namespace Database\Factories;

use App\Enums\Role;
use App\Models\Office;
use App\Models\Shift;
use App\Models\Site;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            'role' => Role::Employee,
            'is_active' => true,
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    public function admin(): static
    {
        return $this->state(fn () => [
            'role' => Role::Admin,
            'employee_code' => null,
            'office_id' => function () {
                Site::query()->firstOrCreate(['code' => 'HO'], ['name' => 'Head Office', 'profile' => 'office', 'base_present_code' => 'HO2']);

                return Office::factory()->create(['site_code' => 'HO'])->id;
            },
            'shift_id' => null,
            'is_active' => true,
        ]);
    }

    public function employee(): static
    {
        return $this->state(fn () => [
            'role' => Role::Employee,
            'employee_code' => fake()->unique()->numerify('EMP###'),
            'office_id' => Office::factory(),
            'shift_id' => Shift::factory(),
            'is_active' => true,
        ]);
    }

    public function kiosk(): static
    {
        return $this->state(fn () => [
            'role' => Role::Kiosk,
            'employee_code' => null,
            'office_id' => Office::factory(),
            'shift_id' => null,
            'is_active' => true,
        ]);
    }
}
