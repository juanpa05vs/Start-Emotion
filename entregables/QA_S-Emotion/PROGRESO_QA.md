# PROGRESO_QA — Ejecución de Casos de Prueba S-Emotion

- **Informe base:** `entregables/QA_S-Emotion/Diseno_Casos_de_Prueba_S-Emotion.docx`
- **Entorno de ejecución:** servidor aislado `http://127.0.0.1:8123`
- **Base de datos:** SQLite aislada en `C:\Users\juanp\Start-Emotion\.qa-runtime\qa_s_emotion.sqlite`
  (nunca MySQL local ni Clever Cloud)
- **Intérprete:** `C:\php84\php.exe` (PHP 8.4.26)
- **Fecha de ejecución:** 2026-10-15
- **Secrets:** ningún archivo de evidencia contiene contraseñas, cookies, tokens ni `.env`.

## Último avance registrado

- **Último caso terminado:** CP-30
- **Último bloque:** CP-19 a CP-30 (seguridad, privacidad, usabilidad y rendimiento)
- **Punto de reanudación:** ninguno — catálogo completo ejecutado.

## Resumen por estado

| Estado | Cantidad | Casos |
|--------|----------|-------|
| APROBADO | 30 | CP-01 … CP-30 |
| FALLIDO | 0 | — |
| BLOQUEADO | 0 | — |
| NO EJECUTADO | 0 | — |

## Casos ejecutados

| Caso | Nombre | Estado |
|------|--------|--------|
| CP-01 | Registro con datos válidos | APROBADO |
| CP-02 | Registro con campos obligatorios vacíos | APROBADO |
| CP-03 | Registro con correo duplicado | APROBADO |
| CP-04 | Inicio de sesión con credenciales válidas | APROBADO |
| CP-05 | Inicio de sesión con contraseña incorrecta | APROBADO |
| CP-06 | Cierre de sesión | APROBADO |
| CP-07 | Registro emocional con datos válidos | APROBADO |
| CP-08 | Intensidad emocional mínima | APROBADO |
| CP-09 | Intensidad emocional máxima | APROBADO |
| CP-10 | Intensidad fuera de rango | APROBADO |
| CP-11 | Formulario emocional incompleto | APROBADO |
| CP-12 | Consulta del historial emocional | APROBADO |
| CP-13 | Historial sin registros | APROBADO |
| CP-14 | Acceso al cuestionario SISCO | APROBADO |
| CP-15 | Cuestionario con respuestas faltantes | APROBADO |
| CP-16 | Envío de evaluación completa | APROBADO |
| CP-17 | Ingreso a minijuego interactivo | APROBADO |
| CP-18 | Interrupción de actividad | APROBADO |
| CP-19 | Estudiante intenta acceder a datos ajenos | APROBADO |
| CP-20 | Profesional autorizado consulta datos compartidos | APROBADO |
| CP-21 | Profesional sin autorización | APROBADO |
| CP-22 | Revocación del consentimiento | APROBADO |
| CP-23 | Rol no autorizado accede a administración | APROBADO |
| CP-24 | Acceso sin autenticación | APROBADO |
| CP-25 | Formulario bajo HTTPS | APROBADO (limitación declarada) |
| CP-26 | Protección CSRF | APROBADO |
| CP-27 | Límite de intentos de login | APROBADO |
| CP-28 | Diseño responsivo 360/390/768/1024 | APROBADO |
| CP-29 | Navegación con teclado | APROBADO |
| CP-30 | Tiempo de respuesta | APROBADO (limitación declarada) |

## Bloqueos

- Ninguno.

## Limitaciones y decisiones de entorno

- Escala de intensidad real **1–100** (no 0–100); CP-08 = 1 y CP-10 = 0/101.
- **CP-25**: no hay TLS real en local; se validó con la cabecera
  `X-Forwarded-Proto: https` (simulación de proxy), no con un certificado real.
- **CP-27**: se verificó el 429 y también la liberación de la ventana (62 s).
- **CP-28**: sin emulación de dispositivo; se usaron iframes del mismo origen a
  360/390/768/1024 px para que se apliquen las media queries reales.
- **CP-30**: el catálogo no define umbral numérico; se usó < 1000 ms como
  criterio pragmático.
- Datos ficticios: estudiantes A/B/C, profesionales 1/2 y administrador.
