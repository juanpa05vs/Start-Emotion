<?php

namespace Tests\Unit;

use App\Services\RandomForestService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Validación matemática del clasificador de cinco árboles.
 *
 * Se comprueba contra una implementación de referencia escrita en el propio
 * test (mismas reglas, estructura independiente) y contra valores calculados a
 * mano en los casos de frontera. No se valida aquí la calidad clínica del
 * modelo: solo que la inferencia sea determinista, completa y consistente con
 * las reglas implementadas.
 */
class RandomForestServiceMathTest extends TestCase
{
    /**
     * @return array<string, array{0: array<int, int|float>, 1: string, 2: float}>
     */
    public static function vectoresConResultadoEsperado(): array
    {
        return [
            'vector vacío usa los valores por defecto' => [[], 'neutralidad', 83.39],
            'alegría clara' => [[500, 2.0, 20000, 0, 95], 'alegria', 95.2],
            'ansiedad clara' => [[900, 2.0, 60000, 3, 70], 'ansiedad', 87.65],
            'frustración clara' => [[3000, 1.0, 50000, 5, 30], 'frustracion', 94.19],
            'tristeza clara' => [[3000, 0.5, 50000, 0, 90], 'tristeza', 92.96],
            'caso neutro' => [[1500, 1.0, 30000, 2, 60], 'neutralidad', 83.39],

            // Fronteras exactas de cada regla.
            'tapping = 1.8, latencia 999' => [[999, 1.8, 30000, 2, 60], 'neutralidad', 49.69],
            'tapping = 1.8, latencia 1000' => [[1000, 1.8, 30000, 2, 60], 'neutralidad', 49.69],
            'tapping = 0.6' => [[1500, 0.6, 30000, 2, 60], 'neutralidad', 49.69],
            'latencia = 799' => [[799, 1.0, 30000, 2, 79], 'neutralidad', 49.69],
            'latencia = 800' => [[800, 1.0, 30000, 2, 79], 'neutralidad', 83.39],
            'rectificaciones = 1' => [[1500, 1.0, 30000, 1, 80], 'neutralidad', 49.69],
            'rectificaciones = 2' => [[1500, 1.0, 30000, 2, 80], 'neutralidad', 83.39],
            'rectificaciones = 5' => [[1500, 1.0, 30000, 5, 80], 'frustracion', 37.9],
            'score = 80, tiempo = 25000' => [[1500, 1.0, 25000, 2, 80], 'neutralidad', 65.91],
            'score = 40, tiempo = 40000' => [[1500, 1.0, 40000, 2, 40], 'neutralidad', 68.59],
            'tiempo = 45000' => [[1500, 1.0, 45000, 2, 60], 'neutralidad', 77.84],
        ];
    }

    #[DataProvider('vectoresConResultadoEsperado')]
    public function test_la_prediccion_y_la_confianza_coinciden_con_la_tabla(
        array $vector,
        string $prediccionEsperada,
        float $confianzaEsperada
    ): void {
        $resultado = (new RandomForestService)->predecir($vector);

        $this->assertSame($prediccionEsperada, $resultado['prediccion']);
        $this->assertSame($confianzaEsperada, $resultado['confianza']);
    }

    public function test_las_probabilidades_suman_cien_y_la_confianza_es_la_mayor(): void
    {
        $resultado = (new RandomForestService)->predecir([1200, 1.4, 32000, 3, 70]);

        // Las probabilidades se publican redondeadas a 1 decimal y la confianza a
        // 2, así que la suma y la comparación se hacen con la tolerancia del
        // redondeo, no con igualdad exacta.
        $this->assertEqualsWithDelta(100.0, array_sum($resultado['probabilidades']), 0.5);
        $this->assertEqualsWithDelta(
            max($resultado['probabilidades']),
            $resultado['confianza'],
            0.05,
            'La confianza debe ser la probabilidad de la clase predicha.'
        );
        $this->assertEqualsWithDelta(
            $resultado['confianza'],
            $resultado['probabilidades'][$resultado['prediccion']],
            0.05
        );
    }

    public function test_las_cinco_clases_siempre_estan_presentes(): void
    {
        $resultado = (new RandomForestService)->predecir([]);

        $this->assertSame([
            'alegria',
            'tristeza',
            'ansiedad',
            'frustracion',
            'neutralidad',
        ], array_keys($resultado['arboles_votos']));

        // Las probabilidades salen ordenadas de mayor a menor (arsort), a
        // diferencia de los votos, que conservan el orden de las clases. Se
        // compara el conjunto de claves, no su orden.
        $clasesProbabilidades = array_keys($resultado['probabilidades']);
        sort($clasesProbabilidades);

        $this->assertSame([
            'alegria',
            'ansiedad',
            'frustracion',
            'neutralidad',
            'tristeza',
        ], $clasesProbabilidades);
    }

    public function test_el_vector_de_entrada_se_devuelve_tipado(): void
    {
        $resultado = (new RandomForestService)->predecir(['900', '1.5', '25000', '4', '88']);

        $this->assertSame([
            'latencia_ms' => 900.0,
            'tapping_rate' => 1.5,
            'tiempo_ms' => 25000,
            'rectificaciones' => 4,
            'score' => 88,
        ], $resultado['vector_entrada']);
    }

