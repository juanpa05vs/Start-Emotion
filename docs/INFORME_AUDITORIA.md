# Informe de Auditoría Técnica — S-Emotion

**Proyecto:** S-Emotion — autorregistro emocional + módulo clínico con consentimiento por alcance.
**Fecha:** 10 de octubre de 2026
**Stack auditado:** PHP ≥ 8.4 · Laravel 11 (EOL 2026-03-12) · spatie/permission ^6 · dompdf ^3 · Vite 8 + Tailwind 4 · sqlite/mysql
**Alcance:** código de aplicación, vistas, rutas, config, despliegue (Docker/nginx/supervisor), CI y secretos.
**Método:** auditoría estática de solo lectura + verificación puntual de cada hallazgo + suite de pruebas (179 tests / 853 assertions, siempre verdes tras cada lote) + Pint.

> **Advertencia:** este documento **no declara** el sistema seguro ni listo para producción. Se limita a registrar hallazgos, su estado y su validación. Las verificaciones de runtime con datos reales o servicios externos quedaron fuera de alcance (no se ejecutaron).

---

## 1. Resumen ejecutivo

La auditoría cubrió dos fases:

- **Fase 1 (auditoría inicial):** 19 hallazgos `AUD-0xx`, todos aplicados en lotes aprobados por el responsable del proyecto (Batch 1, B1–B7 y correcciones de código).
- **Fase 2 (re-auditoría):** hallazgos de seguridad (`AUD-Sxx`), infraestructura (`AUD-Ixx`) y datos/UX (`AUD-Dxx`). Los de mayor severidad fueron corregidos en esta ronda; se detallan en las secciones 4 a 6.

### Estado global tras los fixes

| Área | Corregido | Descartado / falso positivo | Pendiente |
|---|---|---|---|
| Seguridad | S01, S02, S05, S06 | S03, S04, S07, S08 (cubiertos/verificados) | S09–S15 (§8.1) |
| Infraestructura | I07 (log truncado) | I19 (junction de storage) | I01, I05, I14/I15, I22–I31 (§8.2) |
| Datos / UX | D01, D02, D04, D05, D06, D08, D09, D10 | — | D03, D16–D21 (§8.3) |

**Bloqueantes identificados (sin autorización de cambio):**
- Upgrade a Laravel no autorizado (B8): Laravel 11 llegó a su EOL el 2026-03-12 y los avisos de `composer audit --locked` solo se corrigen en ≥12.69 (I14/S09). Además, el entorno local quedó **desincronizado**: el `vendor/` instalado es **Laravel 13.5.0** mientras `composer.json` declara `^11.0` y `composer.lock` fija `v11.57.0` (ver I31).
- Build de la imagen Docker no validable en este entorno (Docker no instalado); la imagen nueva (php:8.4-fpm-alpine + nginx + supervisord) quedó lista pero **sin verificación de build**.

---

## 2. Metodología

1. Revisión estática de código, vistas, rutas, config, despliegue e historial de la suite.
2. Verificación de cada hallazgo por inspección directa (vg. `vendor/laravel/framework/.../SessionGuard.php`, `route:list --json`, API de GitHub…).
3. Cada corrección se presentó como **diff** al responsable antes de aplicarse.
4. Después de cada lote: `vendor/bin/pint --test` (pass) + `php artisan test` (179 passed / 853 assertions) + `php artisan view:cache`/`view:clear` en los lotes que tocaban vistas.

**Limitaciones:** sin pruebas sobre datos reales ni servicios externos; sin ejecución del despliegue; sin auditoría dinámica/pen-test.

---

## 3. Fase 1 — Auditoría inicial (AUD-0xx)

Todos **corregidos y validados**, en los lotes indicados. Resumen:

| ID | Hallazgo | Severidad | Estado | Lote / commit |
|---|---|---|---|---|
| AUD-024 | XSS: `onsubmit` con atributo JS crudo (`@js`) | Alta | ✅ Corregido | Batch 1 |
| AUD-007 | `revocarInvitacion` sin validar propiedad/estado de la invitación | Alta | ✅ Corregido | Batch 1 |
| AUD-009 | Enlace directo a ruta sin permiso → 403 sin contexto | Media | ✅ Corregido | Batch 1 |
| AUD-011 | Alta de edad sin límites coherentes | Media | ✅ Corregido (15–99) | Batch 1 |
| AUD-012 | `{!! !!}` sobre campos de usuario (XSS reflejado) | Alta | ✅ Corregido ⇒ `{{ }}` | Batch 1 |
| AUD-014 | `abort(403)` sin tratar → pantalla por defecto | Media | ✅ Corregido | Batch 1 |
| AUD-015 | Comentario/dato residual | Info | ✅ Corregido | Batch 1 |
| AUD-033 | Flash de éxito inexistente | Info | ✅ Corregido | Batch 1 |
| AUD-047 | Atributo `tipo=` no soportado | Info | ✅ Corregido | Batch 1 |
| AUD-030/031/032 | Documentación interna desactualizada | Info | ✅ Corregido | Batch 1 |
| AUD-044 | Cache en directorio temporal | Baja | ✅ Corregido | Batch 1 |
| AUD-043 | `.env.testing` sin ignorar | Media | ✅ Corregido (gitignore) | Batch 1 |
| AUD-004 | `scripts/00-laravel-deploy.sh` con `chmod 777` y `route:cache` (closures) | Alta | ✅ Corregido ⇒ `chown www-data` + 775, sin `route:cache` | Código |
| AUD-008 | Canje de código de invitación sin atómico (`conectar`) | Alta | ✅ Corregido ⇒ `DB::transaction` + `lockForUpdate` | Código |
| AUD-036 | `privacidad.conectar` sin límite de intentos | Alta | ✅ Corregido ⇒ `throttle:10,1` | Código |
| — B1 | Sin `.dockerignore` (imagen inflada con vendor/.env) | Media | ✅ Corregido | B1 |
| — B2/B4 | Imagen `richarvey` no actualizable a PHP 8.4 | Alta | ✅ Corregido ⇒ `php:8.4-fpm-alpine` + supervisord + `php.ini` + nginx | B2/B4 |
| — B3 | `ADMIN_MASTER_KEY=admin` por defecto en `.env` | Alta | ✅ Corregido ⇒ vacío (secreto por runtime) | B3 |
| — B5 | `trustProxies(at:'*')` global (inseguro) | Alta | ✅ Corregido ⇒ `config/trustedproxy.php` + `TRUSTED_PROXIES` | B5 |
| — B6 | Sin CI | Media | ✅ Corregido ⇒ `.github/workflows/tests.yml` (PHP 8.4 + Node 22 + Pint + lint de composer) | B6 |
| — B7 | `phpunit.xml` dependiente de variables de entorno | Media | ✅ Corregido ⇒ autocontenido | B7 |

