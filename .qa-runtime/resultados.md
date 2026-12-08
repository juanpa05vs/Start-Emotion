# Registro de ejecución QA — S-Emotion (bitácora de trabajo)

Entorno: servidor aislado `http://127.0.0.1:8123`, BD SQLite aislada
`.qa-runtime/qa_s_emotion.sqlite` (copia de la BD QA; nunca MySQL/Clever Cloud).
Fecha de ejecución: 2026-10-15.

---

## CP-01 · Registro con datos válidos — APROBADO
- Estudiante A (`estudiante.prueba@example.com`, id 6) creado desde la interfaz real.
- Evidencia: `CP-01/CP-01_01_formulario_llenado.png`, `CP-01/CP-01_02_dashboard_tras_registro.png`.
- DB: `usuarios` pasa de 5 (sembrados) a 6.

## CP-02 · Registro con campos obligatorios vacíos — APROBADO
- Cliente: al pulsar «Crear mi cuenta» con todo vacío, el navegador bloquea el envío
  (6 campos `:invalid`, mensaje «Completa este campo»). La página no navega.
- Servidor: POST /registrar saltando la validación nativa (novalidate) → redirección de
  vuelta a /registrar con errores: «Falta tu nombre.», «Falta tu edad.»,
  «Falta el correo electrónico.», «Falta la contraseña.».
- DB: `usuarios` sigue en 6 → no se creó cuenta incompleta.
- Evidencia: `CP-02/CP-02_01_formulario_vacio.png`, `CP-02/CP-02_02_errores_servidor.png`.
