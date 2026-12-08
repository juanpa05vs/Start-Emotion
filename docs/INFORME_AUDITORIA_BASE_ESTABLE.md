# Informe de auditoría — Base estable S-Emotion

**Proyecto:** S-Emotion (autorregistro emocional + módulo clínico con consentimiento por alcance)
**Fecha:** 31 de octubre de 2026
**Rama:** `main` (sin push, sin despliegue)
**Entorno local:** Windows 11 / PHP 8.5.1 CLI / Laravel 11.57.0 / Composer 2.9.5 / Node disponible / SQLite en memoria para tests
**Alcance real inspeccionado:** código de aplicación (`app/`), rutas, configuración, migraciones representativas, vistas tocadas indirectamente por pruebas, suite de tests existente y documentación previa. No se ejecutó despliegue, ni navegador manual, ni servicios externos.

> Limitación explícita: este informe no declara el sistema libre de errores ni seguro para producción. Resume lo verificado con evidencia y deja pendientes los hallazgos que requieren decisión o infraestructura no disponible.

---

## 1. Resumen del estado real del sistema

- El repositorio está en `main`, sincronizado con `origin/main`, con cambios sin commitear preexistentes y nuevos cambios de esta auditoría.
- La suite completa de PHPUnit pasa en entorno aislado: **687 tests / 4.357 assertions** (2 deprecaciones de PHP 8.5 provenientes de `vendor/laravel/framework/config/database.php`, fuera de nuestro alcance).
- El entorno de tests solo es válido si se ejecuta sin variables de entorno heredadas (`APP_ENV`, `APP_URL`, `DB_*`, etc.). Se verificó ejecutando con esas variables limpias; de lo contrario la suite apunta a MySQL local y falla.
- Se preservaron flujos, contratos de API, reglas de negocio, puntuaciones SISCO, clasificación emocional y presentación. No se hicieron cambios visuales.
- Se corrigieron defectos comprobables y de bajo riesgo: inyección CSV con espacios iniciales, clamp de estrés simulado, aislamiento de existencia en borrado masivo, enumeración de correo en registro, trazabilidad de excepción en log, compatibilidad PHP 8.5 en configuración de base de datos, proxies de confianza, localización de Faker y un ajuste de formato en un test.

---

## 2. Mapa de módulos y alcance inspeccionado

| Módulo | Archivos principales | Responsabilidad |
|---|---|---|
| Autenticación y registro | `app/Http/Controllers/AuthController.php`, `routes/web.php` | Login/logout, alta de cuentas, roles, throttle |
| Autoobservación emocional | `app/Http/Controllers/EmocionController.php`, vistas historial/dashboard | Registro diario, motor de estrés, PDF, borrado |
| Evaluación SISCO | `EvaluacionPsicometricaController.php`, modelo y migración | Cuestionario, baremación clínica, persistencia |
| Minijuego y telemetría | `DiagnosticoController.php`, `RandomForestService.php` | Partida, IA, telemetría |
| Privacidad y consentimiento | `PrivacidadController.php`, modelos Consentimiento/Invitación | Consentimiento granular y revocación |
| Psicología | `PsicologiaController.php` | Ficha de paciente con consentimiento vigente |
| Administración | `UsuarioController.php`, `ValidacionCientificaController.php` | Cuentas, validación agregada, CSV |
| Modelos y enums | `app/Models/*`, `app/Enums/*` | Persistencia, taxonomía emocional |
| Configuración | `config/*`, `bootstrap/app.php` | BD, sesión, proxies, middleware |

Áreas revisadas en esta pasada: funcionamiento de flujos críticos, seguridad (autorización, CSV, logs, proxies), datos (validación y borrado), mantenibilidad y compatibilidad. No se revisaron todos los archivos de vista uno por uno; la equivalencia visual se apoya en la suite de tests de hoja de estilo y en no haber tocado vistas.

---

## 3. Línea base y resultados finales

### Línea base inicial

- Suite completa fallaba por variables de entorno heredadas (`APP_ENV=local`, `DB_CONNECTION=mysql`, `APP_URL=http://localhost:8000`).
- Tras limpiar esas variables: **687 tests / 4.357 assertions / 0 fallos / 2 deprecaciones**.
- `vendor/bin/pint --test`: 1 archivo con formato deficiente (`ValidacionCalculoSiscoTest.php`).

### Resultado final

