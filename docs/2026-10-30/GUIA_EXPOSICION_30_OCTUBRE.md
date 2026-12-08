# Guía de exposición — 30 de octubre de 2026

**Proyecto:** Start-Emotion (S-Emotion)  
**Duración objetivo:** 5 minutos  
**Soporte principal:** `docs/2026-10-30/INFORME_VALIDACION_30_OCTUBRE.md`  
**Evidencia para mostrar si preguntan:** `docs/2026-10-30/evidencias/`

> Regla de oro para toda la exposición: **“el sistema implementa de forma consistente las reglas definidas por el equipo; la validez clínica de esas reglas está pendiente de revisión”**. No afirmar que es un instrumento clínico validado.

---

## 1. Antes de empezar (checklist de 2 minutos)

- [ ] Tener abierta la terminal en `C:\Users\juanp\Start-Emotion`.
- [ ] Tener abierto el informe en `docs/2026-10-30/INFORME_VALIDACION_30_OCTUBRE.md`.
- [ ] Tener a mano `docs/2026-10-30/evidencias/full_after.log`.
- [ ] Si se hará demo: `php artisan serve` funcionando y una cuenta de estudiante creada.
- [ ] Cerrar notificaciones y pestañas personales.
- [ ] No mostrar `.env`, claves, correos reales ni datos de personas.

**Frases que NO se deben decir**

| No decir | Decir |
|---|---|
| “Modelo de inteligencia artificial entrenado” | “Clasificador determinista de reglas” |
| “Instrumento psicológico validado” | “Implementación de reglas definidas por el equipo, pendiente de validación clínica” |
| “Anónimo” | “Pseudonimizado con HMAC” |
| “100 % de cobertura” | “687 pruebas, 4357 aserciones, 0 fallos” |
| “El SISCO mide lo mismo que el semáforo” | “Son dos escalas distintas; no se comparan” |

---

## 2. Guion minuto a minuto

### 0:00 – 0:20 · Apertura

> “Buenos días. Voy a presentar la validación técnica de Start-Emotion, una aplicación Laravel para el registro emocional de estudiantes. En cinco minutos cubro tres cosas: qué verifiqué, qué encontré y qué queda pendiente.”

**Gestos:** señalar el título del informe. No empezar con la biografía ni con la arquitectura.

---

### 0:20 – 0:50 · Objetivo y alcance

> “La validación tuvo tres frentes: los controladores, el registro y login, y la lógica matemática de estrés, severidad y clasificación. Trabajé solo en local, sin tocar la base de datos de producción, sin desplegar y sin hacer `git push`. La suite de pruebas corre sobre SQLite en memoria.”

**Dato para decir:** “No modifiqué `bootstrap/app.php` porque ya tenía cambios del equipo; lo dejé intacto.”

---

### 0:50 – 1:35 · Cómo está construido

> “El flujo es: el estudiante se registra, inicia sesión y entra a su espacio de autoobservación. Ahí registra una emoción diaria, completa el cuestionario SISCO y accede a minijuegos. El psicólogo solo ve pacientes que dieron consentimiento; el administrador gestiona cuentas y no ve datos clínicos. Esa separación está forzada por middleware y por roles, no solo por la interfaz.”

**Si hay pizarra o diapositiva, dibujar tres cajas:**

```text
Estudiante  →  autoobservación (dashboard, emociones, SISCO, minijuegos)
Psicólogo   →  pacientes con consentimiento
Administrador → cuentas, feedback, validación científica
```

**Frase clave:** “El administrador no entra al dashboard y el estudiante no entra a administración: hay pruebas que fijan ambos 403.”

---

### 1:35 – 2:25 · Registro y login

> “El registro valida correo único, confirmación de contraseña, longitud mínima y edad. La contraseña se guarda con `Hash::make` y el cast `hashed`; verifiqué con `Hash::check` que no se guarda en claro ni se rompe por doble hash. El login devuelve el mismo error genérico para correo inexistente y contraseña incorrecta, así no se puede enumerar cuentas. Regenera el identificador de sesión al entrar y lo invalida al salir.”

> “Los roles de psicólogo y administrador exigen un `admin_token` comparado con `hash_equals`. Si `ADMIN_MASTER_KEY` no está configurada, nadie puede crear esas cuentas. El login está limitado a 10 intentos por minuto y el registro a 20; el intento 11 devuelve 429.”

**Números para memorizar:** 10 intentos/min login, 20/min registro, 3 roles, 403 cruzados.

