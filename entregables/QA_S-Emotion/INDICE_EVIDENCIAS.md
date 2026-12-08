# ÍNDICE DE EVIDENCIAS — QA S-Emotion

Todas las rutas son relativas a `entregables/QA_S-Emotion/Evidencias/`.
Cada archivo se generó en el entorno aislado (SQLite QA en `.qa-runtime/`).
Ningún archivo contiene credenciales, tokens, cookies ni `.env`.

## CP-01 — Registro con datos válidos
- `CP-01/CP-01_01_formulario_llenado.png` — Formulario de registro completado.
- `CP-01/CP-01_02_dashboard_tras_registro.png` — Panel tras crear la cuenta.

## CP-02 — Registro con campos vacíos
- `CP-02/CP-02_01_formulario_vacio.png` — Formulario vacío.
- `CP-02/CP-02_02_errores_servidor.png` — Errores de validación del servidor.

## CP-03 — Correo duplicado
- `CP-03/CP-03_01_formulario_rellenado.png` — Registro con correo existente.
- `CP-03/CP-03_02_error_correo_duplicado.png` — Mensaje de correo duplicado.

## CP-04 — Login válido
- `CP-04/CP-04_01_dashboard_estudiante_A.png` — Panel tras login válido.

## CP-05 — Contraseña incorrecta
- `CP-05/CP-05_01_credenciales_invalidas.png` — Rechazo de credenciales.

## CP-06 — Cierre de sesión
- `CP-06/CP-06_01_login_tras_logout.png` — Pantalla de login tras cerrar sesión.

## CP-07 — Registro emocional válido
- `CP-07/CP-07_01_registro_emocion_valido.png` — Registro guardado.

## CP-08 — Intensidad mínima (1)
- `CP-08/CP-08_01_intensidad_minima_1.png` — Registro con energía = 1.

## CP-09 — Intensidad máxima (100)
- `CP-09/CP-09_01_intensidad_maxima_100.png` — Registro con energía = 100.

## CP-10 — Intensidad fuera de rango
- `CP-10/CP-10_evidencia_tecnica.txt` — HTTP 422 para energia 0 y 101.

## CP-11 — Formulario emocional incompleto
- `CP-11/CP-11_evidencia_tecnica.txt` — HTTP 422 con campos faltantes.

## CP-12 — Historial emocional
- `CP-12/CP-12_01_historial_tres_registros.png` — Historial con 3 registros.

## CP-13 — Historial vacío
- `CP-13/CP-13_01_historial_vacio.png` — Estado vacío.

## CP-14 — Acceso al cuestionario SISCO
- `CP-14/CP-14_01_cuestionario_sisco.png` — Cuestionario cargado.

## CP-15 — Cuestionario incompleto
- `CP-15/CP-15_evidencia_tecnica.txt` — HTTP 422 por reactivos faltantes.

## CP-16 — Envío completo de evaluación
- `CP-16/CP-16_01_evaluacion_guardada.png` — Confirmación del envío.

## CP-17 — Minijuego
- `CP-17/CP-17_01_lista_actividades.png` — Listado de actividades.
- `CP-17/CP-17_02_minijuego_activo.png` — Minijuego "Código Anómalo" en ejecución.

## CP-18 — Interrupción de actividad
- `CP-18/CP-18_01_estado_tras_interrupcion.png` — Estado consistente tras recargar.

## CP-19 — Acceso a datos ajenos
- `CP-19/CP-19_evidencia_tecnica.txt` — 404/403 y datos de la Estudiante B intactos.

## CP-20 — Profesional autorizado
- `CP-20/CP-20_01_invitacion_generada.png` — Código de invitación generado por P1.
- `CP-20/CP-20_02_consentimiento_otorgado.png` — A otorga el consentimiento.
- `CP-20/CP-20_03_ficha_paciente.png` — Ficha de A con sus registros compartidos.
- `CP-20/CP-20_evidencia_tecnica.txt` — Detalle del flujo y verificación en BD.

## CP-21 — Profesional sin autorización
- `CP-21/CP-21_01_acceso_denegado.png` — Página 403 al abrir una ficha ajena.
- `CP-21/CP-21_evidencia_tecnica.txt` — Detalle de la denegación.

## CP-22 — Revocación del consentimiento
- `CP-22/CP-22_01_consentimiento_revocado.png` — Confirmación de la revocación.
- `CP-22/CP-22_02_profesional_sin_acceso.png` — P1 sin pacientes tras la revocación.
- `CP-22/CP-22_evidencia_tecnica.txt` — Detalle y verificación en BD.

## CP-23 — Rol no autorizado (administración)
- `CP-23/CP-23_evidencia_tecnica.txt` — 403 en rutas de administración.

## CP-24 — Acceso sin autenticación
- `CP-24/CP-24_01_redireccion_login.png` — Redirección a login.
- `CP-24/CP-24_evidencia_tecnica.txt` — Lista de rutas protegidas redirigidas.

## CP-25 — Formulario bajo HTTPS
- `CP-25/CP-25_evidencia_tecnica.txt` — Verificación por `X-Forwarded-Proto` (limitación declarada).

## CP-26 — Protección CSRF
- `CP-26/CP-26_evidencia_tecnica.txt` — 419 sin token / token inválido.

## CP-27 — Límite de intentos de login
- `CP-27/CP-27_01_limite_solicitudes.png` — Página "429 · Un momento".
- `CP-27/CP-27_evidencia_tecnica.txt` — 429 y liberación de la ventana.

## CP-28 — Diseño responsivo
- `CP-28/CP-28_01_responsive_login.png` — Login a 360/390/768/1024 px.
- `CP-28/CP-28_02_responsive_dashboard.png` — Dashboard a 360/390/768/1024 px.
- `CP-28/CP-28_evidencia_tecnica.txt` — Mediciones de desbordamiento.

## CP-29 — Navegación con teclado
- `CP-29/CP-29_01_foco_teclado.png` — Foco visible en el campo de correo.
- `CP-29/CP-29_evidencia_tecnica.txt` — Orden de tabulación y foco.

## CP-30 — Tiempo de respuesta
- `CP-30/CP-30_evidencia_tecnica.txt` — Latencias secuenciales y concurrentes.