---

## 4. Re-auditoría — Seguridad (AUD-Sxx)

### S01 — Inyección de fórmulas en CSV exportable — ✅ Corregido
- **Severidad:** Media · **Confianza:** Alta
- **Ubicación:** `app/Http/Controllers/ValidacionCientificaController.php` (exportarCSV, columna `minijuego_id`/emociones)
- **Evidencia:** `fputcsv($handle, [ ..., $row->minijuego_id, ... ])` escribía el valor tal cual; un valor `=cmd()`, `+`, `-`, `@` era interpretado por Excel/Sheets al abrir el dataset.
- **Impacto:** ejecución de fórmulas desde un archivo legítimamente descargado por administración (abuso del flujo de exportación de datos científicos).
- **Solución:** `sanearCSV()` apóstrofo-prefijo en valores que empiecen por `= + - @`; aplicado a `minijuego_id`, `emocion_objetivo`, `emocion_predicha`.
- **Validación:** test de exportación CSV de la suite sigue verde; Pint pass. Commit `5b28ffb`.

### S02 (+I03) — Cookie de sesión sin `Secure` por omisión — ✅ Corregido
- **Severidad:** Media · **Confianza:** Alta
- **Ubicación:** `config/session.php:172`
- **Evidencia:** `'secure' => env('SESSION_SECURE_COOKIE')` — sin variable definida, `env()` devuelve `null` y el navegador decide; en producción con HTTPS la cookie podía viajar por HTTP.
- **Impacto:** riesgo de fuga/inyección de la cookie de sesión en redes no confiables.
- **Solución:** default `false` en config (nada de `null`), `SESSION_SECURE_COOKIE=true` documentada en `.env.example` (nota: `false` en local sin HTTPS).
- **Validación:** verificación de config; commit `5b28ffb`. **Acción de despliegue:** definir `SESSION_SECURE_COOKIE=true` en el runtime con HTTPS.

### S03 — Falta `session regenerate` en `register` — ❌ Descartado (falso positivo)
- **Severidad:** — · **Confianza:** Alta
- **Ubicación:** `app/Http/Controllers/AuthController.php:177`
- **Verificación:** `Auth::login()` → `SessionGuard::login()` → `updateSession()` → `$this->session->regenerate(true)` (`vendor/laravel/framework/src/Illuminate/Auth/SessionGuard.php:584-589`). El ID de sesión **ya se regenera** en el registro; no hay vulnerabilidad de fijación de sesión por esta vía.

### S05 — Endpoints sensibles sin límite de intentos — ✅ Corregido
- **Severidad:** Media · **Confianza:** Alta
- **Ubicación:** `routes/web.php`
- **Evidencia:** hasta esta ronda solo tenían throttle `login`, `register`, `privacidad.conectar` y `minijuegos.telemetria`.
- **Impacto:** fuerza bruta en códigos de invitación clínicos y abuso de revocación/rol/feedback.
- **Solución:** `throttle:10,1` en `privacidad.revocar`, `psicologia.invitaciones.crear`, `psicologia.invitaciones.revocar`, `perfil.feedback`; `throttle:60,1` en `usuarios.updateRole`.
- **Validación:** `route:list --json` confirma cada middleware; suite verde. Commit `5b28ffb`.

### S06 — `.env.testing` versionado en repo público — ✅ Corregido
- **Severidad:** Alta · **Confianza:** Alta
- **Ubicación:** raíz del repo (remoto `github.com/juanpa05vs/Start-Emotion`, público)
- **Evidencia:** archivo presente en `main` (antes: SHA `8535a83`, 1036 B) con APP_KEY desechable de tests.
- **Impacto:** exposición de configuración interna; riesgo bajo (APP_KEY de test), pero impropio de un repo público de datos clínicos.
- **Solución:** `git rm --cached` + commit + push.
- **Validación:** GitHub API `contents/.env.testing` ⇒ **HTTP 404** en `main`. Commits `91f4102`/push.

### S04, S07, S08 — ❌ Descartados tras verificación
- **S04** (protección ad-hoc de rutas): the entrance cases ya cubiertos por middleware `role`/`permission` de spatie + `abort_unless` de propiedad en cada controlador; sin rutas sensibles expuestas.
- **S07** (CSRF / asignación masiva): todas las peticiones mutantes llevan `@csrf` (o `X-CSRF-TOKEN` en el `fetch` de telemetría), sin exclusiones de `ValidateCsrfToken`; `rol`/FKs no están en `$fillable` en ningún modelo; asignaciones explícitas en login/registro/rol/consentimiento.
- **S08** (manejo de errores / trazas): páginas 403/404/419/429/500 amigables sin trazas; sin `dd`/`dump`/`var_dump`/query-logging en `app/` ni `routes/`; log truncado (ver I07).

