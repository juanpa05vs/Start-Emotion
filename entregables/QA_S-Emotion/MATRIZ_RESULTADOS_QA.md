# MATRIZ DE RESULTADOS DE EJECUCIÓN QA — S-Emotion

Entorno: `http://127.0.0.1:8123` (Laravel 11, PHP 8.4.26, SQLite aislada `.qa-runtime/qa_s_emotion.sqlite`).
Fecha: 2026-10-15.
Estados permitidos: **APROBADO / FALLIDO / BLOQUEADO / NO EJECUTADO**.

| ID | Nombre | Resultado esperado | Resultado obtenido | Estado | Evidencia |
|----|--------|--------------------|--------------------|--------|-----------|
| CP-01 | Registro válido | Cuenta creada y acceso al panel | Estudiante A (id 6) creada por la UI y redirigida al panel | APROBADO | `CP-01/*` |
| CP-02 | Registro vacío | Bloqueo/errores sin crear cuenta | Cliente + servidor rechazan; conteo de usuarios intacto | APROBADO | `CP-02/*` |
| CP-03 | Correo duplicado | Rechazo y sin segundo registro | Mensaje de correo duplicado; `correo` único en BD | APROBADO | `CP-03/*` |
| CP-04 | Login válido | Entrada al panel | Redirección a `/dashboard` con sesión válida | APROBADO | `CP-04/*` |
| CP-05 | Contraseña incorrecta | Rechazo | "Las credenciales no coinciden…" | APROBADO | `CP-05/*` |
| CP-06 | Cierre de sesión | Sesión invalidada | `/dashboard` redirige a `/login` | APROBADO | `CP-06/*` |
| CP-07 | Registro emocional válido | Persistencia y propiedad | Fila id 2 (ansioso, 50) de user 6 | APROBADO | `CP-07/*` |
| CP-08 | Intensidad mínima | 1 válido y guardado | Fila id 3 `energia=1` | APROBADO | `CP-08/*` |
| CP-09 | Intensidad máxima | 100 válido y guardado | Fila id 4 `energia=100` | APROBADO | `CP-09/*` |
| CP-10 | Fuera de rango | Rechazo de 0/101 | HTTP 422 "La energía va de 1 a 100" | APROBADO | `CP-10/*` |
| CP-11 | Formulario incompleto | Errores y sin persistencia | HTTP 422 con campos faltantes; sin fila | APROBADO | `CP-11/*` |
| CP-12 | Historial | Listados correctos | 3 filas en orden descendente | APROBADO | `CP-12/*` |
| CP-13 | Historial vacío | Estado vacío claro | "Todavía no hay registros" | APROBADO | `CP-13/*` |
| CP-14 | Cuestionario SISCO | Vista cargada | "Encuesta de estrés", 52 inputs, 10 reactivos | APROBADO | `CP-14/*` |
| CP-15 | Faltan respuestas | Rechazo, sin evaluación | HTTP 422 por 9 reactivos faltantes; sin fila | APROBADO | `CP-15/*` |
| CP-16 | Envío completo | Persistencia | Evaluación id 1 (user 2, SISCO, global 38, bajo) | APROBADO | `CP-16/*` |
| CP-17 | Minijuego | Carga e interacción | Lista + "Código Anómalo" con controles operativos | APROBADO | `CP-17/*` |
| CP-18 | Interrupción | Estado consistente | Tras recargar: puntaje 100, tiempo 60, sin corrupción | APROBADO | `CP-18/*` |
| CP-19 | Acceso a datos ajenos | Rechazo | DELETE `/emociones/1`→404; `/psicologia/pacientes/1`→403; `/usuarios`→403; datos de B intactos | APROBADO | `CP-19/*` |
| CP-20 | Profesional autorizado | Ve solo lo compartido | Invitación `9APMKTQP`; consent id 2; P1 ve solo los 3 registros de A | APROBADO | `CP-20/*` |
| CP-21 | Profesional sin autorización | Bloqueo | `GET /psicologia/pacientes/1` (B↔P2) → 403 | APROBADO | `CP-21/*` |
| CP-22 | Revocación | Se retira el acceso | Consent id 2 revocado; P1 sin pacientes y `/pacientes/2`→403 | APROBADO | `CP-22/*` |
| CP-23 | Rol no autorizado admin | Denegado en servidor | `/usuarios`, `/admin/feedback`, `/admin/validacion-cientifica` → 403 | APROBADO | `CP-23/*` |
| CP-24 | Ruta sin autenticación | Redirige a login | 7 rutas protegidas → `/login` | APROBADO | `CP-24/*` |
| CP-25 | Formulario HTTPS | Sin envío inseguro | Con `X-Forwarded-Proto: https` el action es https | APROBADO¹ | `CP-25/*` |
| CP-26 | Protección CSRF | Rechazo 419 | POST sin token / token inválido → 419 | APROBADO | `CP-26/*` |
| CP-27 | Límite de intentos | Límite y liberación | 1-10→200, 11-12→429 (Retry-After 49); liberado tras 62 s | APROBADO | `CP-27/*` |
| CP-28 | Responsive | Accesible 360/390/768/1024 | Sin desbordamiento horizontal en login y dashboard | APROBADO | `CP-28/*` |
| CP-29 | Navegación con teclado | Orden y foco | Orden lógico de 8 controles con foco visible | APROBADO | `CP-29/*` |
| CP-30 | Respuesta bajo carga | Bajo umbral | 26-48 ms/respuesta; 30 concurrentes en 695 ms, 0 errores | APROBADO² | `CP-30/*` |

¹ **Limitación CP-25:** verificación por cabecera de proxy; no hay certificado TLS real en el entorno local.
² **Limitación CP-30:** el catálogo no define umbral numérico; se usó < 1000 ms como criterio pragmático.

**Totales: 30 APROBADO · 0 FALLIDO · 0 BLOQUEADO · 0 NO EJECUTADO (30/30).**
