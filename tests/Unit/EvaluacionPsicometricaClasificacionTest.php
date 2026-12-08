<?php

namespace Tests\Unit;

use App\Http\Controllers\EvaluacionPsicometricaController;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

/**
 * Reglas de clasificación afectiva del SISCO, aisladas de la base de datos.
 *
 * `determinarEstadoAfectivoPredominante()` es privado: no es contrato HTTP. Se
 * invoca por reflexión para fijar el orden exacto de precedencia y las dos
 * condiciones que lo hacen sensible a frontera:
 *
 *  1. alegría exige global < 35 (no <= 35) y a_resolucion >= 4;
 *  2. ansiedad exige s_ansiedad >= 4 Y e_tiempo >= 4;
 *  3. frustración gana a tristeza;
 *  4. tristeza exige fatiga Y falta de concentración;
 *  5. si nada se cumple, neutralidad.
 */
class EvaluacionPsicometricaClasificacionTest extends TestCase
{
    /**
     * @return array<string, array{0: array<string, int>, 1: int, 2: string}>
     */
    public static function casosDeClasificacion(): array
    {
        return [
            'global 34 con resolución alta es alegría' => [self::r(1, 1, 1, 1, 1, 1, 1, 1, 4, 1), 34, 'alegria'],
            'global 34 con resolución 3 no es alegría' => [self::r(1, 1, 1, 1, 1, 1, 1, 1, 3, 1), 34, 'neutralidad'],
            'global 35 con resolución alta ya no es alegría' => [self::r(1, 1, 1, 1, 1, 1, 1, 1, 4, 1), 35, 'neutralidad'],
            'global 0 con resolución alta es alegría' => [self::r(1, 1, 1, 1, 1, 1, 1, 1, 5, 5), 0, 'alegria'],

            'ansiedad exige también tiempo' => [self::r(1, 1, 4, 1, 1, 4, 1, 1, 1, 1), 50, 'ansiedad'],
            'ansiedad sin tiempo no se activa' => [self::r(1, 1, 3, 1, 1, 5, 1, 1, 1, 1), 50, 'neutralidad'],
            'ansiedad gana a frustración y tristeza' => [self::r(1, 1, 4, 4, 5, 4, 5, 5, 1, 1), 80, 'ansiedad'],

            'frustración por síntoma' => [self::r(1, 1, 1, 1, 3, 1, 3, 5, 1, 1), 50, 'frustracion'],
            'frustración por estresor de profesores' => [self::r(1, 1, 1, 4, 5, 1, 5, 1, 1, 1), 50, 'frustracion'],
            'frustración gana a tristeza' => [self::r(1, 1, 1, 1, 5, 1, 5, 4, 1, 1), 50, 'frustracion'],

            'tristeza exige fatiga y concentración' => [self::r(1, 1, 1, 1, 4, 1, 4, 1, 1, 1), 50, 'tristeza'],
            'solo fatiga no basta' => [self::r(1, 1, 1, 1, 5, 1, 3, 1, 1, 1), 50, 'neutralidad'],
            'solo falta de concentración no basta' => [self::r(1, 1, 1, 1, 3, 1, 5, 1, 1, 1), 50, 'neutralidad'],

            'sin umbrales se devuelve neutralidad' => [self::r(1, 1, 1, 1, 1, 1, 1, 1, 1, 1), 50, 'neutralidad'],
        ];
    }

    private static function r(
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

    #[DataProvider('casosDeClasificacion')]
    public function test_la_precedencia_afectiva_coincide_con_las_reglas(
        array $respuestas,
        int $global,
        string $esperado
    ): void {
        $controlador = new EvaluacionPsicometricaController;
        $metodo = new ReflectionMethod($controlador, 'determinarEstadoAfectivoPredominante');

        $this->assertSame($esperado, $metodo->invoke($controlador, $respuestas, $global));
    }
}