---

### 2:25 – 3:30 · Motor diario de estrés y semáforo

> “El motor diario recibe emoción, energía de 1 a 100, observaciones y contexto. Cada emoción tiene una base: ira 85, ansioso 75, agotado 60, tristeza 50, melancolía 45, productivo 20, relajado 10, felicidad y entusiasta 5.”

> “Las emociones activas suman `energía / 5`; las pasivas suman `(100 − energía) / 3`. Luego se suman palabras del texto —examen +15, reprobar +20, presión +15— y el contexto: Exámenes +15, Proyecto +10, Clases +5. El resultado se redondea y se acota entre 0 y 100.”

**Fórmula en una línea:**

```text
estrés = min(100, round(base ± ajuste de energía) + léxico + contexto)
```

> “El semáforo usa cortes estrictos: mayor que 70 es Crítico, mayor que 40 es Elevado, el resto Estable. Por eso 70 exacto es Elevado y 40 exacto es Estable. El burnout exige tres condiciones: emoción de tristeza, melancolía o agotado; promedio de energía de los últimos tres registros menor que 35; y energía actual menor que 35.”

**Demo opcional de 15 segundos:** registrar “ira” con energía 100 y contexto “Exámenes”. El cálculo es `min(100, 85 + 100/5) = 100` y luego `min(100, 100 + 15) = 100`. Decir: “el tope evita que la suma se salga de escala”.

---

### 3:30 – 4:05 · SISCO

> “El SISCO son 10 reactivos Likert de 1 a 5. Se agrupan en tres subescalas: estresores, síntomas y afrontamiento. Cada subescala se normaliza a 0–100 con una regla de tres. El índice global pondera 40 % estresores, 50 % síntomas y 10 % el inverso del afrontamiento.”

```text
global = round(max(0, min(100,
    0.40·estresores + 0.50·síntomas + 0.10·(100 − afrontamiento)
)))
```

> “El baremo es: 70 o más, severo; 40 o más, moderado; menos de 40, bajo. La clasificación afectiva tiene precedencia: alegría, ansiedad, frustración, tristeza y neutralidad, en ese orden.”

**Frontera para mostrar:** “39 es bajo y 40 es moderado; 69 es moderado y 70 es severo. Esa frontera está fijada por prueba, no supuesta.”

**Advertencia que conviene decir:** “Con todos los reactivos en 1, las subescalas dan 0 pero el global da 10, porque el término de afrontamiento aporta 10. Es una consecuencia de la fórmula y está documentada.”

---

### 4:05 – 4:30 · Clasificador y panel científico

> “El llamado Random Forest no es un modelo entrenado: es un ensamble determinista de cinco árboles escritos como reglas. Cada árbol vota con un peso; los votos se convierten en probabilidades con softmax. Devuelve cinco clases, mientras el juego emite ocho; el colapso está centralizado en `EmocionEnum`. En el panel científico, la matriz de confusión usa esas mismas cinco clases y el CSV se exporta con un código HMAC de participante, no con el ID.”

**Si preguntan por la confianza:** “La confianza es la probabilidad de la clase ganadora multiplicada por 100 y redondeada a dos decimales. No es una probabilidad calibrada.”

---

### 4:30 – 4:50 · Qué encontré

> “Encontré dos defectos reales y los corregí. El primero: el motor de estrés podía devolver valores negativos o mayores que 100 si se le pasaba una energía inválida; la ruta validaba 1 a 100, pero la función privada no. Ahora acota en ambas ramas. El segundo: el saneamiento CSV solo miraba el primer carácter, así que un valor con un espacio inicial podía evadir la protección contra inyección de fórmulas. Ahora mira el primer carácter después de `ltrim`.”

> “Además hay una deprecación de PHP 8.5 en la configuración del framework, no en el código de la aplicación. No genera fallos; la suite termina con código 0.”

**No decir:** “arreglé todo”. Decir: “corregí dos defectos; los hallazgos clínicos quedan abiertos”.

---

### 4:50 – 5:00 · Cierre

> “El resultado es 687 pruebas y 4357 aserciones, sin fallos, errores ni pruebas omitidas. La implementación es consistente y verificable. La deuda principal no es de código sino de especificación: los pesos y cortes necesitan justificación clínica, y el clasificador debe presentarse como reglas, no como un modelo entrenado. Gracias.”

**Última frase si hay preguntas:** “Puedo mostrar el reporte JUnit o el log completo.”

