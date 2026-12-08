# INFORME DE EJECUCIÓN QA — S-Emotion

- **Proyecto:** S-Emotion
- **Documento base:** `Diseno_Casos_de_Prueba_S-Emotion.docx` (30 casos: CP-01 … CP-30)
- **Fecha de ejecución:** 2026-10-15
- **Ejecutor:** QA automatizado (agente) sobre entorno aislado
- **Commit de referencia:** `fe97d71ee8a585a94601f76164f73fd2d28ebb19` (rama `main`)

## 1. Alcance

Ejecución de los 30 casos de prueba del catálogo: registro y autenticación,
registro emocional, historial, evaluación psicométrica (SISCO), minijuegos,
privacidad y consentimiento, control de acceso por rol, robustez (CSRF,
throttling), usabilidad (responsividad, teclado) y rendimiento.

## 2. Entorno

| Elemento | Valor |
|----------|-------|
| Servidor | `php -S 127.0.0.1:8123` (servidor de desarrollo aislado) |
| Framework | Laravel 11 |
| PHP | 8.4.26 (`C:\php84\php.exe`) |
| Base de datos | SQLite aislada: `.qa-runtime/qa_s_emotion.sqlite` |
| Navegador | Chrome controlado (mismo equipo) |
| Datos | Sintéticos: estudiantes A/B/C, profesionales 1/2, administrador |

No se usó MySQL local ni Clever Cloud. No se ejecutaron migraciones
destructivas ni cambios de credenciales. No se hicieron commits ni despliegues.

## 3. Resultado global

| Estado | Cantidad | Porcentaje |
|--------|----------|-----------|
| APROBADO | 30 | 100 % |
| FALLIDO | 0 | 0 % |
| BLOQUEADO | 0 | 0 % |
| NO EJECUTADO | 0 | 0 % |
| **Total** | **30** | **100 %** |

El detalle por caso está en `MATRIZ_RESULTADOS_QA.md` y las capturas/textos en
`INDICE_EVIDENCIAS.md` (carpeta `Evidencias/CP-XX/`).

## 4. Hallazgos relevantes por área

### Autenticación y registro (CP-01 … CP-06)
- Alta válida, rechazo de campos vacíos y de correo duplicado; unicidad de
  `correo` verificada en BD.
- Login válido, rechazo de credenciales incorrectas y cierre de sesión efectivo.

### Registro emocional e historial (CP-07 … CP-13)
- La escala de intensidad real es **1–100**; se validan los extremos y se
  rechaza fuera de rango (422).
- Historial ordenado descendentemente y estado vacío claro.

### Evaluación psicométrica (CP-14 … CP-16)
- Cuestionario SISCO con 52 inputs; la validación exige los 10 reactivos.
- Envío completo persiste la evaluación (puntaje global calculado; nivel "bajo").

### Minijuegos (CP-17, CP-18)
- Actividades y minijuego "Código Anómalo" cargan y responden.
- Tras interrumpir/recargar no quedan estados corruptos.

### Privacidad y consentimiento (CP-19 … CP-22)
- Un estudiante no puede leer ni borrar registros ajenos (404/403) y no accede
  a rutas de otros roles (403).
- El profesional solo ve lo autorizado por consentimiento vigente y pierde el
  acceso de inmediato al revocarse.

### Control de acceso y robustez (CP-23 … CP-27)
- Rutas de administración denegadas por rol en el servidor (403).
- Rutas protegidas redirigen a `/login` sin sesión.
- POST sin token CSRF válido → 419.
- Login limitado a 10/min → 429 con `Retry-After`; se verificó la liberación.

### Usabilidad y rendimiento (CP-28 … CP-30)
- Sin desbordamiento horizontal a 360/390/768/1024 px en login y dashboard.
- Orden de tabulación lógico y foco visible en todos los controles.
- Latencia 26–48 ms por petición y 30 peticiones concurrentes sin errores.

## 5. Defectos

- **No se identificaron defectos funcionales** durante la ejecución
  (0 FALLIDOS).

## 6. Limitaciones de la verificación

| ID | Caso | Limitación |
|----|------|-----------|
| LIM-01 | CP-25 | No hay TLS real en local; se verificó con `X-Forwarded-Proto: https` (simulación de proxy), no con un certificado real. |
| LIM-02 | CP-30 | El catálogo no define un umbral numérico de latencia; se usó < 1000 ms como criterio pragmático. |
| LIM-03 | CP-28 | Sin emulación de dispositivo móvil real; se usaron iframes del mismo origen a anchos 360/390/768/1024 px. |
| LIM-04 | General | Los datos son sintéticos y el entorno es de desarrollo local, no producción. |

## 7. Observación sobre el árbol de trabajo

Existe un cambio previo en el árbol de trabajo (`bootstrap/app.php`,
modificación ya presente antes de esta sesión) que **no fue introducido por la
ejecución de pruebas**. No se realizaron commits, push ni despliegues.

## 8. Conclusión

Los 30 casos del catálogo resultan **APROBADOS** en el entorno aislado, con las
limitaciones declaradas (TLS simulado en CP-25, umbral no formal en CP-30 y
emulación por iframes en CP-28). Se recomienda, para una validación de
producción: probar TLS/certificado real, fijar un umbral de rendimiento explícito
y hacer una pasada en dispositivos móviles reales.
