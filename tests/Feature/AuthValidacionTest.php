<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

/**
 * Validación del ciclo de acceso: registro, login, sesión y logout.
 *
 * Complementa a AuthRegistrationTest y AccesoPorTipoTest (que cubren tokens de
 * autorización y selector de tipo). Aquí se fijan los aspectos que faltaban:
 * almacenamiento de la contraseña, correo duplicado, regeneración de sesión,
 * invalidación al salir, protección de rutas, separación de espacios y límite
 * de intentos.
 *
 * Son pruebas de integración (HTTP + base de datos + middleware), no unitarias.
 */
class AuthValidacionTest extends TestCase
{
    use RefreshDatabase;

    private function estudiante(string $correo = 'estudiante@uni.edu', string $clave = 'password123'): User
    {
        return User::factory()->create([
            'correo' => $correo,
            'password' => Hash::make($clave),
            'rol' => User::TIPO_ESTUDIANTE,
        ]);
    }

    public function test_la_contrasena_se_guarda_con_hash_y_no_en_claro(): void
    {
        $this->post('/registrar', [
            'nombre' => 'Alta Segura',
            'edad' => 20,
            'correo' => 'segura@uni.edu',
            'contrasena' => 'clave-secreta-123',
            'contrasena_confirmation' => 'clave-secreta-123',
            'rol' => User::TIPO_ESTUDIANTE,
        ])->assertRedirect('/dashboard');

        $user = User::where('correo', 'segura@uni.edu')->firstOrFail();

        $this->assertNotSame('clave-secreta-123', $user->password);
        $this->assertTrue(Hash::check('clave-secreta-123', $user->password));
        $this->assertArrayNotHasKey('password', $user->toArray());
    }

    public function test_no_se_puede_registrar_dos_veces_el_mismo_correo(): void
    {
        $this->estudiante('repetido@uni.edu');

        $this->post('/registrar', [
            'nombre' => 'Duplicado',
            'edad' => 20,
            'correo' => 'repetido@uni.edu',
            'contrasena' => 'password123',
            'contrasena_confirmation' => 'password123',
            'rol' => User::TIPO_ESTUDIANTE,
        ])->assertSessionHasErrors('correo');

        $this->assertSame(
            1,
            User::where('correo', 'repetido@uni.edu')->count(),
            'El correo debe seguir siendo único.'
        );
    }

    public function test_el_registro_valida_confirmacion_longitud_y_edad(): void
    {
        $this->post('/registrar', [
            'nombre' => 'Corto',
            'edad' => 14,
            'correo' => 'corto@uni.edu',
            'contrasena' => '1234567',
            'contrasena_confirmation' => 'distinta',
            'rol' => User::TIPO_ESTUDIANTE,
        ])->assertSessionHasErrors(['contrasena', 'edad']);

        $this->assertDatabaseMissing('usuarios', ['correo' => 'corto@uni.edu']);
    }

    public function test_login_con_correo_inexistente_da_el_mismo_error_generico(): void
    {
        $this->post('/login', [
            'correo' => 'no-existe@uni.edu',
            'contrasena' => 'password123',
        ])->assertSessionHasErrors(['correo' => 'Las credenciales no coinciden. Revisa tu correo o contraseña.']);

        $this->assertGuest();
    }

    public function test_login_con_campos_vacios_no_autentica(): void
    {
        $this->post('/login', [])
            ->assertSessionHasErrors(['correo', 'contrasena']);

        $this->assertGuest();
    }

    public function test_el_login_regenera_el_id_de_sesion(): void
    {
        $user = $this->estudiante();

        $this->get('/login')->assertOk();
        $antes = $this->app['session']->getId();

        $this->post('/login', [
            'correo' => $user->correo,
            'contrasena' => 'password123',
            'rol' => User::TIPO_ESTUDIANTE,
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($user);
        $this->assertNotSame(
            $antes,
            $this->app['session']->getId(),
            'La sesión debe regenerar su identificador al autenticar (fijación de sesión).'
        );
    }

    public function test_el_logout_cierra_la_sesion_y_redirige_a_la_portada(): void
    {
        $user = $this->estudiante();

        $this->actingAs($user)->post('/logout')->assertRedirect('/');

        $this->assertGuest();
    }

    public function test_las_rutas_privadas_redirigen_al_login_sin_sesion(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/historial')->assertRedirect('/login');
        $this->post('/emociones', [
            'emocion' => 'productivo',
            'energia' => 50,
        ])->assertRedirect('/login');
    }

    public function test_un_estudiante_no_entra_ni_a_administracion_ni_a_psicologia(): void
    {
        $user = $this->estudiante();

        $this->actingAs($user)->get('/usuarios')->assertForbidden();
        $this->actingAs($user)->get('/psicologia/pacientes')->assertForbidden();
    }

    public function test_un_administrador_no_entra_al_espacio_de_autoobservacion(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get('/dashboard')->assertForbidden();
        $this->actingAs($admin)->post('/emociones', [
            'emocion' => 'productivo',
            'energia' => 50,
        ])->assertForbidden();
    }

    public function test_el_login_esta_limitado_a_diez_intentos_por_minuto(): void
    {
        RateLimiter::clear('login');

        $user = $this->estudiante();

        for ($intento = 1; $intento <= 10; $intento++) {
            $this->post('/login', [
                'correo' => $user->correo,
                'contrasena' => 'clave-incorrecta',
            ])->assertStatus(302);
        }

        $this->post('/login', [
            'correo' => $user->correo,
            'contrasena' => 'clave-incorrecta',
        ])->assertStatus(429);

        $this->assertGuest();
    }
}
