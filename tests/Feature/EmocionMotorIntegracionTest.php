<?php

namespace Tests\Feature;

use App\Models\RegistroEmocion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Integración del motor diario de estrés (HTTP -> controlador -> base de datos).
 *
 * A diferencia de EmocionMotorCalculoTest, que aísla la fórmula, aquí se
 * comprueba el valor final que queda guardado tras sumar léxico y contexto, el
 * tope de 100 y las condiciones de la alerta de burnout.
 *
 * El motor diario es independiente del SISCO y del Random Forest: sus números
 * no son comparables con los de esas otras escalas.
 */
class EmocionMotorIntegracionTest extends TestCase
{
    use RefreshDatabase;

    private function registrar(User $user, array $datos): RegistroEmocion
    {
        $payload = array_merge([
            'emocion' => 'productivo',
            'energia' => 50,
            'observaciones' => null,
            'contexto' => 'General',
        ], $datos);

        $this->actingAs($user)->post('/emociones', $payload)->assertRedirect('/dashboard');

        return $user->emociones()->latest('id')->firstOrFail();
    }

    private function registrarPrevio(User $user, int $energia, int $minutosAtras): void
    {
        $registro = $user->emociones()->create([
            'emocion' => 'tristeza',
            'energia' => $energia,
            'nivel_estres_estimado' => 0,
            'recomendacion' => '',
            'contexto' => 'General',
            'alerta_burnout' => false,
        ]);

        $registro->created_at = now()->subMinutes($minutosAtras);
        $registro->updated_at = $registro->created_at;
        $registro->saveQuietly();
    }

    /**
     * @return array<string, array{0: array<string, mixed>, 1: int}>
     */
    public static function casosDeEstresFinal(): array
    {
        return [
            'productivo sin texto ni contexto' => [
                ['emocion' => 'productivo', 'energia' => 50], 37,
            ],
            'felicidad máxima con proyecto' => [
                ['emocion' => 'felicidad', 'energia' => 100, 'contexto' => 'Proyecto'], 35,
            ],
            'relajado con una palabra del léxico' => [
                ['emocion' => 'relajado', 'energia' => 50, 'observaciones' => 'Día difícil'], 37,
            ],
            'ansioso con contexto de exámenes' => [
                ['emocion' => 'ansioso', 'energia' => 50, 'contexto' => 'Exámenes'], 100,
            ],
            'tristeza con examen y clases' => [
                ['emocion' => 'tristeza', 'energia' => 50, 'observaciones' => 'Examen mañana', 'contexto' => 'Clases'], 87,
            ],
            'léxico en mayúsculas' => [
                ['emocion' => 'productivo', 'energia' => 50, 'observaciones' => 'EXAMEN final'], 52,
            ],
            'la misma palabra repetida suma una sola vez' => [
                ['emocion' => 'productivo', 'energia' => 50, 'observaciones' => 'examen examen examen'], 52,
            ],
            'todo el léxico y contexto se topan en 100' => [
                [
                    'emocion' => 'productivo',
                    'energia' => 50,
                    'observaciones' => 'examen entregar calificación reprobar presión difícil tesvb',
                    'contexto' => 'Exámenes',
                ],
                100,
            ],
        ];
    }

    #[DataProvider('casosDeEstresFinal')]
    public function test_el_estres_guardado_coincide_con_la_suma_calculada(array $datos, int $esperado): void
    {
        $user = User::factory()->create();

        $registro = $this->registrar($user, $datos);

        $this->assertSame($esperado, (int) $registro->nivel_estres_estimado);
    }

    public function test_el_estres_nunca_supera_cien_aunque_se_sumen_todos_los_pesos(): void
    {
        $user = User::factory()->create();

        $registro = $this->registrar($user, [
            'emocion' => 'ira',
            'energia' => 100,
            'observaciones' => 'examen entregar calificación reprobar presión difícil tesvb',
            'contexto' => 'Exámenes',
        ]);

        $this->assertSame(100, (int) $registro->nivel_estres_estimado);
    }

    /**
     * Limitación documentada: el léxico no normaliza tildes. «exámenes» no
     * coincide con la clave «examen», así que no suma los 15 puntos. Se fija el
     * comportamiento actual para que un cambio futuro sea visible y deliberado.
     */
    public function test_el_lexico_actual_no_normaliza_tildes(): void
    {
        $user = User::factory()->create();

        $sinTilde = $this->registrar($user, [
            'emocion' => 'productivo',
            'energia' => 50,
            'observaciones' => 'examen',
        ]);

        $user->emociones()->delete();

        $conTilde = $this->registrar($user, [
            'emocion' => 'productivo',
            'energia' => 50,
            'observaciones' => 'exámenes',
        ]);

        $this->assertSame(52, (int) $sinTilde->nivel_estres_estimado);
        $this->assertSame(37, (int) $conTilde->nivel_estres_estimado);
    }

    /**
     * @return array<string, array{0: string, 1: int, 2: array<int, int>, 3: bool}>
     */
    public static function casosDeBurnout(): array
    {
        return [
            'tristeza con energía 34 sin historial' => ['tristeza', 34, [], true],
            'energía 35 ya no activa la alerta' => ['tristeza', 35, [], false],
            'agotado con promedio bajo' => ['agotado', 34, [20, 30], true],
            'melancolía con promedio alto' => ['melancolia', 34, [100, 100], false],
            'una emoción activa no activa la alerta' => ['productivo', 20, [20, 20], false],
            'ansioso no está en la lista pasiva' => ['ansioso', 20, [20, 20], false],
        ];
    }

    #[DataProvider('casosDeBurnout')]
    public function test_la_alerta_de_burnout_respeta_emocion_promedio_y_energia(
        string $emocion,
        int $energia,
        array $historial,
        bool $esperado
    ): void {
        $user = User::factory()->create();

        foreach ($historial as $indice => $energiaPrevia) {
            $this->registrarPrevio($user, $energiaPrevia, 10 + $indice);
        }

        $registro = $this->registrar($user, [
            'emocion' => $emocion,
            'energia' => $energia,
        ]);

        $this->assertSame($esperado, (bool) $registro->alerta_burnout);
    }

    public function test_la_alerta_se_persiste_y_cambia_la_recomendacion(): void
    {
        $user = User::factory()->create();

        $registro = $this->registrar($user, [
            'emocion' => 'agotado',
            'energia' => 10,
        ]);

        $this->assertTrue((bool) $registro->alerta_burnout);
        $this->assertStringStartsWith('Tu energía está al límite hoy', $registro->recomendacion);
    }

    public function test_el_registro_rechaza_emociones_y_energias_fuera_del_contrato(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/emociones', [
            'emocion' => 'euforia',
            'energia' => 50,
        ])->assertSessionHasErrors('emocion');

        $this->actingAs($user)->post('/emociones', [
            'emocion' => 'productivo',
            'energia' => 101,
        ])->assertSessionHasErrors('energia');
    }
}
