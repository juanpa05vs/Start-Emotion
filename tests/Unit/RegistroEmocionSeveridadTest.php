<?php

namespace Tests\Unit;

use App\Models\EvaluacionPsicometrica;
use App\Models\RegistroEmocion;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Umbrales de presentación de severidad.
 *
 * Son dos escalas distintas y no deben confundirse:
 *  - RegistroEmocion::getStressStatus(): etiqueta del registro diario
 *    (Estable / Elevado / Crítico).
 *  - EvaluacionPsicometrica::nivelEstresEtiqueta(): baremo SISCO
 *    (Bajo / Moderado / Severo).
 *
 * Aquí se fijan las fronteras exactas que el código aplica hoy. No se afirma
 * que esos cortes sean clínicamente válidos: solo que la implementación es
 * consistente con sus propias reglas.
 */
class RegistroEmocionSeveridadTest extends TestCase
{
    /**
     * @return array<string, array{0: float|int|string|null, 1: string}>
     */
    public static function casosDeEstadoDiario(): array
    {
        return [
            'sin dato' => [null, 'Estable'],
            'cero' => [0, 'Estable'],
            'límite superior de estable' => [40, 'Estable'],
            'justo por encima de estable' => ['40.01', 'Elevado'],
            'valor intermedio elevado' => [55, 'Elevado'],
            'límite superior de elevado' => [70, 'Elevado'],
            'justo por encima de elevado' => ['70.01', 'Crítico'],
            'máximo' => [100, 'Crítico'],
        ];
    }

    #[DataProvider('casosDeEstadoDiario')]
    public function test_el_estado_diario_respeta_sus_fronteras(
        float|int|string|null $estres,
        string $etiquetaEsperada
    ): void {
        $registro = new RegistroEmocion;
        $registro->nivel_estres_estimado = $estres;

        $estado = $registro->getStressStatus();

        $this->assertSame($etiquetaEsperada, $estado['label']);
        $this->assertArrayHasKey('color', $estado);
        $this->assertArrayHasKey('pulse', $estado);
    }

    public function test_los_colores_y_pulsos_corresponden_a_cada_nivel(): void
    {
        $estable = (new RegistroEmocion)->getStressStatus();
        $this->assertSame('text-accent-text', $estable['color']);
        $this->assertSame('', $estable['pulse']);

        $elevado = (new RegistroEmocion)->forceFill(['nivel_estres_estimado' => 50])->getStressStatus();
        $this->assertSame('text-amber-400', $elevado['color']);
        $this->assertSame('animate-pulse', $elevado['pulse']);

        $critico = (new RegistroEmocion)->forceFill(['nivel_estres_estimado' => 90])->getStressStatus();
        $this->assertSame('text-rose-400', $critico['color']);
        $this->assertSame('animate-ping', $critico['pulse']);
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function casosDeNivelSisco(): array
    {
        return [
            'bajo' => ['bajo', 'Bajo'],
            'moderado' => ['moderado', 'Moderado'],
            'severo' => ['severo', 'Severo'],
        ];
    }

    #[DataProvider('casosDeNivelSisco')]
    public function test_el_nivel_sisco_se_traduce_sin_perder_informacion(
        string $clave,
        string $etiqueta
    ): void {
        $evaluacion = new EvaluacionPsicometrica;
        $evaluacion->nivel_estres = $clave;

        $this->assertSame($etiqueta, $evaluacion->nivelEstresEtiqueta());
    }

    /**
     * Las dos escalas no comparten cortes. El registro diario llama «Elevado»
     * a 70, mientras el SISCO llama «Severo» a 70. Es deliberado que sean
     * escalas distintas, pero la diferencia debe estar documentada para que
     * nadie compare ambos números como si midieran lo mismo.
     */
    public function test_las_dos_escalas_no_son_intercambiables(): void
    {
        $diario = (new RegistroEmocion)->forceFill(['nivel_estres_estimado' => 70])->getStressStatus();
        $sisco = new EvaluacionPsicometrica;
        $sisco->nivel_estres = 'severo';

        $this->assertSame('Elevado', $diario['label']);
        $this->assertSame('Severo', $sisco->nivelEstresEtiqueta());
    }
}