Hallazgos nuevos confirmados en la re-auditoría: **S09–S15** (detalle en §8.1).

---

## 5. Re-auditoría — Infraestructura (AUD-Ixx)

### I07 — PII en `storage/logs/laravel.log` — ✅ Corregido (local)
- **Severidad:** Media · **Confianza:** Alta
- **Ubicación:** `storage/logs/laravel.log` (17.471 líneas ≈ 3,3 MB)
- **Evidencia:** L1865 correo real (`juanpa05vs@gmail.com`) en SQL de error; L2528 nombre + correo + hash bcrypt; L17007+ host/usuario/BD Clever Cloud (`bijdefxnozhuuy9tj0ki-mysql.services.clever-cloud.com`, `usttbzpchrii0l5r`, `bijdefxnozhuuy9tj0ki`; el password **no** se filtra, se serializa como `SensitiveParameterValue`); L10940 payload de sesión con `user_agent`/`ip_address`.
- **Impacto:** si el log llegara a compartirse (ticket, fuga del servidor), contiene identificadores personales y datos de infraestructura.
- **Solución:** truncado a 0 B local. El directorio ya estaba en `.gitignore` (`.gitignore:28 /storage/logs`), así que **no se versiona**.
- **Validación:** `Get-Item` muestra 0 B; `git check-ignore` confirma ignorado.

### I01 — Credenciales Clever Cloud comentadas en `.env` local — Pendiente (verificado, §8.2)
- **Severidad:** Media · **Confianza:** Alta
- **Ubicación:** `.env:36-41` (archivo local, no versionado)
- **Estado:** confirmado presente. El `.env` no está en git (`git check-ignore` OK) ni aparece en el historial (`git log --all -S "WwO5…"` → 0 resultados), por lo que el riesgo es solo de fuga local; la limpieza es una edición local sin impacto en el repo.

### I05 — Factories Faker sin locale es_ES — Pendiente (verificado, §8.2)
- **Ubicación:** `.env.example:9` (`APP_FAKER_LOCALE=en_ES`, locale inexistente)
- **Estado:** confirmado; detalle y solución en §8.2.

### I14/I15 — `composer audit` con avisos bloqueantes — Pendiente (sin autorización de upgrade)
- **Severidad:** Alta · **Confianza:** Alta (equivale a S09 — §8.2)
- **Evidencia:** `composer audit --locked` = 4 avisos / 1 paquete (3 únicos), todos en `laravel/framework v11.57.0`; corregidos únicamente en **Laravel ≥12.69.0**. El aviso HIGH (CVE-2026-48019, CRLF en la regla `email`) afecta exactamente la regla de correo usada en login y registro; hoy el mailer es `log` y no hay URLs firmadas, lo que limita la explotabilidad.
- **Estado:** sin corrección porque el upgrade a Laravel 12 no está autorizado (B8). El CI (`tests.yml`) corre `composer audit --locked` con `continue-on-error` para no bloquear.

### I19 — `public/storage` como directorio real — ❌ Descartado (falso positivo)
- **Verificación:** `public/storage` es una **junction (symlink)** a `storage/app/public`, no un directorio versionado.

### Resto de AUD-Ixx — Confirmados en la re-auditoría
Nuevos hallazgos de infraestructura: **I22–I31** (detalle en §8.2), incluido **I31** (desincronización de versiones detectada el 11-oct-2026). `trustedproxy.php` y el healthcheck `/up` quedaron verificados sin hallazgo.

---

## 6. Re-auditoría — Datos y UX (AUD-Dxx)

### D01 — Barra de energía gris por defecto — ✅ Corregido
- **Severidad:** Baja · **Confianza:** Alta
- **Ubicación:** `resources/views/historial.blade.php:121-129`
- **Evidencia:** `'felicidad', 'entusiasta', 'productivo' => 'bg-cyan-400'` — las dos primeras sin `=>` se convertían en claves implícitas `0` y `1`, así que `felicidad`/`entusiasta` caían al fallback gris (`bg-gray-500`).
- **Impacto:** datos «felicidad/entusiasta» representados visualmente como neutros (el color es información en esta pantalla).
- **Solución:** las tres emociones de energía alta → `bg-cyan-400`.
- **Validación:** suite verde. Commit `c378a19`.

### D02 — Claves crudas de emociones mostradas al usuario — ✅ Corregido
- **Severidad:** Baja · **Confianza:** Alta
- **Ubicación:** `historial.blade.php:149`, `reportes/emociones.blade.php:101`, `dashboard.blade.php:48`
- **Evidencia:** `{{ $item->emocion }}` mostraba «melancolia», «ansioso»…; el dashboard usaba `ucfirst` sin tilde («Melancolia»).
- **Impacto:** vocabulario difícil de leer en una herramienta de salud mental.
- **Solución:** `EmocionEnum::etiqueta()` en las tres vistas (cubre la tildación y los valores del registro diario vía fallback).
- **Validación:** `view:cache` OK; suite verde. Commit `c378a19`.

