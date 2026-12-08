# Validación técnica — 30 de octubre de 2026

Carpeta de entrega de la validación local de Start-Emotion (S-Emotion).

**Estado global:** APROBADO CON OBSERVACIONES  
**Resultado:** 687 pruebas / 4357 aserciones / 0 fallos / 0 errores / 0 omitidas  
**Alcance:** controladores, registro/login y matemática de estrés, severidad y clasificación emocional.

---

## Contenido

| Archivo | Para qué sirve | Empezar por |
|---|---|---|
| [`INFORME_VALIDACION_30_OCTUBRE.md`](INFORME_VALIDACION_30_OCTUBRE.md) | Informe técnico completo: método, fórmulas, trazabilidad, defectos, hallazgos y revisión manual | Secciones 1, 6 y 7 |
| [`GUIA_EXPOSICION_30_OCTUBRE.md`](GUIA_EXPOSICION_30_OCTUBRE.md) | Guion de 5 minutos, números clave y 17 preguntas probables | Sección 2 (guion) |
| [`CHECKLIST_EXPOSICION.md`](CHECKLIST_EXPOSICION.md) | Lista de verificación para la exposición | Sección 2 |
| [`PRESENTACION_VALIDACION_30_OCTUBRE.pptx`](PRESENTACION_VALIDACION_30_OCTUBRE.pptx) | Presentación académica (13 diapositivas) con notas del expositor | Abrir en PowerPoint |
| [`evidencias/full_after.log`](evidencias/full_after.log) | Salida real de la suite completa | Final del archivo |
| [`evidencias/unit_after.log`](evidencias/unit_after.log) | Salida real de la suite Unit | Final del archivo |
| [`evidencias/feature_after.log`](evidencias/feature_after.log) | Salida real de la suite Feature | Final del archivo |
| [`evidencias/nuevas_after.log`](evidencias/nuevas_after.log) | Salida real de las 9 pruebas nuevas | Final del archivo |
| [`evidencias/junit_after.xml`](evidencias/junit_after.xml) | Resultado estructurado de las 687 pruebas | Buscar `testsuite` |
| [`evidencias/login.png`](evidencias/login.png) | Captura real de la pantalla de login | — |
| [`evidencias/demo_export.csv`](evidencias/demo_export.csv) | Exportación CSV administrativa (6 muestras sintéticas) | — |

---

## Lectura rápida del resultado

```text
Tests:    261 deprecated, 426 passed (4357 assertions)
Duration: 47.62s
exit=0
```

- Las 261 marcadas `deprecated` son pruebas Feature que arrancan Laravel y reciben un aviso de PHP 8.5 por una constante de PDO usada dentro de `vendor/`. **No son fallos.**
- Las 426 Unit pasan sin aviso.
- El total real es **687 pruebas** y **4357 aserciones**.

---

## Defectos corregidos

| ID | Archivo | Corrección |
|---|---|---|
| D-01 | `app/Http/Controllers/EmocionController.php` | Acotar el estrés a `[0, 100]` en ambas ramas |
| D-02 | `app/Http/Controllers/ValidacionCientificaController.php` | Detectar fórmulas CSV tras espacios, tabuladores o saltos iniciales |

Ambos tienen prueba de regresión y están detallados en la sección 6 del informe.

---

## Reproducir la validación

```powershell
php artisan config:clear
php -d error_reporting=8191 artisan test --no-coverage --log-junit .qa-runtime\junit_after.xml
```

Suites por separado:

```powershell
php -d error_reporting=8191 artisan test --testsuite=Unit --no-coverage
php -d error_reporting=8191 artisan test --testsuite=Feature --no-coverage
```

> La suite usa SQLite `:memory:` y `tests/TestCase.php` aborta si la base no es desechable. No requiere la base de producción.

---

## Evidencia pendiente (revisión manual)

No se incluyen capturas inventadas. Cuando se realicen, guardarlas aquí con estos nombres:

| Archivo | Qué debe mostrar | Tarea del informe |
|---|---|---|
| `evidencias/login.png` | Login y registro de los 3 roles | M-01, M-02 |
| `evidencias/dashboard.png` | Registro de emoción y semáforo | M-03 |
| `evidencias/sisco.png` | Cuestionario y resumen SISCO | M-04 |
| `evidencias/csv.png` | CSV abierto en Excel/Sheets | M-06 |
| `evidencias/validacion.png` | Panel de validación científica | M-07 |
| `evidencias/reporte.pdf` | PDF generado desde el historial | M-05 |

La lista completa de revisiones manuales (M-01 a M-12) está en la sección 10 del informe.

---

## Límites explícitos

- No se usó producción, no se desplegó y no se hizo `git push`.
- No se modificó el historial de Git.
- No se tocó `bootstrap/app.php`: ya tenía cambios previos del equipo.
- La validez clínica de pesos, cortes y mensajes **no** se validó; queda como decisión del equipo de psicología.
- El “Random Forest” es un ensamble determinista de reglas, no un modelo entrenado.
