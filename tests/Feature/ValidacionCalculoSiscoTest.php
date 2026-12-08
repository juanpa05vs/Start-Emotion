<?php

namespace Tests\Feature;

use App\Models\EvaluacionPsicometrica;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Validación numérica del inventario SISCO.
 *
 * Cada caso declara las respuestas Likert y, por separado, el resultado que se
 * obtuvo al calcularlo a mano con las fórmulas del controlador. Así el test no
 * se limita a comparar la implementación consigo misma: fija el valor esperado.
 *
 * Las fronteras 39/40 y 69/70 son deliberadas: son los puntos donde cambia el
 * baremo (bajo -> moderado -> severo). También se cubre 34/35, la frontera de la
 * regla de alegría.
 *
 * No se valida aquí la validez clínica del instrumento ni de los cortes: solo
 * que la aritmética y la clasificación implementadas son las declaradas.
 */
class ValidacionCalculoSiscoTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{
     *     0: array<string, int>,
     *     1: int, 2: int, 3: int, 4: int, 5: string, 6: string
     * }>
     */
    public static function casosSisco(): array
    {
        return [
            'mínimo de la escala' => [
                self::respuestas(1, 1, 1, 1, 1, 1, 1, 1, 1, 1),
                0, 0, 0, 10, 'bajo', 'neutralidad',
            ],
            'máximo con afrontamiento mínimo' => [
                self::respuestas(5, 5, 5, 5, 5, 5, 5, 5, 1, 1),
                100, 100, 0, 100, 'severo', 'ansiedad',
            ],

            // Frontera bajo/moderado: solo cambia a_comunicacion (2 -> 1).
            'global 39 se queda en bajo' => [
                self::respuestas(1, 1, 1, 1, 4, 3, 3, 4, 2, 2),
                0, 63, 25, 39, 'bajo', 'frustracion',
            ],
            'global 40 pasa a moderado' => [
                self::respuestas(1, 1, 1, 1, 4, 3, 3, 4, 2, 1),
                0, 63, 13, 40, 'moderado', 'frustracion',
            ],

            // Frontera moderado/severo.
            'global 69 se queda en moderado' => [
                self::respuestas(3, 2, 2, 2, 5, 5, 5, 4, 1, 1),
                31, 94, 0, 69, 'moderado', 'frustracion',
            ],
            'global 70 pasa a severo' => [
                self::respuestas(1, 1, 4, 2, 5, 5, 5, 5, 1, 1),
                25, 100, 0, 70, 'severo', 'ansiedad',
            ],
            'global 71 sigue en severo' => [
                self::respuestas(1, 1, 4, 3, 5, 5, 5, 5, 2, 1),
                31, 100, 13, 71, 'severo', 'ansiedad',
            ],

            // Frontera de la regla de alegría: <35 con a_resolucion >= 4.
            'global 34 con afrontamiento alto es alegria' => [
                self::respuestas(1, 1, 1, 1, 4, 3, 3, 4, 4, 4),
                0, 63, 75, 34, 'bajo', 'alegria',
            ],
            'global 35 ya no es alegria' => [
                self::respuestas(1, 1, 1, 1, 4, 3, 4, 3, 4, 3),
                0, 63, 63, 35, 'bajo', 'tristeza',
            ],
        ];
    }

    /**
     * Construye el payload en el orden de las diez preguntas del formulario.
     */
    private static function respuestas(
        int $eSobrecarga,
        int $eEvaluaciones,
        int $eTiempo,
        int $eProfesores,
        int $sFatiga,
        int $sAnsiedad,
        int $sConcentracion,
        int $sFrustracion,
        int $aResolucion,
        int $aComunicacion
    ): array {
        return [
            'e_sobrecarga' => $eSobrecarga,
            'e_evaluaciones' => $eEvaluaciones,
            'e_tiempo' => $eTiempo,
            'e_profesores' => $eProfesores,
            's_fatiga' => $sFatiga,
            's_ansiedad' => $sAnsiedad,
            's_concentracion' => $sConcentracion,
            's_frustracion' => $sFrustracion,
            'a_resolucion' => $aResolucion,
            'a_comunicacion' => $aComunicacion,
        ];
    }

    /**
     * Implementación de referencia independiente, escrita en el test.
     */
    private function referencia(array $r): array
    {
        $normalizar = fn (int $suma, int $minimo, int $maximo): int => (int) round((($suma - $minimo) / ($maximo - $minimo)) * 100);

        $estresores = $normalizar(
            $r['e_sobrecarga'] + $r['e_evaluaciones'] + $r['e_tiempo'] + $r['e_profesores'],
            4,
            20
        );
        $sintomas = $normalizar(
            $r['s_fatiga'] + $r['s_ansiedad'] + $r['s_concentracion'] + $r['s_frustracion'],
            4,
            20
        );
        $afrontamiento = $normalizar($r['a_resolucion'] + $r['a_comunicacion'], 2, 10);

        $global = (int) round(max(0, min(100,
            ($estresores * 0.40) + ($sintomas * 0.50) + ((100 - $afrontamiento) * 0.10)
        )));

        return [$estresores, $sintomas, $afrontamiento, $global];
    }

    #[DataProvider('casosSisco')]
    public function test_las_subescalas_el_global_y_el_baremo_coinciden(
        array $respuestas,
        int $estresoresEsperados,
        int $sintomasEsperados,
        int $afrontamientoEsperado,
        int $globalEsperado,
        string $nivelEsperado,
        string $estadoEsperado
    ): void {
        // 1) La referencia del test reproduce el valor calculado a mano.
        $this->assertSame(
            [$estresoresEsperados, $sintomasEsperados, $afrontamientoEsperado, $globalEsperado],
            $this->referencia($respuestas),
            'La referencia independiente no coincide con el valor calculado a mano.'
        );

        // 2) La implementación real, a través de la ruta HTTP, coincide.
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/evaluacion-psicometrica', $respuestas)
            ->assertRedirect('/dashboard')
            ->assertSessionHasNoErrors();

        $evaluacion = EvaluacionPsicometrica::where('user_id', $user->id)->firstOrFail();

        $this->assertSame($estresoresEsperados, $evaluacion->puntaje_estresores);
        $this->assertSame($sintomasEsperados, $evaluacion->puntaje_sintomas);
        $this->assertSame($afrontamientoEsperado, $evaluacion->puntaje_afrontamiento);
        $this->assertSame($globalEsperado, $evaluacion->puntaje_global);
        $this->assertSame($nivelEsperado, $evaluacion->nivel_estres);
        $this->assertSame($estadoEsperado, $evaluacion->estado_afectivo_predominante);
        $this->assertSame($respuestas, $evaluacion->respuestas_detalle);
    }

    public function test_el_orden_de_precedencia_es_ansiedad_frustracion_tristeza(): void
    {
        $user = User::factory()->create();

        // Ansiedad gana aunque también haya frustración y tristeza.
        $este = $this->respuestas(1, 1, 4, 4, 5, 4, 5, 5, 1, 1);
        $this->actingAs($user)->post('/evaluacion-psicometrica', $este);

        $this->assertSame(
            'ansiedad',
            EvaluacionPsicometrica::latest('id')->first()->estado_afectivo_predominante
        );
    }

    public function test_la_clasificacion_afectiva_no_modifica_el_puntaje_global(): void
    {
        $user = User::factory()->create();

        // Dos personas con el mismo global (34) pero distinto afrontamiento:
        // una cumple la regla de alegría y la otra no. El global debe ser igual.
        $conAlegria = $this->respuestas(1, 1, 1, 1, 4, 3, 3, 4, 4, 4);
        $sinAlegria = $this->respuestas(2, 1, 1, 1, 3, 3, 3, 2, 1, 1);

        $this->actingAs($user)->post('/evaluacion-psicometrica', $conAlegria);
        $primera = EvaluacionPsicometrica::latest('id')->first();

        $this->actingAs($user)->post('/evaluacion-psicometrica', $sinAlegria);
        $segunda = EvaluacionPsicometrica::latest('id')->first();

        $this->assertSame(34, $primera->puntaje_global);
        $this->assertSame(34, $segunda->puntaje_global);
        $this->assertSame('alegria', $primera->estado_afectivo_predominante);
        $this->assertNotSame('alegria', $segunda->estado_afectivo_predominante);
    }
}