### D03 — Vocabulario de emociones inconsistente (enum vs registro) — Pendiente de decisión
- **Severidad:** Media · **Confianza:** Alta
- **Ubicación:** `app/Enums/EmocionEnum.php:7-18,30-47` · `EmocionController.php:14` · `resources/views/dashboard.blade.php:229`
- **Evidencia:** el enum define 12 casos (ANSIEDAD…FELICIDAD) pero la validación del registro diario acepta `felicidad,entusiasta,productivo,relajado,tristeza,melancolia,agotado,ansioso,ira`; cinco de esos valores (entusiasta, productivo, relajado, ansioso, agotado) no son casos del enum y dependen del fallback `ucfirst` en `etiqueta()`. El formulario pinta las opciones con `Str::ucfirst($valor)` («Melancolia» sin tilde) mientras el historial, tras D02, muestra «Melancolía».
- **Impacto:** la misma emoción se ve escrita distinto entre formulario e historial/PDF; el vocabulario del profesional y del estudiante diverge.
- **Solución propuesta:** incorporar al enum los valores del registro diario con etiquetas explícitas (manteniendo los mapeos de `normalizarParaRF()`), sustituir `Str::ucfirst` por `EmocionEnum::etiqueta()` en el dashboard y dejar `ucfirst` solo como último recurso. **Pendiente de tu decisión.**

### D16 — Ficha del psicólogo con claves crudas de emociones — Pendiente
- **Severidad:** Media · **Confianza:** Alta
- **Ubicación:** `resources/views/psicologia/paciente.blade.php:124-131`
- **Evidencia:** `{{ $r->emocion ?? '—' }}` (la ficha clínica muestra «melancolia»/«ansioso» donde el estudiante ya lee «Melancolía»/«Ansioso» tras D02).
- **Solución:** `EmocionEnum::etiqueta($r->emocion)` en la celda de Emoción y corregir el comentario interno.

### D17 — Nombre de archivo del PDF con jerga «Neural» — Pendiente
- **Severidad:** Baja · **Confianza:** Alta
- **Ubicación:** `app/Http/Controllers/EmocionController.php:192`
- **Evidencia:** `$pdf->download("Reporte_Neural_S-Emotion_{$user->nombre}.pdf")` — D04 limpió el contenido pero el nombre visto en la descarga conserva la jerga.
- **Solución:** renombrar el archivo en lenguaje llano (p. ej. `Informe_{$user->nombre}_Ymd.pdf`) y actualizar `docs/API.md`/`docs/MODULOS.md` si lo citan.

### D18 — Rol de cuenta mostrado como clave cruda («estudiante» en minúscula) — Pendiente
- **Severidad:** Baja · **Confianza:** Alta
- **Ubicación:** `resources/views/layouts/app.blade.php:105,195` · `resources/views/perfil/configuracion.blade.php:108`
- **Evidencia:** el valor literal del rol se imprime en cabecera y perfil; el resto de la interfaz ya normaliza (`Estudiante`/`Psicólogo`).
- **Solución:** helper de etiqueta en `User` (reubicar `nombreDeTipo()` al modelo) y usarlo en las tres vistas.

### D19 — Borrar psicólogo destruye por cascada el historial de consentimientos ajeno — Pendiente
- **Severidad:** Media · **Confianza:** Alta
- **Ubicación:** `database/migrations/2026_05_10_092000_create_consentimientos_table.php:35-37` (+ invitaciones `2026_05_10_091000:24`) · `app/Http/Controllers/UsuarioController.php:87-100`
- **Evidencia:** `profesional_id => constrained(...)->cascadeOnDelete()` borra el rastro de consentimiento/revocación (que la propia migración promete conservar como historial) y las invitaciones al dar de baja a un profesional.
- **Solución:** `nullOnDelete()` (columna nullable, como `usada_por`) para que el historial sobreviva como «Profesional (cuenta eliminada)», o impedir el destroy con consentimientos vigentes.

### D20 — Validación global de ids en «eliminar seleccionados» — Pendiente
- **Severidad:** Baja · **Confianza:** Alta
- **Ubicación:** `app/Http/Controllers/EmocionController.php:209-219`
- **Evidencia:** `'ids.*' => 'integer|exists:registros_emociones,id'` valida contra toda la tabla; el borrado sí está acotado por `auth()->id()`, pero la validación filtra la existencia de registros ajenos (422 con el id en el error).
- **Solución:** acotar con `Rule::exists(...)->where('user_id', auth()->id())` o suprimir la regla `exists` y confiar en el borrado escalado.

### D21 — Alcance del borrado autogestionado vs. la política — Pendiente
- **Severidad:** Baja · **Confianza:** Media
- **Ubicación:** `app/Http/Controllers/EmocionController.php:202-207` · `resources/views/privacidad/politica.blade.php:180-184`
- **Evidencia:** «Borrar todo» (`reiniciarHistorial`) solo elimina `registros_emociones`; la política promete «Eliminar tu cuenta y todos tus datos» sin un endpoint de borrado de cuenta para el estudiante.
- **Solución:** decidir el alcance: aclarar en UI que solo borra los registros diarios, o implementar un flujo «Eliminar mi cuenta» en transacción (los hijos caen por cascade).

### Resto de AUD-Dxx — Confirmados en la re-auditoría
La integridad referencial y la propiedad de consentimientos/invitaciones quedaron verificadas **sin hallazgo** (queries escaladas por `estudiante_id`/`profesional_id` y `abort_unless` de propiedad en PrivacidadController/PsicologiaController; canje con `lockForUpdate`). Los pendientes reales son D03 y D16–D21 de arriba.

### D04 — Jerga técnica en el PDF de reporte — ✅ Corregido
- **Severidad:** Baja · **Confianza:** Alta
- **Ubicación:** `resources/views/reportes/emociones.blade.php`
- **Evidencia:** «Reporte Bio-Sync», subtítulo «Análisis Conductual // Sincronización Bio-Sync», «ID de Sistema: #00{id}», cabecera «Recomendación del Motor IA» y pie «…TESVB… REGISTRO DE DATOS SIMULADOS».
- **Impacto:** documento con apariencia de sistema/simulación y referencia institucional; incoherente con una herramienta de salud mental.
- **Solución:** título/subtítulo en lenguaje llano; «Fecha de emisión»; «Recomendación»; pie: «Documento generado por S-Emotion. Herramienta de autoobservación: no sustituye la valoración de un profesional de la salud.»
- **Validación:** `view:cache` OK; suite verde. Commit `c378a19`.