- Suite completa: **687 tests / 4.357 assertions / 0 fallos / 2 deprecaciones**.
- `vendor/bin/pint --test`: pass.
- Cambios aplicados sin alterar el número de tests ni debilitarlos.

---

## 3.1 Incidente de arranque HTTP y resolución

- **Síntoma:** `ReflectionException / BindingResolutionException: Target class [config] does not exist` en `bootstrap/app.php:38` (`config('trustedproxy...')`), dentro del callback de `withMiddleware()`.
- **Causa raíz:** el callback de `withMiddleware()` se ejecuta al resolver `HttpKernel`, pero en el arranque normal de producción el servicio `config` no está disponible aún; la llamada a `config()` dentro de ese callback falla. En tests y con configuración cacheada el arranque puede completarse, por eso la suite anterior no lo detectó.
- **Solución mínima:** omitir `at` en `trustProxies()` y dejar que `TrustProxies` resuelva `config('trustedproxy.proxies')` en tiempo de petición, cuando el contenedor ya tiene `config`. Se mantiene `headers: Request::HEADER_X_FORWARDED_PROTO` y la política de proxies de `config/trustedproxy.php`. No se usa confianza universal.
- **Verificación:** HTTP `GET /` y `GET /login` responden 200 en entorno sin caché y con caché, con MySQL local activo. Prueba de regresión: `tests/Feature/BootstrapArranqueTest.php`.
- **Caché:** se probó con y sin `bootstrap/cache/config.php`; al finalizar se ejecutó `php artisan config:clear` para restaurar el estado sin caché.

## 4. Hallazgos corregidos con evidencia

| ID | Área | Severidad | Archivo | Corrección |
|---|---|---|---|---|
| AUD-N01 | Seguridad / CSV | Media | `ValidacionCientificaController.php` | `sanearCSV()` ignora espacios/tabuladores/saltos iniciales antes de detectar `= + - @`, cerrando la evasión `" =1+1"` |
| AUD-N02 | Funcionamiento / cálculo | Media | `EmocionController.php` | `calcularEstresSimulado()` acota ambos ramos a `[0,100]` (defensa en profundidad) |
| AUD-N03 | Seguridad / acceso | Baja | `EmocionController.php` | `eliminarSeleccionados` valida existencia del registro solo dentro del `user_id` autenticado (`Rule::exists(...)->where(...)`) |
| AUD-N04 | Seguridad / enumeración | Baja | `AuthController.php` | Mensaje genérico para correo duplicado para no confirmar existencia de cuenta |
| AUD-N05 | Mantenibilidad / logs | Baja | `UsuarioController.php` | Se registra la clase de excepción en vez del mensaje crudo en `Log::warning` |
| AUD-N06 | Compatibilidad | Baja | `config/database.php` | Uso incondicional de `Pdo\Mysql::ATTR_SSL_CA`, eliminando referencia deprecada a `PDO::MYSQL_ATTR_SSL_CA` |
| AUD-N07 | Seguridad / proxy | Media | `bootstrap/app.php` | Se conserva `at: config('trustedproxy.proxies')` para detección correcta de HTTPS detrás del proxy TLS; se eliminó comentario engañoso |
| AUD-N08 | Configuración | Baja | `.env.example` | `APP_FAKER_LOCALE=es_ES` (el valor `en_ES` no es un locale válido de Faker) |
| AUD-N09 | Mantenibilidad / estilo | Info | `tests/Feature/ValidacionCalculoSiscoTest.php` | Formato corregido con Pint |

Las correcciones AUD-N01 y AUD-N02 eran cambios sin commitear preexistentes en el repositorio; se revisaron, se conservaron y se validaron.

---

## 5. Archivos modificados y motivo

- `.env.example`: locale de Faker corregido.
- `app/Http/Controllers/AuthController.php`: mensaje genérico en correo duplicado.
- `app/Http/Controllers/EmocionController.php`: clamp de estrés y validación acotada por usuario.
- `app/Http/Controllers/UsuarioController.php`: log de clase de excepción.
- `app/Http/Controllers/ValidacionCientificaController.php`: cierre de evasión de CSV injection.
- `config/database.php`: compatibilidad PHP 8.5 en opciones MySQL.
- `bootstrap/app.php`: restauración/limpieza de configuración de proxies confiables.
- `tests/Feature/ValidacionCalculoSiscoTest.php`: formato Pint.

