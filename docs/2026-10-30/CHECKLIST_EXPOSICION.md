# Lista de verificación — exposición del 30 de octubre de 2026

**Proyecto:** Start-Emotion (S-Emotion)  
**Duración:** 5 minutos  
**Carpeta base:** `docs/2026-10-30/`

---

## 1. Antes de la exposición

- [ ] Abrir `docs/2026-10-30/PRESENTACION_VALIDACION_30_OCTUBRE.pptx`.
- [ ] Abrir `docs/2026-10-30/INFORME_VALIDACION_30_OCTUBRE.md` (secciones 1, 6, 7).
- [ ] Abrir `docs/2026-10-30/evidencias/full_after.log` y `junit_after.xml`.
- [ ] Tener a mano `docs/2026-10-30/GUIA_EXPOSICION_30_OCTUBRE.md`.
- [ ] Cerrar pestañas personales y notificaciones.
- [ ] No mostrar `.env`, claves ni datos reales.

## 2. Lo que se debe mostrar, en orden

1. **Portada de la presentación** — título y resultado global.
2. **Diapositiva 5 (Resultados)** — 687 pruebas, 4357 aserciones, 0 fallos.
3. **Diapositiva 6 (Matemática)** — fórmula del estrés y del SISCO.
4. **Diapositiva 7 (Severidad)** — cortes 40/70 y precedencia.
5. **Diapositiva 8 (Correcciones)** — D-01 y D-02.
6. **Diapositiva 9 (Evidencias)** — rutas de logs y JUnit.
7. **Diapositiva 10 (Limitaciones)** — H-01 a H-09.
8. **Diapositiva 11 (Conclusiones)** — frase de cierre.

## 3. Archivos a abrir si el docente pide prueba

| Petición | Archivo a abrir |
|---|---|
| “¿Cómo sabes que pasa?” | `docs/2026-10-30/evidencias/junit_after.xml` |
| “¿Cuántas pruebas nuevas?” | `docs/2026-10-30/evidencias/nuevas_after.log` |
| “¿Qué defectos?” | `docs/2026-10-30/INFORME_VALIDACION_30_OCTUBRE.md`, sección 6 |
| “¿Qué hallazgos quedan abiertos?” | Sección 7 del informe (H-01 a H-09) |
| “¿La fórmula?” | Sección 4.3 y 4.4 del informe |
| “¿El CSV?” | `docs/2026-10-30/evidencias/demo_export.csv` |
| “¿La captura?” | `docs/2026-10-30/evidencias/login.png` |

## 4. Demo en vivo (opcional, 30–45 s)

Si el entorno local está disponible:

1. Registrar una cuenta de estudiante.
2. Registrar “ira” con energía 100 y contexto “Exámenes” → estrés 100, Crítico.
3. Abrir la encuesta SISCO y mostrar el resultado (índice global y nivel).
4. Como administrador, abrir “Validación” y exportar CSV.

Si no hay entorno, explicar el flujo con el diagrama de tres roles y mostrar los logs.

## 5. Frases de cierre recomendadas

- “El sistema implementa de forma consistente las reglas definidas por el equipo; la validez clínica de esas reglas está pendiente de revisión.”
- “El clasificador es un ensamble determinista de reglas, no un modelo entrenado.”
- “El semáforo diario y el SISCO son dos escalas distintas aunque compartan cortes.”

## 6. Lo que NO se debe decir

- “Modelo de inteligencia artificial entrenado”.
- “Instrumento psicológico validado”.
- “Anónimo” (decir “pseudonimizado con HMAC”).
- “100 % de cobertura” (decir “687 pruebas, 4357 aserciones, 0 fallos”).

## 7. Verificación final antes de empezar

- [ ] Presentación abre sin errores.
- [ ] Informe abre sin errores.
- [ ] Logs y JUnit accesibles.
- [ ] No hay datos personales visibles.
- [ ] No hay pestañas de producción abiertas.
