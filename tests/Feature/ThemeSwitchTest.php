<?php

use App\Models\User;

it('shows the theme toggle on the login and absen pages', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertSee('aria-label="Ubah tema"', false);

    $user = User::factory()->employee()->create();

    $this->actingAs($user)
        ->get(route('attendance.check-in'))
        ->assertOk()
        ->assertSee('aria-label="Ubah tema"', false);
});

it('defaults the appearance to light instead of dark', function () {
    $head = file_get_contents(resource_path('views/partials/head.blade.php'));

    expect($head)
        ->toContain("setItem('flux.appearance', 'light')")
        ->not->toContain("setItem('flux.appearance', 'dark')");
});

it('does not hardcode a dark html class in the employee layout', function () {
    $layout = file_get_contents(resource_path('views/components/layouts/employee.blade.php'));

    expect($layout)->not->toContain('class="dark"');
});

it('renders the theme button with x-data on the login and absen pages', function () {
    $pattern = '/<button(?=[^>]*\bx-data\b)(?=[^>]*aria-label="Ubah tema")[^>]*>/';

    $loginHtml = $this->get(route('login'))->assertOk()->getContent();

    expect($loginHtml)->toMatch($pattern);

    $user = User::factory()->employee()->create();

    $absenHtml = $this->actingAs($user)
        ->get(route('attendance.check-in'))
        ->assertOk()
        ->getContent();

    expect($absenHtml)->toMatch($pattern);
});