    public function test_el_mismo_vector_produce_siempre_el_mismo_resultado(): void
    {
        $servicio = new RandomForestService;
        $vector = [1450, 1.65, 38000, 3, 72];

        $this->assertSame($servicio->predecir($vector), $servicio->predecir($vector));
    }

    /**
     * Implementación de referencia del ensamble, escrita de forma independiente
     * al servicio. Devuelve la clase y las probabilidades sin ordenar.
     *
     * @return array{clase: string, probabilidades: array<string, float>}
     */
    private function referencia(array $vector): array
    {
        $latencia = (float) ($vector[0] ?? 1200);
        $tapping = (float) ($vector[1] ?? 1.0);
        $tiempo = (int) ($vector[2] ?? 30000);
        $rectificaciones = (int) ($vector[3] ?? 2);
        $score = (int) ($vector[4] ?? 100);

        $votos = array_fill_keys(
            ['alegria', 'tristeza', 'ansiedad', 'frustracion', 'neutralidad'],
            0.0
        );

        // Árbol 1
        if ($tapping >= 1.8) {
            $clase = $latencia < 1000 ? 'ansiedad' : 'frustracion';
            $votos[$clase] += 1.5;
        } elseif ($tapping <= 0.6) {
            $votos['tristeza'] += 1.5;
        } else {
            $votos['neutralidad'] += 1.0;
        }

        // Árbol 2
        if ($latencia < 800) {
            $votos[$score >= 80 ? 'alegria' : 'ansiedad'] += 1.5;
        } elseif ($latencia > 2500) {
            $votos[$rectificaciones >= 4 ? 'frustracion' : 'tristeza'] += 1.5;
        } else {
            $votos['neutralidad'] += 1.0;
        }

        // Árbol 3
        if ($rectificaciones >= 5) {
            $votos['frustracion'] += 2.0;
            $votos['ansiedad'] += 1.0;
        } elseif ($rectificaciones <= 1) {
            $votos[$score >= 80 ? 'alegria' : 'neutralidad'] += 1.5;
        } else {
            $votos['neutralidad'] += 1.0;
        }

        // Árbol 4
        if ($score >= 80 && $tiempo <= 25000) {
            $votos['alegria'] += 2.0;
        } elseif ($score <= 40 && $tiempo >= 40000) {
            $votos['frustracion'] += 1.5;
            $votos['tristeza'] += 1.0;
        } elseif ($tiempo >= 45000) {
            $votos['ansiedad'] += 1.0;
        }

        // Árbol 5
        if ($tapping > 1.2 && $rectificaciones >= 3) {
            $votos['ansiedad'] += 1.8;
        } elseif ($tapping < 0.8 && $latencia > 2000) {
            $votos['tristeza'] += 1.8;
        }

        $probabilidades = [];
        $total = 0.0;

        foreach ($votos as $clase => $peso) {
            $probabilidades[$clase] = exp($peso);
            $total += $probabilidades[$clase];
        }

        foreach ($probabilidades as $clase => $valor) {
            $probabilidades[$clase] = $valor / $total;
        }

        $claseGanadora = array_key_first($probabilidades);
        $mayor = -1.0;

        foreach ($probabilidades as $clase => $valor) {
            if ($valor > $mayor) {
                $mayor = $valor;
                $claseGanadora = $clase;
            }
        }

        return ['clase' => $claseGanadora, 'probabilidades' => $probabilidades];
    }

    /**
     * @return array<string, array{0: array<int, int|float>}>
     */
    public static function vectoresDeBarrido(): array
    {
        $casos = [];

        foreach ([0, 0.6, 0.8, 1.0, 1.2, 1.8, 2.0, 3.0] as $tapping) {
            foreach ([500, 799, 800, 1200, 2500, 2501, 3000] as $latencia) {
                foreach ([0, 1, 2, 4, 5] as $rectificaciones) {
                    $casos["tapping={$tapping} latencia={$latencia} rect={$rectificaciones}"] = [[
                        $latencia,
                        $tapping,
                        30000,
                        $rectificaciones,
                        70,
                    ]];
                }
            }
        }

        return $casos;
    }

    #[DataProvider('vectoresDeBarrido')]
    public function test_el_servicio_coincide_con_la_referencia_en_el_barrido(array $vector): void
    {
        $referencia = $this->referencia($vector);
        $resultado = (new RandomForestService)->predecir($vector);

        $this->assertSame($referencia['clase'], $resultado['prediccion']);

        foreach ($referencia['probabilidades'] as $clase => $probabilidad) {
            $this->assertEqualsWithDelta(
                round($probabilidad * 100, 1),
                $resultado['probabilidades'][$clase],
                0.11,
                "Probabilidad de {$clase} fuera de tolerancia."
            );
        }
    }

    /**
     * Un empate exacto no es un error matemático, pero sí una decisión que debe
     * quedar documentada: gana la primera clase del orden de inserción.
     */
    public function test_el_empate_se_resuelve_de_forma_determinista(): void
    {
        $vector = [1500, 1.0, 30000, 5, 80];

        $primero = (new RandomForestService)->predecir($vector);
        $segundo = (new RandomForestService)->predecir($vector);

        $this->assertSame('frustracion', $primero['prediccion']);
        $this->assertSame(37.9, $primero['confianza']);
        $this->assertSame(37.9, $primero['probabilidades']['neutralidad']);
        $this->assertSame($primero, $segundo);
    }
}
