<?php

namespace Tests\Feature;

use PHPUnit\Framework\TestCase;

/**
 * Guardia de arranque: la configuración de middleware no puede llamar a
 * config() porque el contenedor todavía no tiene registrado ese servicio
 * cuando se ejecuta el callback de withMiddleware() en producción.
 */
class BootstrapArranqueTest extends TestCase
{
    public function test_bootstrap_no_llama_a_config_en_la_configuracion_de_middleware(): void
    {
        $bootstrap = file_get_contents(__DIR__.'/../../bootstrap/app.php');

        $this->assertStringNotContainsString(
            "at: config(",
            $bootstrap,
            'bootstrap/app.php no debe resolver config() dentro de withMiddleware(): provoca "Target class [config] does not exist".'
        );

        $this->assertStringContainsString(
            'trustProxies(',
            $bootstrap,
            'La política de proxies confiables debe seguir declarada.'
        );
    }
}