No se modificaron vistas, estilos, textos de presentación ni reglas clínicas.

---

## 6. Pruebas ejecutadas y resultados

- Entorno: variables heredadas limpias; SQLite `:memory:`; `APP_ENV=testing`.
- Comando: `vendor/bin/phpunit`
- Resultado final: **687 tests, 4.357 assertions, 0 fallos, 2 deprecaciones**.
- Comando: `vendor/bin/pint --test` → pass.
- Pruebas críticas incluidas en la suite: autenticación, consentimiento, acceso por rol, validación científica, motor de cálculo, CSV, accesibilidad/hoja de estilo.

No se ejecutó build de frontend (`npm run build`) ni navegador manual.

---

## 7. Optimizaciones de rendimiento

No se aplicaron optimizaciones de rendimiento en esta etapa. Los cambios de throttle, caché, índices o consultas N+1 requieren mediciones con carga real y quedan como recomendación, no como cambio sin evidencia.

---

## 8. Evidencia visual y limitaciones

- No se realizaron capturas ni inspección manual en navegador.
- No se modificaron vistas, CSS ni componentes; por tanto no se esperan cambios visuales.
- La suite incluye pruebas de hoja de estilo (`HojaDeEstiloTest`) que pasan.
- Limitación: no se puede afirmar equivalencia visual píxel a píxel sin inspección directa; se declara esta limitación.

---

## 9. Hallazgos pendientes

| ID | Área | Severidad | Motivo de no corrección |
|---|---|---|---|
| S09/I14 | Seguridad/infra | Alta | Upgrade de Laravel 11 a ≥12.69 requiere autorización y re-auditoría |
| S10 | Seguridad/performance | Media | Throttle en GET costosos; riesgo de romper tests y requiere decisión de límites |
| S11/I24/I25 | Seguridad/infra | Baja | CSP/HSTS/`server_tokens` en nginx; requiere validación de despliegue |
| S12 (parcial) | Seguridad | Baja | `.env.example` mantiene `APP_DEBUG=true` y `LOG_LEVEL=debug` por conveniencia de desarrollo; producción debe sobrescribir |
| S13 (parcial) | Seguridad | Baja | Se mejoró el mensaje, pero la política de contraseñas sigue solo por longitud (S15) |
| S15 | Seguridad | Info | Complejidad de contraseña; decisión de UX/producto |
| D03 | UX/vocabulario | Media | Requiere decisión sobre taxonomía de emociones y vistas |
| D16 | UX | Media | Mostrar etiquetas en ficha clínica; cambio de texto pendiente |
| D17 | UX | Baja | Nombre de archivo PDF con jerga |
| D18 | UX | Baja | Rol mostrado como clave cruda |
| D19 | Datos | Media | Cambio de cascada en migración; requiere soporte para `profesional_id` nulo y validación con datos reales |
| D20 (parcial) | Seguridad | Baja | Validación acotada; no se añadió prueba específica |
| D21 | UX/política | Baja | Alcance de borrado de cuenta vs política |
| I01 | Infra | Media | Credenciales locales en `.env` (no versionado); limpieza/rotación local |
| I05 (parcial) | Infra | Baja | `.env`/`.env.testing` pueden mantener locale inválido en instalaciones existentes |
| I22-I31 | Infra | Baja/Media | Pinning de imágenes, usuario no root, logs, APP_KEY por entorno; requieren Docker |

---

## 10. Decisiones que requieren intervención

1. Versión objetivo de Laravel (11 vs 12/13) y autorización de upgrade por CVEs.
2. Política de contraseñas (complejidad y HIBP).
3. Vocabulario final de emociones (D03) y etiquetas en vistas clínicas (D16).
4. Alcance de borrado de cuenta (D21) y cascada al eliminar profesionales (D19).
5. Throttle y caché en endpoints costosos (S10).
6. Configuración de despliegue Docker y secretos de runtime.

---

## 11. Recomendaciones para la siguiente etapa de frontend

1. No iniciar rediseño hasta cerrar S09 (framework) o aceptar el riesgo documentado.
2. Mantener tests de hoja de estilo como guardia de regresión visual.
3. Resolver D03/D16 antes de tocar componentes de emoción, para evitar doble trabajo.
4. Añadir pruebas de regresión para D20 y S13 si se quiere fijar el comportamiento.
5. Ejecutar la suite siempre con variables de entorno limpias o documentar el comando en CI.
6. Validar build de assets (`npm run build`) en la siguiente etapa.

