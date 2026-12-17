<?php

namespace Tests\Feature;

use Tests\TestCase;

class TrustedProxySchemeTest extends TestCase
{
    public function test_livewire_uses_https_scheme_behind_a_trusted_proxy(): void
    {
        $response = $this->withServerVariables([
            'REMOTE_ADDR' => '192.168.32.1',
        ])->withHeaders([
            'X-Forwarded-Proto' => 'https',
            'X-Forwarded-Host' => 'absen.arka-acc.online',
        ])->get('/login');

        $response->assertOk();

        $content = $response->getContent();

        $this->assertMatchesRegularExpression(
            '/data-update-uri="https:\/\/absen\.arka-acc\.online\/livewire-[a-f0-9]{8}\/update"/',
            $content,
            'Livewire update URI should use the https scheme when X-Forwarded-Proto is trusted.'
        );
    }
}