### D05 — Jerga en flashes y recomendaciones — ✅ Corregido
- **Severidad:** Baja · **Confianza:** Alta
- **Ubicación:** `app/Http/Controllers/EmocionController.php`
- **Evidencia:** «BIO-SYNC: Análisis de Red Completado», «MEMORIA PURGADA», «SISTEMA ACTUALIZADO: Registros purgados», «Registro eliminado del sector de memoria», y recomendaciones como «⚠️ ALERTA BURNOUT: Tu procesador mental está al límite».
- **Impacto:** lenguaje que no ayuda a quien se está observando; mezcla de jerga técnica con emojis inconsistentes.
- **Solución:** reescritura completa de flashes y recomendaciones en lenguaje claro, y método renombrado `ensamblarRecomendacionNeural` → `ensamblarRecomendacion`. Los registros anteriores conservan su texto guardado.
- **Validación:** tests `EmocionStoreTest` actualizados a los nuevos textos; suite verde. Commit `c378a19`.

### D06 — Rótulo «Menú de Mando» en el sidebar — ✅ Corregido
- **Severidad:** Info · **Confianza:** Alta
- **Ubicación:** `resources/views/layouts/app.blade.php:119`
- **Solución:** «Mi espacio» (también el comentario interno). El test `assertStringNotContainsString('Menú de Mando')` del panel admin se mantuvo verde.

### D08 — Errores 500 y 429 sin pantalla amigable — ✅ Corregido
- **Severidad:** Baja · **Confianza:** Alta
- **Ubicación:** `resources/views/errors/` (existían 403/404/419)
- **Solución:** nuevas vistas `500.blade.php` y `429.blade.php` en español con `x-pantalla-error` (el 500 aclara que no se pierden datos; el 429 explica el límite de intentos y ofrece reintento).
- **Validación:** `view:cache` OK; suite verde. Commit `c378a19`.

### D09 — `updateRole` sin transacción — ✅ Corregido
- **Severidad:** Media · **Confianza:** Alta
- **Ubicación:** `app/Http/Controllers/UsuarioController.php`
- **Evidencia:** `$user->rol = ...; $user->save(); $user->syncRoles([...])` — dos fuentes de verdad del rol, dos escrituras independientes.
- **Impacto:** si `syncRoles` falla quedaba una cuenta con rol a medias (403 o accesos inconsistentes).
- **Solución:** ambas escrituras dentro de `DB::transaction`.
- **Validación:** suite verde. Commit `5b28ffb`.

### D10 — `register` sin transacción — ✅ Corregido
- **Severidad:** Media · **Confianza:** Alta
- **Ubicación:** `app/Http/Controllers/AuthController.php`
- **Evidencia:** creación de `User` y luego `assignRole` como operaciones separadas.
- **Solución:** creación + `assignRole` en `DB::transaction`; `Auth::login` fuera.
- **Validación:** suite verde. Commit `5b28ffb`.

### Resto de AUD-Dxx — Pendientes de consolidación
Resultado de la verificación en curso (sección 8).

---

## 7. Despliegue — requisitos de runtime

La imagen nueva (PHP 8.4) **no recibe el `.env`**: todos los secretos se inyectan en tiempo de ejecución. Mínimos necesarios:

| Variable | Nota |
|---|---|
| `APP_KEY` | generarla en despliegue |
| `DB_CONNECTION/HOST/PORT/DATABASE/USERNAME/PASSWORD` | conexión a la BD |
| `ADMIN_MASTER_KEY` | quedó vacía: sin ella nadie crea cuentas de profesional/administración |
| `SESSION_SECURE_COOKIE` | `true` con HTTPS (ver S02) |
| `TRUSTED_PROXIES` | IPs/rangos del balanceador TLS; si no, se rompe la detección de HTTPS |
| `APP_DEBUG=false` / `LOG_LEVEL` acotado | en producción |

**Validación de build Docker pendiente** (Docker no disponible en el entorno de auditoría).

---

## 8. Hallazgos pendientes consolidados (re-auditoría, 11-oct-2026)

Cada hallazgo incluye severidad, confianza, ubicación, evidencia, impacto, solución y validación. Los hallazgos de las tres áreas que describen la misma causa raíz están **deduplicados** (S09≈I14, S11≈I24/I25, S14≈I01) y se detallan una sola vez.

### 8.1 Seguridad (AUD-S09 … S15)

> Nota de cálculo de severidad: se usa la mayor de las valoraciones de los auditores; la explotabilidad efectiva se indica en cada «Impacto».