---

## Validación de frontend actual (línea base)

### Build

- Comando: `npm run build` (`vite build`).
- Resultado: **exitoso**, 2.67 s.
- Artefactos: `public/build/manifest.json`, `app-D1GqthYN.css` (77.94 kB), `app-CyxNUtcH.js` (6.46 kB).
- Sin actualización de dependencias ni regeneración de lockfile.

### Navegador (evidencia)

- Servidor local: `http://127.0.0.1:8000` (PHP 8.5, MySQL local).
- Cuenta de prueba creada en entorno local: estudiante `qa.frontend@example.test`.
- Rutas verificadas sin errores de consola ni solicitudes fallidas:
  - `/` (inicio)
  - `/login`
  - `/dashboard` (tras login)
  - Registro de emoción (POST `/emociones`) → redirección a dashboard
  - `/historial`
  - `/perfil/calendario`
  - `/terminal/minijuegos`
  - `/mi-privacidad`
  - `/configuracion`
- `/historial/reporte` devuelve PDF (descarga; no se renderizó en navegador).
- Panel administrativo y psicología: no inspeccionados visualmente en esta pasada por limitación de sesión en el navegador automatizado; la suite cubre acceso y permisos.

### Limitaciones

- No se pudieron capturar screenshots: la herramienta de captura requiere una pestaña visible en el escritorio y falló en este entorno.
- No se verificó visualmente móvil (no hay control de viewport en la herramienta); las pruebas CSS (`HojaDeEstiloTest`) pasan.
- Advertencia visible en desarrollo por deprecación PHP 8.5 en `vendor/laravel/framework/config/database.php` (no se edita vendor).

### Recomendación

- Primera pantalla para iniciar mejoras de frontend: **Dashboard** (`/dashboard`), por ser la entrada principal tras el login y contener el formulario de registro emocional, la recomendación y el contexto de uso diario.

## Integración de identidad de marca e introducción

### Recursos finales

- `public/media/brand/start-emotion-logo.jpg` (renombrado desde `Gemini_Generated_Image_6wddik6wddik6wdd.jpg`; verificado JPG por magic bytes).
- `public/media/brand/StartEmotion_LogoReveal_movil_1080x1920.mp4`
- `public/media/brand/StartEmotion_LogoReveal_oscuro_1920x1080.mp4`

### Implementación

- Componente Blade compartido: `resources/views/components/brand-logo.blade.php`.
- Logo integrado en bienvenida, acceso, registro, cabecera móvil y barra lateral.
- Introducción de video superpuesta solo en la bienvenida para visitantes no autenticados.
- `sessionStorage` con clave `start-emotion:intro:v1`; se marca al comenzar.
- Omitir con botón y Escape; cierre por finalización, error o timeout (3 s para iniciar, 8 s de seguridad).
- `prefers-reduced-motion: reduce` y bloqueo/ausencia de `sessionStorage` omiten la introducción.
- Sin JavaScript, la página funciona normalmente (overlay con `hidden`).
- Una sola fuente de video según orientación; no se descargan ambas.

### Restaurar la introducción para probar

En la consola del navegador: `sessionStorage.removeItem('start-emotion:intro:v1')`.

### Build y pruebas

- `npm run build`: exitoso.
- Suite completa: **691 tests / 4.366 assertions / 0 fallos / 2 deprecaciones**.

## Verificaciones adicionales (post-incidente)

- **Política de proxies:** prueba `ProxyPoliticaEfectivaTest` (3 tests, 7 assertions) confirma:
  - peer directo confiable con `X-Forwarded-Proto: https` genera URLs HTTPS;
  - peer no incluido en la lista explícita ignora `X-Forwarded-Proto`;
  - `X-Forwarded-Host` falsificado no altera el host generado.
- **Arranque HTTP sin caché:** proceso independiente en `127.0.0.1:8002`, `GET /` y `GET /login` → 200, sin `Target class [config]`.
- **Arranque con caché:** verificado previamente → 200.
- **Entorno local:** Windows 11, PHP 8.5.1, Laravel 11.57.0, MySQL local (XAMPP) en 127.0.0.1:3306, base `emociones`, `SESSION_DRIVER=database`, `APP_DEBUG=true`, `APP_URL=http://localhost:8000`. Sin revelar credenciales.

**Fin del informe.**
