<?php

namespace Tests\Feature;

use Tests\TestCase;

class LoginAppearanceTest extends TestCase
{
    public function test_login_page_uses_accountingone_style_shell(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('absen-login-page', false)
            ->assertSee('absen-login-card', false)
            ->assertSee('Absen', false)
            ->assertSee('Digital', false)
            ->assertSee('Masuk', false)
            ->assertSee('absen-login', false);
    }

    public function test_login_page_still_has_password_toggle(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk();

        $this->assertSame(1, substr_count($response->getContent(), 'Toggle password visibility'));
    }
}