#### S09 — Laravel 11 sin soporte de seguridad: 4 avisos conocidos sin parche (≡ I14)
- **Severidad:** Alta · **Confianza:** Alta
- **Ubicación:** `composer.lock:1297-1298` (`laravel/framework v11.57.0`); `.github/workflows/tests.yml:56-60` (`continue-on-error` en `composer audit`); `config/mail.php:17`
- **Evidencia:** `composer audit --locked` → `Found 4 security vulnerability advisories affecting 1 package`: **CVE-2026-48019** — CRLF injection en la regla `email` por defecto, **HIGH**, afecta `>=11.0.0,<12.0.0` (reportada duplicada como PKSA-3r5d-mb8f-1qw9 y PKSA-mdq4-51ck-6kdq); **GHSA-crmm-hgp2-wgrp** — Signed URL path confusion, Medium (<12.61.1); **CVE-2026-102279** — XSS en Debug Page, Low (<12.69.0).
- **Impacto:** Laravel 11 venció su soporte de seguridad (2026-03-12) y no recibe parches. La regla `email` afectada por el HIGH se usa en login y registro (`AuthController.php:26,123`); la explotabilidad real hoy es limitada (mailer `log`, sin URLs firmadas, `APP_DEBUG=false` en el Dockerfile), pero la deuda es estructural: cualquier advisory futuro queda sin corregir en producción.
- **Solución:** migrar a Laravel ≥12.69 (o 13.x) tras validar compatibilidad con PHP 8.4, spatie/permission y dompdf; y hacer que `composer audit --locked` **bloquee** el CI (quitar `continue-on-error`/`block-insecure: false`).
- **Validación:** `composer audit --locked` sin avisos; `composer show laravel/framework` ≥ v12.69.x; suite + Pint verdes.

#### S10 — Endpoints GET costosos sin throttle (PDF, matriz, CSV)
- **Severidad:** Media · **Confianza:** Alta
- **Ubicación:** `routes/web.php:65` (`/historial/reporte`) y `routes/web.php:134-135` (`admin.validacion`, `admin.validacion.exportar`); `app/Http/Controllers/EmocionController.php:186-193`
- **Evidencia:** el GET del PDF (dompdf del historial completo, sin paginación ni caché), el panel de validación (carga `telemetria_gameplay` completo en memoria para la matriz de confusión) y la exportación CSV no llevan middleware `throttle`.
- **Impacto:** un estudiante autenticado puede encadenar renders dompdf y el admin regenerar matrices/CSV a voluntad: vector de agotamiento de CPU/memoria.
- **Solución:** `throttle:10,1` (o 5/min) a los tres GET y cachear el panel agregado con `Cache::remember`.
- **Validación:** solicitudes repetidas superando el límite devuelven 429 por usuario autenticado.

#### S11 — Cabeceras de seguridad incompletas en nginx (≡ I24 + I25)
- **Severidad:** Baja · **Confianza:** Alta
- **Ubicación:** `nginx.conf:13-17`
- **Evidencia:** presentes `X-Content-Type-Options: nosniff` y `X-Frame-Options: SAMEORIGIN`; **sin CSP** (la app carga Google Fonts y cdnjs sin allowlist), HSTS comentada, y `server_tokens` activo (divulga la versión de nginx en el `Server` header).
- **Impacto:** sin CSP no hay defensa en profundidad ante el XSS residual de S09 (Debug Page), y el navegador permite capacidades (cámara/geolocalización) que la app no usa.
- **Solución:** añadir `Content-Security-Policy` (allowlist de `'self'`, Google Fonts y cdnjs), `Permissions-Policy` restringida, HSTS en la terminación TLS y `server_tokens off;`.
- **Validación:** `curl -I` muestra CSP y Permissions-Policy; el header `Server` no lleva versión.

#### S12 — Defaults de debug y log sensibles; mensaje de excepción crudo en `Log::warning`
- **Severidad:** Baja · **Confianza:** Alta
- **Ubicación:** `.env:5,25` · `.env.example:4,21` (`APP_DEBUG=true`, `LOG_LEVEL=debug`) · `app/Http/Controllers/UsuarioController.php:81`
- **Evidencia:** el despliegue nativo (`scripts/00-laravel-deploy.sh`) y un `.env.example` copiado tal cual dejan debug activo; el único `Log::` explícito adjunta `$e->getMessage()` crudo (si contiene SQL, puede incluir valores identificables) junto al `user_id`.
- **Impacto:** con debug activo, páginas de error con trazas completas para visitantes; logs a nivel debug en producción (ruido y posible PII).
- **Solución:** `APP_DEBUG=false` y `LOG_LEVEL=warning` en producción y en `.env.example`; loguear la clase de excepción en vez del mensaje crudo (o redactarlo).
- **Validación:** un 500 no muestra traza; los logs no contienen SQL/emails.

#### S13 — Enumeración de cuentas en el registro
- **Severidad:** Baja · **Confianza:** Alta
- **Ubicación:** `app/Http/Controllers/AuthController.php:123` (`'correo' => 'required|email|unique:usuarios,correo'`)
- **Evidencia:** el validador distingue «el correo ya está registrado» del resto de errores: cualquier visitante puede comprobar si un correo existe.
- **Impacto:** en una herramienta de salud mental, confirmar la existencia de una cuenta es fuga de información personal de terceros.
- **Solución:** mensaje genérico de alta fallida (p. ej. «si tu correo ya está registrado, entra con él») manteniendo el throttle y el registro de auditoría.
- **Validación:** registrar dos veces el mismo correo nuevo: la segunda respuesta no confirma la existencia.

#### S15 — Política de contraseñas solo por longitud
- **Severidad:** Info · **Confianza:** Alta
- **Ubicación:** `app/Http/Controllers/AuthController.php:124` (`'contrasena' => 'required|min:8|confirmed'`)
- **Evidencia:** sin requisitos de complejidad; el throttle de login (10/min) mitiga fuerza bruta online, pero no hay bloqueo por cuenta ni chequeo de contraseñas comprometidas.
- **Solución:** exigir complejidad mínima o validar contra listas de contraseñas conocidas (k-anonimato HIBP) y rotación.
- **Validación:** registrar con `12345678` es rechazado.

### 8.2 Infraestructura (AUD-I01/I05/I14/I15/I22…I31)

