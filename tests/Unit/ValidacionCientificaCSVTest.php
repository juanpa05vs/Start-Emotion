<?php

namespace Tests\Unit;

use App\Http\Controllers\ValidacionCientificaController;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

/**
 * Saneamiento de valores antes de exportarlos a CSV.
 *
 * Un valor que empieza por =, +, - o @ puede ejecutarse como fórmula al abrir el
 * archivo en Excel/Sheets. La defensa del controlador prefija un apóstrofo. La
 * prueba cubre el caso directo y el evasivo con espacios o tabuladores delante,
 * que las hojas de cálculo también pueden interpretar como fórmula.
 *
 * No sustituye a una prueba de la descarga completa (esa vive en
 * ValidacionCientificaTest); aísla la función de saneamiento.
 */
class ValidacionCientificaCSVTest extends TestCase
{
    private function sanear(?string $valor): string
    {
        $controlador = new ValidacionCientificaController;
        $metodo = new ReflectionMethod($controlador, 'sanearCSV');

        return $metodo->invoke($controlador, $valor);
    }

    /**
     * @return array<string, array{0: string|null, 1: string}>
     */
    public static function casos(): array
    {
        return [
            'vacío' => ['', ''],
            'nulo' => [null, ''],
            'texto normal' => ['ansiedad', 'ansiedad'],
            'texto con espacios internos' => ['muy ansioso', 'muy ansioso'],

            'empieza por igual' => ['=1+1', "'=1+1"],
            'empieza por más' => ['+1+1', "'+1+1"],
            'empieza por menos' => ['-1+1', "'-1+1"],
            'empieza por arroba' => ['@SUM(A1:A2)', "'@SUM(A1:A2)"],

            // Evasión: la hoja de cálculo ignora el espacio inicial y evalúa.
            'igual con espacio delante' => [' =1+1', "' =1+1"],
            'igual con tabulador delante' => ["\t=1+1", "'\t=1+1"],
            'igual con salto de línea delante' => ["\n=1+1", "'\n=1+1"],
            'arroba con espacios delante' => ['   @SUM(A1:A2)', "'   @SUM(A1:A2)"],

            // Un espacio delante de texto normal no necesita apóstrofo.
            'texto con espacio delante' => [' ansiedad', ' ansiedad'],
        ];
    }

    #[DataProvider('casos')]
    public function test_los_valores_peligrosos_se_prefijan_y_los_normales_no(
        ?string $valor,
        string $esperado
    ): void {
        $this->assertSame($esperado, $this->sanear($valor));
    }
}
