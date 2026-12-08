<?php

namespace Tests\Unit;

use App\Http\Controllers\EmocionController;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

/**
 * Validación aislada del motor de estrés de EmocionController.
 *
 * Los métodos del motor son privados a propósito: no forman parte del contrato
 * HTTP. Para poder probarlos sin base de datos se invocan por reflexión, que es
 * la única dependencia que se simula aquí (no hay Eloquent, sesión ni request).
 *
 * La tabla de valores esperados se calculó a mano a partir de las fórmulas del
 * controlador y se contrasta además con una implementación de referencia
 * independiente para todo el rango válido de energía.
 */
class EmocionMotorCalculoTest extends TestCase
{
    private function invocar(string $metodo, array $argumentos): mixed
    {
        $controlador = new EmocionController;
        $reflexion = new ReflectionMethod($controlador, $metodo);

        // Desde PHP 8.1 invoke() alcanza métodos privados sin setAccessible();
        // llamarlo aquí solo añadiría un aviso de deprecación en PHP 8.5.
        return $reflexion->invoke($controlador, ...$argumentos);
    }

    /**
     * Valores calculados a mano con las fórmulas del controlador.
     *
     * @return array<string, array{0: string, 1: int, 2: int}>
     */
    public static function casosDeEstres(): array
    {
        return [
            // Emociones activas: base + energía/5, con tope en 100.
            'ira energía mínima' => ['ira', 1, 85],
            'ira energía media' => ['ira', 50, 95],
            'ira energía máxima' => ['ira', 100, 100],
            'ansioso energía mínima' => ['ansioso', 1, 75],
            'ansioso energía media' => ['ansioso', 50, 85],
            'ansioso energía máxima' => ['ansioso', 100, 95],

            // Emociones pasivas: base + (100 - energía)/3.
            'agotado energía mínima' => ['agotado', 1, 93],
            'agotado energía media' => ['agotado', 50, 77],
            'agotado energía máxima' => ['agotado', 100, 60],
            'tristeza energía mínima' => ['tristeza', 1, 83],
            'tristeza energía media' => ['tristeza', 50, 67],
            'tristeza energía máxima' => ['tristeza', 100, 50],
            'melancolía energía mínima' => ['melancolia', 1, 78],
            'melancolía energía media' => ['melancolia', 50, 62],
            'melancolía energía máxima' => ['melancolia', 100, 45],
            'productivo energía mínima' => ['productivo', 1, 53],
            'productivo energía media' => ['productivo', 50, 37],
            'productivo energía máxima' => ['productivo', 100, 20],
            'relajado energía mínima' => ['relajado', 1, 43],
            'relajado energía media' => ['relajado', 50, 27],
            'relajado energía máxima' => ['relajado', 100, 10],
            'felicidad energía mínima' => ['felicidad', 1, 5],
            'felicidad energía media' => ['felicidad', 50, 15],
            'felicidad energía máxima' => ['felicidad', 100, 25],
            'entusiasta energía mínima' => ['entusiasta', 1, 5],
            'entusiasta energía media' => ['entusiasta', 50, 15],
            'entusiasta energía máxima' => ['entusiasta', 100, 25],
        ];
    }

    #[DataProvider('casosDeEstres')]
    public function test_el_estres_coincide_con_el_calculo_manual(string $emocion, int $energia, int $esperado): void
    {
        $obtenido = (int) $this->invocar('calcularEstresSimulado', [$emocion, $energia]);

        $this->assertSame($esperado, $obtenido);
    }

    /**
     * Implementación de referencia escrita en el test con las dos ramas del
     * modelo. Sirve para comprobar que no hay desviaciones en todo el rango
     * válido (1..100) y en valores fuera de rango que la ruta rechaza.
     */
    private function referenciaEstres(string $emocion, int $energia): int
    {
        $base = match ($emocion) {
            'ira' => 85,
            'ansioso' => 75,
            'agotado' => 60,
            'tristeza' => 50,
            'melancolia' => 45,
            'productivo' => 20,
            'relajado' => 10,
            'felicidad', 'entusiasta' => 5,
            default => 30,
        };

        $activas = ['ira', 'ansioso', 'felicidad', 'entusiasta'];

        $resultado = in_array($emocion, $activas, true)
            ? $base + $energia / 5
            : $base + (100 - $energia) / 3;

        return (int) round(max(0, min(100, $resultado)));
    }

    public function test_el_rango_valido_de_energia_coincide_con_la_referencia(): void
    {
        $emociones = [
            'ira', 'ansioso', 'agotado', 'tristeza', 'melancolia',
            'productivo', 'relajado', 'felicidad', 'entusiasta',
        ];

        foreach ($emociones as $emocion) {
            for ($energia = 1; $energia <= 100; $energia++) {
                $this->assertSame(
                    $this->referenciaEstres($emocion, $energia),
                    (int) $this->invocar('calcularEstresSimulado', [$emocion, $energia]),
                    "Discrepancia para {$emocion} con energía {$energia}."
                );
            }
        }
    }

