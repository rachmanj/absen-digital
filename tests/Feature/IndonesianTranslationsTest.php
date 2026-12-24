<?php

namespace Tests\Feature;

use App\Livewire\Admin\Offices;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Lang;
use Livewire\Livewire;
use Livewire\Volt\Volt;
use Tests\TestCase;

class IndonesianTranslationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_auth_messages_are_indonesian(): void
    {
        $this->assertSame('Email atau kata sandi salah.', __('auth.failed'));
        $this->assertSame('Kata sandi yang dimasukkan salah.', __('auth.password'));
        $this->assertNotSame('auth.password', __('auth.password'));
    }

    public function test_login_with_wrong_password_shows_indonesian_message(): void
    {
        $user = User::factory()->create(['password' => Hash::make('benar12345')]);

        $component = Volt::test('auth.login')
            ->set('email', $user->email)
            ->set('password', 'salah')
            ->call('login');

        $component->assertHasErrors(['email']);

        $this->assertSame('Email atau kata sandi salah.', $component->errors()->first('email'));
        $this->assertNotSame('auth.failed', $component->errors()->first('email'));
    }

    public function test_validation_messages_are_indonesian(): void
    {
        $admin = User::factory()->admin()->create();

        $component = Livewire::actingAs($admin)
            ->test(Offices::class)
            ->set('name', '')
            ->set('latitude', 'x')
            ->call('save');

        $component->assertHasErrors(['name', 'latitude']);

        $this->assertSame('Nama wajib diisi.', $component->errors()->first('name'));
    }

    public function test_no_missing_translation_keys_for_core_messages(): void
    {
        $keys = [
            'auth.failed',
            'auth.password',
            'auth.throttle',
            'validation.required',
            'validation.email',
            'validation.timezone',
            'validation.current_password',
        ];

        foreach ($keys as $key) {
            $this->assertTrue(Lang::has($key), "Missing translation key: {$key}");
        }
    }
}