#### I01 — Credenciales de BD Clever Cloud en claro en `.env` local (≡ S14)
- **Severidad:** Media · **Confianza:** Alta
- **Ubicación:** `.env:36-41` (local, no versionado)
- **Evidencia:** bloque comentado con host `bijdefxnozhuuy9tj0ki-mysql.services.clever-cloud.com`, usuario y password (`WwO5JeEW6soQYIewNxba`) en texto plano. Fuera de git (`.gitignore` + `git log --all -S` → 0 resultados).
- **Impacto:** si el `.env` se filtra o comparte (backup, captura, equipo), queda expuesto acceso completo a esa BD si sigue operativa.
- **Solución:** eliminar el bloque comentado del `.env` local y **rotar el password** en la consola de Clever Cloud si el servicio sigue activo.
- **Validación:** `git log --all -S "WwO5JeEW6soQYIewNxba"` → 0 resultados; el string no existe en ningún archivo versionado ni en el `.env` actual.

#### I05 — Factories de Faker sin locale es_ES
- **Severidad:** Baja · **Confianza:** Alta
- **Ubicación:** `.env.example:9` (`APP_FAKER_LOCALE=en_ES`)
- **Evidencia:** `en_ES` no es un locale real de Faker: al copiar el `.env.example`, Faker cae a `en_US` y los seeds/tests generan datos incoherentes con una app en español.
- **Solución:** cambiar a `APP_FAKER_LOCALE=es_ES` en `.env.example` (y `es_MX`/`es_ES` válidos en `.env`/`.env.testing`).
- **Validación:** `tinker --execute="echo app(\Faker\Generator::class)->locale();"` → `es_ES`.

#### I14/I15 — Avances de seguridad de framework sin fix en rama 11 (≡ S09)
- Detalle completo en **S09** (misma causa raíz). Pendiente de decisión de upgrade (B8).

#### I22 — Imágenes base sin pinning (tags flotantes)
- **Severidad:** Baja · **Confianza:** Alta
- **Ubicación:** `Dockerfile:4,16,30` (`node:22-alpine`, `php:8.4-fpm-alpine`, `composer:2`)
- **Evidencia:** un rebuild puede tirar de parches nuevos no probados; reproducibilidad reducida del despliegue.
- **Solución:** pinnear a minor/patch (p. ej. `node:22.14-alpine`, `php:8.4.11-fpm-alpine`, `composer:2.8`) o a digest completo, y documentar la renovación.
- **Validación:** comparar `docker inspect --format '{{.RepoDigests}}'` entre builds.

#### I23 — Contenedor se ejecuta como root (sin `USER`)
- **Severidad:** Baja · **Confianza:** Media
- **Ubicación:** `Dockerfile:65` (ENTRYPOINT) — sin directiva `USER`; `chown www-data` en 49-50
- **Evidencia:** `config:cache`, `migrate --force` y supervisord corren como root; las peticiones HTTP las sirve php-fpm como `www-data`, pero un compromiso vía CLI/supervisor da root en el contenedor.
- **Solución:** `USER www-data` al final del Dockerfile (ajustando el ENTRYPOINT y el puerto 80 → 8080 o capability apropiada).
- **Validación:** `docker run --rm <imagen> id -u` → 82 (www-data).

#### I24 — Sin Content-Security-Policy ni Permissions-Policy (≡ S11)
- Detalle completo en **S11**.

#### I25 — `server_tokens` activo (≡ S11)
- Detalle completo en **S11**.

#### I26 — `display_errors` activo por defecto en la imagen PHP
- **Severidad:** Media · **Confianza:** Alta
- **Ubicación:** `docker/php.ini:1-13`
- **Evidencia:** la imagen `php:8.4-fpm-alpine` no trae `php.ini` activo y el default compilado es `display_errors=On`, `log_errors=Off`; `docker/php.ini` no lo desactiva.
- **Impacto:** un warning/notice puede volcarse en el cuerpo de la respuesta HTTP o perderse sin log, justo en la superficie que S09 deja con huecos.
- **Solución:** en `docker/php.ini`: `display_errors = Off`, `display_startup_errors = Off`, `log_errors = On`, `error_reporting = E_ALL`.
- **Validación:** `docker run --rm <imagen> php -r "var_dump(ini_get('display_errors'));"` → `"0"`; un error provocado no aparece en la respuesta HTTP.

#### I27 — `LOG_LEVEL` sin definir en el contenedor (queda en debug)
- **Severidad:** Baja · **Confianza:** Alta
- **Ubicación:** `Dockerfile:56-58` (`ENV LOG_CHANNEL=stderr`, sin `LOG_LEVEL`) · `config/logging.php:99` (`env('LOG_LEVEL','debug')`)
- **Impacto:** logs a nivel debug hacia stderr en producción: ruido, coste y mayor superficie de fuga de contexto.
- **Solución:** `ENV LOG_LEVEL=info` en el Dockerfile (o en runtime de Clever Cloud) y `LOG_LEVEL=warning` en `.env.example` (ver S12).
- **Validación:** un log de nivel debug no aparece en `docker logs`.

#### I28 — supervisord sin `stopasgroup`/`killsignal`
- **Severidad:** Baja · **Confianza:** Media
- **Ubicación:** `docker/supervisord.conf:9-27`
- **Evidencia:** `[program:php-fpm]` y `[program:nginx]` sin `stopasgroup=true` ni `killsignal`; en `docker stop` solo recibe SIGTERM supervisord (PID 1).
- **Impacto:** paradas sucias con árboles de procesos sin apagar (nginx necesita SIGQUIT para apagado elegante): conexiones cortadas y posibles zombies en reinicios rápidos.
- **Solución:** `stopasgroup=true` + `killsignal=SIGTERM` (SIGQUIT para nginx) en ambos programas.
- **Validación:** `docker stop` con una petición en curso termina en `stopwaitsecs` sin huérfanos.

