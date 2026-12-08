<?php

namespace Tests\Unit;

use App\Enums\EmocionEnum;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Contrato de las dos taxonomías de emociones.
 *
 * El juego emite 8 claves; el clasificador Random Forest solo puede devolver 5.
 * La matriz de confusión y el panel científico dependen de que el colapso sea
 * total y determinista, no de que "más o menos" coincida.
 */
class EmocionEnumTaxonomiaTest extends TestCase
{
    public function test_el_juego_define_ocho_clases(): void
    {
        $this->assertSame([
            'ansiedad',
            'ira',
            'frustracion',
            'melancolia',
            'euforia',
            'estres',
            'apatia',
            'culpa',
        ], EmocionEnum::juego());
    }

    public function test_el_clasificador_define_cinco_clases(): void
    {
        $this->assertSame([
            'alegria',
            'tristeza',
            'ansiedad',
            'frustracion',
            'neutralidad',
        ], EmocionEnum::rf());
    }

    public function test_la_matriz_de_validacion_usa_las_mismas_clases_que_el_modelo(): void
    {
        $this->assertSame(EmocionEnum::rf(), EmocionEnum::validacion());
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function colapsosEsperados(): array
    {
        return [
            'ansiedad' => ['ansiedad', 'ansiedad'],
            'ira' => ['ira', 'frustracion'],
            'frustracion' => ['frustracion', 'frustracion'],
            'melancolia' => ['melancolia', 'tristeza'],
            'euforia' => ['euforia', 'alegria'],
            'estres' => ['estres', 'ansiedad'],
            'apatia' => ['apatia', 'tristeza'],
            'culpa' => ['culpa', 'neutralidad'],
        ];
    }

    #[DataProvider('colapsosEsperados')]
    public function test_cada_emocion_del_juego_colapsa_a_una_clase_del_modelo(
        string $entrada,
        string $esperada
    ): void {
        $this->assertSame($esperada, EmocionEnum::normalizarParaRF($entrada));
        $this->assertContains($esperada, EmocionEnum::rf());
    }

    public function test_el_mapa_de_colapso_cubre_las_ocho_emociones(): void
    {
        $mapa = EmocionEnum::mapaColapso();

        $this->assertCount(8, $mapa);

        foreach (EmocionEnum::juego() as $emocion) {
            $this->assertArrayHasKey($emocion, $mapa);
            $this->assertContains($mapa[$emocion], EmocionEnum::rf());
        }
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function aliasDelFormulario(): array
    {
        return [
            'entusiasta' => ['entusiasta', 'alegria'],
            'productivo' => ['productivo', 'alegria'],
            'felicidad' => ['felicidad', 'alegria'],
            'agotado' => ['agotado', 'tristeza'],
            'ansioso' => ['ansioso', 'ansiedad'],
            'frustrado' => ['frustrado', 'frustracion'],
            'relajado' => ['relajado', 'neutralidad'],
        ];
    }

    #[DataProvider('aliasDelFormulario')]
    public function test_los_alias_del_formulario_diario_se_normalizan(string $entrada, string $esperada): void
    {
        $this->assertSame($esperada, EmocionEnum::normalizarParaRF($entrada));
    }

    public function test_la_normalizacion_ignora_mayusculas_y_espacios_exteriores(): void
    {
        $this->assertSame('ansiedad', EmocionEnum::normalizarParaRF('  ANSIEDAD  '));
        $this->assertSame('alegria', EmocionEnum::normalizarParaRF(' EUFORIA '));
    }

    public function test_una_etiqueta_desconocida_se_devuelve_normalizada_pero_no_se_inventa(): void
    {
        $this->assertSame('planeta_rojo', EmocionEnum::normalizarParaRF('  Planeta_Rojo  '));
        $this->assertNotContains('planeta_rojo', EmocionEnum::rf());
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function etiquetasLegibles(): array
    {
        return [
            'ansiedad' => ['ansiedad', 'Ansiedad'],
            'ira' => ['ira', 'Ira'],
            'frustracion' => ['frustracion', 'Frustración'],
            'melancolia' => ['melancolia', 'Melancolía'],
            'euforia' => ['euforia', 'Euforia'],
            'estres' => ['estres', 'Estrés'],
            'apatia' => ['apatia', 'Apatía'],
            'culpa' => ['culpa', 'Culpa'],
            'tristeza' => ['tristeza', 'Tristeza'],
            'alegria' => ['alegria', 'Alegría'],
            'neutralidad' => ['neutralidad', 'Neutralidad'],
            'felicidad' => ['felicidad', 'Felicidad'],
        ];
    }

    #[DataProvider('etiquetasLegibles')]
    public function test_cada_clave_tiene_su_etiqueta_legible(string $clave, string $etiqueta): void
    {
        $this->assertSame($etiqueta, EmocionEnum::etiqueta($clave));
    }

    public function test_una_etiqueta_desconocida_no_revienta_la_interfaz(): void
    {
        $this->assertSame('Otra cosa', EmocionEnum::etiqueta('otra cosa'));
    }
}
