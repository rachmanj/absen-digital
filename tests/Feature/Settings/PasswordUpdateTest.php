<?php

namespace Tests\Feature\Settings;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Volt\Volt;
use Tests\TestCase;

class PasswordUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_password_can_be_updated(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('password'),
        ]);

        $this->actingAs($user);

        $response = Volt::test('settings.password')
            ->set('current_password', 'password')
            ->set('password', 'new-password')
            ->set('password_confirmation', 'new-password')
            ->call('updatePassword');

        $response->assertHasNoErrors();

        $this->assertTrue(Hash::check('new-password', $user->refresh()->password));
    }

    public function test_correct_password_must_be_provided_to_update_password(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('password'),
        ]);

        $this->actingAs($user);

        $response = Volt::test('settings.password')
            ->set('current_password', 'wrong-password')
            ->set('password', 'new-password')
            ->set('password_confirmation', 'new-password')
            ->call('updatePassword');

        $response->assertHasErrors(['current_password']);
    }

    public function test_employee_can_open_change_password_page_from_employee_layout(): void
    {
        $user = User::factory()->employee()->create();

        $this->actingAs($user);

        $this->get(route('settings.password'))
            ->assertOk()
            ->assertSee('Sandi baru')
            ->assertSee('Ganti sandi');
    }

    public function test_employee_layout_contains_password_link(): void
    {
        $user = User::factory()->employee()->create();

        $this->actingAs($user);

        $this->get(route('attendance.history'))
            ->assertOk()
            ->assertSee(route('settings.password'));
    }
}