#### I29 — APP_KEY compartible entre entornos y CACHE_PREFIX derivado de APP_NAME
- **Severidad:** Info · **Confianza:** Media
- **Ubicación:** `.env:4` · `config/cache.php:18,115`
- **Evidencia:** `config/cache.php` es estándar (sin rutas huérfanas); el prefijo de caché deriva de `APP_NAME`, no del entorno, y la APP_KEY local es fácil de propagar copiando el `.env`.
- **Solución:** `php artisan key:generate` único por entorno (staging/prod nunca reutiliza la de local); `CACHE_PREFIX` por entorno si comparten backend.
- **Validación:** comparar APP_KEY entre entornos; inspeccionar prefijos de claves.

#### I30 — Logs de nginx no salen a stdout/stderr
- **Severidad:** Info · **Confianza:** Media
- **Ubicación:** `nginx.conf:1-39` (sin `access_log`/`error_log` a /dev/stdout) · `docker/supervisord.conf:19-27`
- **Evidencia:** la config por defecto escribe en `/var/log/nginx/*.log` (efímeros); la consola del orquestador solo ve php-fpm/stderr.
- **Solución:** `access_log /dev/stdout main;` y `error_log /dev/stderr warn;` en `nginx.conf`.
- **Validación:** una petición de prueba aparece en `docker logs`.

#### I31 — Desincronización de versiones: vendor 13.5.0 vs composer ^11.0 / lock v11.57.0
- **Severidad:** Media · **Confianza:** Alta
- **Ubicación:** `composer.json:11` (`^11.0`) · `composer.lock:1298` (`v11.57.0`) · `vendor/` (instalado 13.5.0)
- **Evidencia:** `php artisan --version` → **Laravel Framework 13.5.0** con `composer.json` en `^11.0` y `composer.lock` en `v11.57.0` (verificado el 11-oct-2026 tras un `composer update` revertido con git que dejó el `vendor` en 13.5.0). El `.env` local apunta a MySQL que no estaba corriendo (500 de sesión, resuelto en runtime; ver Apéndice B).
- **Impacto:** la app corre hoy sobre 13.5.0 aunque el repo declara y audita 11; cualquier `composer install/update` fallará (constraint incompatible) o degradará el vendor; la auditoría de este documento corresponde a Laravel 11.
- **Solución:** **decidir la versión objetivo**: re-sincronizar a 11 (`composer install`) o declarar `laravel/framework: ^13.0` y re-auditar. Sin autorización no se modifica (B8).
- **Validación:** `php artisan --version` coincide con el constraint de `composer.json`; `composer validate` sin errores; suite verde.

### 8.3 Datos y UX (AUD-D03/D16…D21)

- **D03** — Vocabulario de emociones inconsistente (enum 12 casos vs 9 valores del registro diario; fallback `ucfirst` sin tildar). **Media / Alta.** Detalle en §6.
- **D16** — Ficha clínica del psicólogo con claves crudas (`melancolia`) en vez de `EmocionEnum::etiqueta()`. **Media / Alta.** Detalle en §6.
- **D17** — Nombre de archivo del PDF con jerga «Neural» (`Reporte_Neural_S-Emotion_…`). **Baja / Alta.** Detalle en §6.
- **D18** — Rol mostrado como clave cruda («estudiante») en cabecera y perfil. **Baja / Alta.** Detalle en §6.
- **D19** — `cascadeOnDelete` de `profesional_id` destruye el historial de consentimientos ajeno al borrar una cuenta profesional. **Media / Alta.** Detalle en §6.
- **D20** — `exists:registros_emociones,id` global permite sondeos de existencia de registros ajenos. **Baja / Alta.** Detalle en §6.
- **D21** — «Borrar todo» solo elimina registros diarios; el derecho de «Eliminar tu cuenta» de la política no tiene flujo autogestionado. **Baja / Media.** Detalle en §6.

---

## Apéndice B — Intervención de runtime 11-oct-2026 (entorno local)

Fue necesario resolver en caliente un 500 recurrente en `127.0.0.1:8000` (QueryException `SQLSTATE[HY000][2002] … Connection refused` en `DatabaseSessionHandler`):

1. **Causa:** el `.env` local apunta a MySQL (`127.0.0.1:3306`, BD `emociones`, driver de sesión/caché/cola `database` por defecto) y **MySQL no estaba corriendo** (sin servicio instalado, puerto 3306 cerrado).
2. **Acción (reversible, sin tocar el repo ni los datos):** arranque de `C:\xampp\mysql\bin\mysqld.exe` (datadir `C:\xampp\mysql\data`, `my.ini` correcto). Verificado: puerto 3306 en escucha, `Schema::hasTable('sessions')` → OK, `GET /` y `GET /login` → **200 OK**.
3. **Nota local:** la base `performance_schema` no está inicializada en esta instalación XAMPP; solo afecta al comando `php artisan db:show` (métricas), no a la app.
4. **Pendiente de decisión:** versión objetivo de Laravel (I31) y si se mantiene MySQL arrancado como servicio o se pasa a SQLite en local.

---

## Apéndice A — Trazabilidad de commits

| Commit | Contenido |
|---|---|
| `91f4102` | ci: despliegue PHP 8.4 (nginx/supervisor), proxies de confianza y CI — incl. `delete .env.testing` |
| `5b28ffb` | fix(security): inyección CSV, cookie de sesión segura, throttles y transacciones atómicas |
| `c378a19` | fix(ux): lenguaje claro, etiquetas de emociones y pantallas de error amigables |
| `6652589` | docs: README del proyecto y documentación técnica |