    /**
     * La ruta valida energía entre 1 y 100, pero la función matemática debe
     * mantenerse dentro de 0..100 incluso si se la llama con un valor que la
     * validación HTTP nunca dejaría pasar. Es una defensa en profundidad.
     */
    public function test_el_estres_siempre_queda_entre_0_y_100(): void
    {
        $emociones = [
            'ira', 'ansioso', 'agotado', 'tristeza', 'melancolia',
            'productivo', 'relajado', 'felicidad', 'entusiasta',
        ];

        foreach ($emociones as $emocion) {
            foreach ([-1000, -1, 0, 1, 50, 100, 101, 1000] as $energia) {
                $estres = $this->invocar('calcularEstresSimulado', [$emocion, $energia]);

                $this->assertGreaterThanOrEqual(
                    0,
                    $estres,
                    "{$emocion} con energía {$energia} produjo un estrés negativo."
                );
                $this->assertLessThanOrEqual(
                    100,
                    $estres,
                    "{$emocion} con energía {$energia} produjo un estrés mayor que 100."
                );
            }
        }
    }

    public function test_el_mismo_estimulo_produce_siempre_el_mismo_estres(): void
    {
        $primero = $this->invocar('calcularEstresSimulado', ['ansioso', 73]);
        $segundo = $this->invocar('calcularEstresSimulado', ['ansioso', 73]);

        $this->assertSame($primero, $segundo);
    }

    /**
     * @return array<string, array{0: string, 1: int, 2: int, 3: string, 4: bool, 5: string}>
     */
    public static function casosDeRecomendacion(): array
    {
        return [
            'burnout tiene prioridad' => ['tristeza', 20, 50, 'General', true, 'Tu energía está al límite'],
            'estrés mayor de 80' => ['ansioso', 50, 90, 'General', false, 'Llevas mucha tensión acumulada'],
            'energía baja y emoción pasiva' => ['tristeza', 20, 30, 'General', false, 'Hoy tu energía está baja'],
            'día en equilibrio' => ['productivo', 50, 30, 'General', false, 'Tu día parece ir en equilibrio'],
        ];
    }

    #[DataProvider('casosDeRecomendacion')]
    public function test_el_prefijo_de_la_recomendacion_respeta_la_prioridad(
        string $emocion,
        int $energia,
        int $estres,
        ?string $contexto,
        bool $burnout,
        string $fragmento
    ): void {
        $recomendacion = $this->invocar(
            'ensamblarRecomendacion',
            [$emocion, $energia, $estres, $contexto, $burnout]
        );

        $this->assertStringStartsWith($fragmento, $recomendacion);
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function nucleosPorEmocion(): array
    {
        return [
            'felicidad' => ['felicidad', 'Disfruta este momento'],
            'entusiasta' => ['entusiasta', 'Tienes mucha energía hoy'],
            'productivo' => ['productivo', 'Estás concentrado y avanzando'],
            'relajado' => ['relajado', 'Estás tranquilo'],
            'tristeza' => ['tristeza', 'Hoy te sientes triste'],
            'melancolia' => ['melancolia', 'momento de reflexión'],
            'agotado' => ['agotado', 'Tu cuerpo pide descanso'],
            'ansioso' => ['ansioso', 'Te sientes con ansiedad'],
            'ira' => ['ira', 'La tensión se está acumulando'],
        ];
    }

    #[DataProvider('nucleosPorEmocion')]
    public function test_cada_emocion_tiene_su_mensaje_propio(string $emocion, string $fragmento): void
    {
        $recomendacion = $this->invocar(
            'ensamblarRecomendacion',
            [$emocion, 50, 20, 'General', false]
        );

        $this->assertStringContainsString($fragmento, $recomendacion);
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function cierresPorContexto(): array
    {
        return [
            'Exámenes' => ['Exámenes', 'no lo que vales'],
            'Proyecto' => ['Proyecto', 'forma parte del proyecto'],
            'Clases' => ['Clases', 'levántate entre clases'],
            'General' => ['General', 'bloques pequeños'],
        ];
    }

    #[DataProvider('cierresPorContexto')]
    public function test_cada_contexto_tiene_su_cierre(string $contexto, string $fragmento): void
    {
        $recomendacion = $this->invocar(
            'ensamblarRecomendacion',
            ['productivo', 50, 20, $contexto, false]
        );

        $this->assertStringContainsString($fragmento, $recomendacion);
    }
}
