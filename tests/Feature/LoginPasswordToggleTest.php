<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginPasswordToggleTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_has_password_visibility_toggle(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Toggle password visibility', false);
    }

    public function test_change_password_page_has_password_visibility_toggle(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        $response = $this->get(route('settings.password'))
            ->assertOk();

        $this->assertSame(3, substr_count($response->getContent(), 'Toggle password visibility'));
    }
}
