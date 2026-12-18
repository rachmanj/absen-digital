<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Volt\Volt;
use Tests\TestCase;

class LoginTrimTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_trims_trailing_space_on_email(): void
    {
        $user = User::factory()->create(['password' => Hash::make('rahasia123')]);

        Volt::test('auth.login')
            ->set('email', $user->email.' ')
            ->set('password', 'rahasia123')
            ->call('login')
            ->assertHasNoErrors();

        $this->assertAuthenticated();
    }

    public function test_login_trims_trailing_space_on_password(): void
    {
        $user = User::factory()->create(['password' => Hash::make('rahasia123')]);

        Volt::test('auth.login')
            ->set('email', $user->email)
            ->set('password', "rahasia123\n")
            ->call('login')
            ->assertHasNoErrors();

        $this->assertAuthenticated();
    }

    public function test_login_still_fails_with_wrong_password(): void
    {
        $user = User::factory()->create(['password' => Hash::make('rahasia123')]);

        Volt::test('auth.login')
            ->set('email', $user->email)
            ->set('password', 'salah')
            ->call('login')
            ->assertHasErrors(['email']);

        $this->assertGuest();
    }
}