---

## 3. Números que hay que saber de memoria

| Dato | Valor |
|---|---|
| Pruebas totales | 687 |
| Aserciones | 4357 |
| Fallos / errores / omitidas | 0 / 0 / 0 |
| Unit | 426 pruebas, 3090 aserciones |
| Feature (integración) | 261 pruebas, 1267 aserciones |
| Pruebas nuevas | 463 (9 archivos) |
| Defectos corregidos | 2 |
| Hallazgos abiertos | 9 |
| Emociones del juego | 8 |
| Clases del clasificador | 5 |
| Reactivos SISCO | 10 |
| Cortes del semáforo | 40 y 70, estrictos |
| Cortes SISCO | 40 y 70, inclusivos |
| Throttle login / registro | 10/min / 20/min |

---

## 4. Preguntas probables del docente (y respuestas cortas)

### P-01 · “¿Esto es inteligencia artificial de verdad?”

> “No en el sentido de un modelo entrenado. Es un ensamble determinista de cinco árboles de decisión escritos como reglas. Lo llamamos clasificador de reglas para no confundirlo con un Random Forest estadístico. Si se quiere un modelo real, habría que entrenarlo y calibrarlo.”

### P-02 · “¿De dónde salen los pesos 40/50/10 del SISCO?”

> “No hay una fuente clínica citada en el repositorio. Es el hallazgo H-01: la implementación es correcta respecto de esos pesos, pero la justificación clínica está pendiente. No los presento como validados.”

### P-03 · “¿Por qué con todos los reactivos en 1 el global es 10 y no 0?”

> “Porque el afrontamiento se invierte: `(100 − 0) × 0.10 = 10`. Las tres subescalas dan 0, pero el término de afrontamiento suma 10. Está fijado por prueba y documentado como H-02; es una decisión de fórmula que el equipo clínico debe revisar.”

### P-04 · “¿Por qué el primer registro puede activar burnout?”

> “Porque si no hay historial, el promedio de los últimos tres registros se toma como la energía actual. Entonces basta con una emoción de riesgo y energía menor que 35. Es el hallazgo H-04; recomiendo exigir un mínimo de registros antes de alertar.”

### P-05 · “¿Por qué 70 es Elevado y no Crítico?”

> “Porque la comparación es estricta: `> 70` es Crítico y `> 40` es Elevado. Los valores exactos 70 y 40 caen en Elevado y Estable. Está fijado por prueba para que no cambie por accidente.”

### P-06 · “¿Qué es el macro-F1 y por qué excluye clases?”

> “Es el promedio del F1 por clase. La implementación promedia solo clases con apoyo o predicciones; las clases ausentes no se promedian. Eso puede inflar el resultado si hay pocas clases presentes. Es el hallazgo H-07; recomiendo reportar también micro-F1, la matriz completa y cuántas clases se evaluaron.”

### P-07 · “¿Cómo evitan la inyección de fórmulas en el CSV?”

> “Si el primer carácter después de quitar espacios, tabuladores o saltos iniciales es `=`, `+`, `-` o `@`, se prefija un apóstrofo. Antes solo se miraba el primer carácter absoluto, y un espacio inicial permitía evadir la protección. Eso fue el defecto D-02, con cuatro casos que fallaban y ahora pasan.”

### P-08 · “¿Cómo guardan las contraseñas?”

> “Con `Hash::make` y el cast `hashed` del modelo. Verifiqué con `Hash::check` que el valor almacenado no es la contraseña en claro y que no se aplica doble hash. No se muestran ni se registran en logs.”

### P-09 · “¿Cómo evitan saber si un correo existe?”

> “El login con correo inexistente y con contraseña incorrecta devuelve el mismo mensaje genérico. Además, si el tipo declarado no corresponde a la cuenta, se cierra la sesión de inmediato.”

### P-10 · “¿Qué pasa si no está `ADMIN_MASTER_KEY`?”

> “Nadie puede registrar psicólogos ni administradores. La comparación del token usa `hash_equals`, así que no acepta prefijos ni ataques de tiempo. Es una decisión deliberada: sin clave, solo se crean estudiantes.”

### P-11 · “¿El CSV es anónimo?”

> “No. Usa un código HMAC de participante en lugar del ID, así que está pseudonimizado. Quien tenga la clave y el espacio de IDs podría correlacionar. No afirmo anonimato absoluto.”

