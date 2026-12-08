<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProxyPoliticaEfectivaTest extends TestCase
{
    use RefreshDatabase;

    public function test_proxy_confiable_con_x_forwarded_proto_https_genera_urls_https(): void
    {
        $response = $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])
            ->withHeaders(['X-Forwarded-Proto' => 'https'])
            ->get('/login');

        $response->assertOk();
        $response->assertSee('action="https://localhost/login"', false);
    }

    public function test_proxy_no_confiable_ignora_x_forwarded_proto(): void
    {
        // Con una lista explícita de proxies, una IP no incluida no es de
        // confianza y sus cabeceras X-Forwarded-* se ignoran.
        config(['trustedproxy.proxies' => '127.0.0.1']);

        $response = $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.10'])
            ->withHeaders(['X-Forwarded-Proto' => 'https'])
            ->get('/login');

        $response->assertOk();
        $response->assertSee('action="http://localhost/login"', false);
        $response->assertDontSee('action="https://localhost/login"', false);
    }

    public function test_host_falsificado_no_cambia_el_host_generado(): void
    {
        $response = $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])
            ->withHeaders([
                'X-Forwarded-Proto' => 'https',
                'X-Forwarded-Host' => 'evil.example.com',
            ])
            ->get('/login');

        $response->assertOk();
        $response->assertDontSee('evil.example.com', false);
    }
}
