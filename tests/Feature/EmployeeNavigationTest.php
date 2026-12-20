<?php

use App\Models\User;

function employeeTabbarHtml(string $html): string
{
    preg_match('/<nav class="absen-tabbar"[^>]*>(.*?)<\/nav>/s', $html, $matches);

    return $matches[1] ?? '';
}

it('renders exactly three absen-tab links and no settings link in the tab bar', function () {
    $user = User::factory()->employee()->create();

    $response = $this->actingAs($user)->get(route('attendance.check-in'))->assertOk();

    $nav = employeeTabbarHtml($response->getContent());

    expect(substr_count($nav, '<a '))->toBe(3)
        ->and(substr_count($nav, 'absen-tab'))->toBe(3)
        ->and($nav)->not->toContain(route('settings.password'))
        ->and($nav)->not->toContain('Sandi');
});

it('links Ganti Password to the settings password route', function () {
    $user = User::factory()->employee()->create();

    $this->actingAs($user)
        ->get(route('attendance.check-in'))
        ->assertOk()
        ->assertSee('href="'.route('settings.password').'"', false)
        ->assertSee('Ganti Password');
});

it('shows a Keluar button in the profile menu and no Sandi tab', function () {
    $user = User::factory()->employee()->create();

    $response = $this->actingAs($user)->get(route('attendance.check-in'))->assertOk();

    expect(employeeTabbarHtml($response->getContent()))->not->toContain('Sandi');

    $response
        ->assertSee('Keluar')
        ->assertSee('action="'.route('logout').'"', false);
});

it('renders the employee change password page inside the employee layout', function () {
    $user = User::factory()->employee()->create();

    $response = $this->actingAs($user)->get(route('settings.password'))->assertOk();

    $nav = employeeTabbarHtml($response->getContent());

    expect(substr_count($nav, '<a '))->toBe(3)
        ->and(substr_count($nav, 'absen-tab'))->toBe(3);

    $response
        ->assertSee('Sandi saat ini')
        ->assertDontSee('Profil')
        ->assertDontSee('Tampilan');
});

it('renders the admin change password page with the settings navlist', function () {
    $user = User::factory()->admin()->create();

    $response = $this->actingAs($user)->get(route('settings.password'))->assertOk();

    expect(employeeTabbarHtml($response->getContent()))->toBeEmpty();

    $response
        ->assertSee('Profil')
        ->assertSee('Tampilan')
        ->assertSee('Ganti Password');
});