### P-12 · “¿Por qué hay dos escalas con cortes 40/70?”

> “Porque miden cosas distintas: el semáforo diario resume el estrés de un registro; el SISCO resume 10 reactivos en tres subescalas. Coinciden en los números por conveniencia, pero no son intercambiables. Es el hallazgo H-09 y conviene nombrarlas siempre distinto.”

### P-13 · “¿Las pruebas Feature son unitarias?”

> “No. Las Feature arrancan Laravel, usan rutas, middleware, sesión y SQLite en memoria. Las llamo pruebas de integración. Las Unit no arrancan el framework y prueban fórmulas privadas, umbrales y cadenas.”

### P-14 · “¿Cómo prueban métodos privados sin romper encapsulamiento?”

> “Con `ReflectionMethod` y `invoke` directo. En PHP 8.1 o superior no hace falta `setAccessible`, y evito la deprecación de PHP 8.5. No cambio la visibilidad del método en producción.”

### P-15 · “¿Qué falta para producción?”

> “Probar en MySQL o PostgreSQL real, no solo SQLite; revisar las 12 tareas manuales del informe —registro real en navegador, PDF, CSV en Excel, panel con datos reales, accesibilidad, throttle con caché real y HTTPS—; y, sobre todo, la revisión clínica de pesos, cortes y mensajes.”

### P-16 · “¿Qué fue lo más grave que encontraron?”

> “Ningún fallo funcional en registro, login o persistencia. Los dos defectos eran acotados: uno de defensa matemática y otro de endurecimiento CSV. Lo más grave en términos de comunicación es presentar el clasificador como IA entrenada o los puntajes como clínicamente validados.”

### P-17 · “¿Cómo sé que las pruebas no están hechas para pasar?”

> “Porque las pruebas de las fórmulas comparan contra una implementación de referencia escrita aparte y contra valores calculados a mano. Además, dos pruebas fallaron antes de la corrección: el estrés negativo con energía inválida y los cuatro casos de CSV con espacio inicial. El log conserva el resultado posterior y el JUnit es estructurado.”

---

## 5. Plan B si falla la demo

| Falla | Qué hacer |
|---|---|
| No arranca el servidor | Mostrar `docs/2026-10-30/evidencias/full_after.log` y el JUnit |
| No hay cuenta creada | Mostrar el informe, sección 4.2, y las pruebas F-01 a F-11 |
| El navegador no carga | Explicar el flujo con el diagrama de tres roles |
| Preguntan por una captura | Decir que las capturas están pendientes en la revisión manual M-01 a M-12; no inventar imágenes |

**Comando de emergencia para demostrar la suite:**

```powershell
php -d error_reporting=8191 artisan test --testsuite=Unit --no-coverage
```

Tarda menos que la suite completa y no necesita base de datos.

---

## 6. Cierre y siguientes pasos (si sobra tiempo)

1. Añadir referencia clínica a los pesos del SISCO o declararlos calibración provisional.
2. Exigir historial mínimo antes de la alerta de burnout.
3. Normalizar tildes en el léxico o ampliar el diccionario.
4. Renombrar el “Random Forest” a “clasificador de reglas” en la interfaz y en la documentación.
5. Reportar micro-F1 y matriz completa en el panel científico.
6. Completar las capturas y la revisión en MySQL real.

---

## 7. Registro de evidencia usada en la exposición

| Momento | Evidencia | Ruta |
|---|---|---|
| Resultado global | Log de suite completa | `docs/2026-10-30/evidencias/full_after.log` |
| Detalle por prueba | Reporte JUnit | `docs/2026-10-30/evidencias/junit_after.xml` |
| Unitarias | Log Unit | `docs/2026-10-30/evidencias/unit_after.log` |
| Integración | Log Feature | `docs/2026-10-30/evidencias/feature_after.log` |
| Informe completo | Markdown | `docs/2026-10-30/INFORME_VALIDACION_30_OCTUBRE.md` |
| Presentación | PowerPoint | `docs/2026-10-30/PRESENTACION_VALIDACION_30_OCTUBRE.pptx` |
| Lista de verificación | Markdown | `docs/2026-10-30/CHECKLIST_EXPOSICION.md` |

> Las capturas de pantalla no se incluyen porque no se realizaron durante esta validación. Los nombres reservados son `login.png`, `dashboard.png`, `sisco.png`, `csv.png`, `validacion.png` y `reporte.pdf` dentro de `docs/2026-10-30/evidencias/`.
