# Informe de validación técnica — Start-Emotion (S-Emotion)

**Fecha de la validación:** 29 de octubre de 2026  
**Actividad de exposición:** 30 de octubre de 2026  
**Repositorio:** `C:\Users\juanp\Start-Emotion`  
**Rama:** `main`  
**Commit de referencia:** `fe97d71`  
**Alcance:** validación local de controladores, registro/login y lógica matemática de estrés, severidad y clasificación emocional.

> Este informe distingue dos cosas que no deben confundirse: **corrección computacional** (la implementación hace lo que dice hacer) y **validez clínica** (si esas reglas son adecuadas para evaluar a una persona). La primera se validó con pruebas; la segunda **no** puede demostrarse con pruebas de software y queda señalada como revisión pendiente.

---

## 1. Resultado general

| Indicador | Resultado |
|---|---|
| Estado global | **APROBADO CON OBSERVACIONES** |
| Pruebas ejecutadas | **687** |
| Aserciones | **4357** |
| Fallos | **0** |
| Errores | **0** |
| Omitidas | **0** |
| Suite Unit | **426 pruebas / 3090 aserciones** |
| Suite Feature (integración HTTP + BD) | **261 pruebas / 1267 aserciones** |
| Defectos confirmados y corregidos | **2** |
| Hallazgos clínicos/metodológicos abiertos | **9** (documentados, no “arreglados” en código) |
| Base de datos usada en pruebas | SQLite `:memory:` (desechable) |
| Datos de producción modificados | **Ninguno** |
| Despliegue / `git push` | **No realizado** |

**Conclusión corta:** el código es internamente consistente y la suite completa pasa. Se corrigieron dos defectos reales (uno de acotación matemática y otro de saneamiento CSV). No se encontraron fallos funcionales en registro, login, sesión ni en los cálculos principales. Las principales reservas son de **especificación clínica**, no de implementación: los pesos, cortes y reglas del SISCO y del motor diario no tienen una fuente clínica citada en el repositorio, y el “Random Forest” es un ensamble de reglas escrito a mano, no un modelo entrenado.

---

## 2. Método y límites de la validación

### 2.1 Qué se hizo

1. Se inspeccionó el repositorio real y el estado de Git antes de modificar nada.
2. Se ejecutó la línea base de pruebas existente.
3. Se añadieron pruebas **unitarias** para la matemática aislada y pruebas **Feature** para los flujos que necesitan HTTP, sesión o base de datos.
4. Se verificaron las fórmulas contra una implementación de referencia independiente escrita en las propias pruebas y contra valores calculados a mano.
5. Se confirmaron dos defectos con pruebas que fallaban; se aplicaron correcciones mínimas; se repitió la suite completa.
6. Se generaron logs reales y un reporte JUnit XML como evidencia.

### 2.2 Qué NO se hizo

- No se usó la base de datos de producción ni una base MySQL real.
- No se ejecutaron migraciones destructivas sobre datos reales: `RefreshDatabase` corre sobre SQLite en memoria.
- No se hizo `git push`, despliegue, ni cambio de historial.
- No se validó la calidad clínica con profesionales de psicología.
- No se probaron correos reales, almacenamiento externo, Redis ni proxies reales.
- No se modificó `bootstrap/app.php`: ya tenía cambios del usuario y se dejó intacto.

### 2.3 Distinción Unit / Feature

- **Unit:** no arranca Laravel completo ni toca base de datos. Se usó para fórmulas privadas, umbrales, taxonomía y saneamiento de cadenas.
- **Feature:** arranca la aplicación, usa rutas, middleware, sesión y SQLite en memoria. Se usa para registro, login, persistencia y flujos completos. **No son pruebas unitarias en sentido estricto.**

---

## 3. Entorno de ejecución

| Componente | Versión / valor |
|---|---|
| PHP | 8.5.1 |
| Laravel | 11.57.0 |
| PHPUnit | 11.5.56 |
| Base de pruebas | SQLite `:memory:` |
| Config de pruebas | `phpunit.xml` |
| Protección de BD | `tests/TestCase.php` aborta si la BD no es desechable |

**Observación de entorno:** PHP 8.5 marca como deprecado `PDO::MYSQL_ATTR_SSL_CA`. El archivo `vendor/laravel/framework/config/database.php` todavía usa esa constante, por eso PHPUnit marca como `DEPR` las pruebas Feature que arrancan la aplicación. **No es un fallo de la aplicación**: `config/database.php` del proyecto ya usa `Pdo\Mysql::ATTR_SSL_CA` cuando detecta PHP ≥ 8.5. La suite termina con código de salida **0**.

---

## 4. Componentes verificados

### 4.1 Controladores y rutas

| Componente | Qué se verificó | Resultado |
|---|---|---|
| `AuthController` | Registro, login, selector de tipo, logout, hash de contraseña, regeneración de sesión | Correcto |
| `EmocionController` | Motor diario de estrés, léxico, contexto, tope, burnout, persistencia, borrado | Correcto tras corrección |
| `EvaluacionPsicometricaController` | Normalización SISCO, índice global, baremo, clasificación afectiva, persistencia | Correcto |
| `RandomForestService` | Reglas de los 5 árboles, votos, softmax, confianza, determinismo | Correcto |
| `ValidacionCientificaController` | Matriz de confusión, accuracy, macro-métricas, descartes, CSV | Correcto tras corrección |
| `EmocionEnum` | Taxonomía de 8 clases del juego, 5 del modelo, colapso y etiquetas | Correcto |
| `RegistroEmocion` | Semáforo diario: Estable / Elevado / Crítico | Correcto |
| `EvaluacionPsicometrica` | Traducción del nivel SISCO y del estado afectivo | Correcto |
| Middleware `estudiante` | Separa autoobservación de administración y psicología | Correcto |
| Rutas con `role:Psicólogo` / `role:Administrador` | Control de acceso por rol | Correcto |

### 4.2 Registro y autenticación

Comportamientos fijados por pruebas:

- El registro de estudiante crea la cuenta, asigna el rol y autentica.
- Psicólogo y Administrador exigen `admin_token`; sin `ADMIN_MASTER_KEY` configurada **nadie** puede crearlos.
- La comparación del token usa `hash_equals` (no acepta prefijos).
- El correo es único.
- La contraseña se guarda con `Hash::make` y el cast `hashed`; se verificó con `Hash::check` que no se guarda en claro ni se rompe por doble hash.
- El login con correo inexistente y con contraseña incorrecta devuelve el **mismo** error genérico.
- Si el tipo declarado en el login no corresponde a la cuenta, se cierra la sesión inmediatamente.
- El login regenera el identificador de sesión.
- El logout invalida la sesión y redirige a `/`.
- Las rutas privadas redirigen a `/login` sin sesión.
- Un estudiante recibe 403 en `/usuarios` y `/psicologia/pacientes`.
- Un administrador recibe 403 en `/dashboard` y en el registro de emociones.
- El login está limitado a 10 intentos por minuto; el intento 11 devuelve 429.

### 4.3 Motor diario de estrés (`EmocionController`)

**Entradas:** `emocion` (9 valores), `energia` (entero 1–100), `observaciones` (texto ≤1000), `contexto` (`General`, `Exámenes`, `Proyecto`, `Clases`).

**Fórmula base:**

| Emoción | Base |
|---|---:|
| `ira` | 85 |
| `ansioso` | 75 |
| `agotado` | 60 |
| `tristeza` | 50 |
| `melancolia` | 45 |
| `productivo` | 20 |
| `relajado` | 10 |
| `felicidad`, `entusiasta` | 5 |
| otras | 30 |

- Emociones activas (`ira`, `ansioso`, `felicidad`, `entusiasta`): `base + energia / 5`.
- Emociones pasivas: `base + (100 - energia) / 3`.
- Ambas ramas se redondean y se acotan a `[0, 100]` (la acotación inferior y la de la rama pasiva se añadieron en esta validación).

**Ajustes:**

- Léxico estudiantil sobre `observaciones` en minúsculas: `examen` +15, `entregar` +10, `calificación` +10, `reprobar` +20, `presión` +15, `difícil` +10, `tesvb` +5. Cada palabra suma **una vez** aunque aparezca repetida.
- Contexto: `Exámenes` +15, `Proyecto` +10, `Clases` +5, `General` 0.
- Estrés final: `min(100, base + texto + contexto)`.

**Burnout:** se activa si se cumplen las tres condiciones:

1. emoción ∈ {`tristeza`, `melancolia`, `agotado`};
2. promedio de energía de los **últimos 3 registros** < 35;
3. energía del registro actual < 35.

Si no hay historial, el promedio es la energía actual. Por tanto, **el primer registro ya puede activar la alerta**.

**Semáforo mostrado:** `>70` Crítico, `>40` Elevado, en otro caso Estable. Los valores exactos 70 y 40 caen en Elevado y Estable respectivamente.

### 4.4 SISCO (`EvaluacionPsicometricaController`)

**Reactivos:** 10, todos Likert 1–5.

**Normalización de subescalas:**

- Estresores: 4 reactivos → `round(((suma - 4) / 16) * 100)`.
- Síntomas: 4 reactivos → `round(((suma - 4) / 16) * 100)`.
- Afrontamiento: 2 reactivos → `round(((suma - 2) / 8) * 100)`.

**Índice global:**

```text
global = round(max(0, min(100,
    0.40 * estresores + 0.50 * síntomas + 0.10 * (100 - afrontamiento)
)))
```

**Baremo:**

- `global >= 70` → `severo`
- `global >= 40` → `moderado`
- resto → `bajo`

**Clasificación afectiva, en orden de precedencia:**

1. `global < 35` **y** `a_resolucion >= 4` → `alegria`
2. `s_ansiedad >= 4` **y** `e_tiempo >= 4` → `ansiedad`
3. `s_frustracion >= 4` **o** `e_profesores >= 4` → `frustracion`
4. `s_fatiga >= 4` **y** `s_concentracion >= 4` → `tristeza`
5. en otro caso → `neutralidad`

**Hallazgo contraintuitivo:** con todos los reactivos en 1, las tres subescalas dan 0, pero el global es **10**, no 0, porque el término de afrontamiento aporta `(100 - 0) * 0.10 = 10`. Está implementado así y las pruebas lo fijan; debe explicarse si se presenta el número.

### 4.5 Clasificador “Random Forest” (`RandomForestService`)

No es un modelo entrenado con scikit-learn ni un bosque aleatorio estadístico. Es un **ensamble determinista de cinco árboles de decisión escritos como reglas**:

- Entrada: `[latencia_ms, tapping_rate, tiempo_ms, rectificaciones, score]`.
- Valores por defecto si faltan: `[1200, 1.0, 30000, 2, 100]`.
- Cada árbol reparte votos con pesos 1.0, 1.5, 1.8 o 2.0.
- Los votos se convierten en “probabilidades” con softmax: `exp(voto) / suma(exp(votos))`.
- `confianza` = probabilidad de la clase ganadora × 100, redondeada a 2 decimales.
- `probabilidades` se publican redondeadas a 1 decimal y ordenadas de mayor a menor con `arsort`.
- En empate, el orden de inserción de las clases decide: `alegria`, `tristeza`, `ansiedad`, `frustracion`, `neutralidad`.

**Taxonomía:** el juego emite 8 clases; el modelo solo devuelve 5. El colapso está centralizado en `EmocionEnum::normalizarParaRF()` y cubre las 8.

### 4.6 Panel de validación científica y CSV

- La matriz de confusión usa las **mismas 5 clases** que el modelo.
- Las etiquetas desconocidas se cuentan como descartadas y no inflan el denominador.
- `accuracy` se calcula sobre las muestras que entraron en la matriz.
- Las macro-métricas promedian solo clases con apoyo o predicciones; las clases ausentes no se promedian.
- El CSV se genera sin cargar la tabla de usuarios; usa un código HMAC de participante, no el ID.
- Los valores que empiezan por `=`, `+`, `-` o `@` se prefijan con apóstrofo para evitar inyección de fórmulas.

---

## 5. Pruebas y trazabilidad

### 5.1 Resultado por suite

| Suite | Pruebas | Aserciones | Fallos | Errores | Omitidas | Salida |
|---|---:|---:|---:|---:|---:|---:|
| Unit | 426 | 3090 | 0 | 0 | 0 | 0 |
| Feature | 261 | 1267 | 0 | 0 | 0 | 0 |
| **Total** | **687** | **4357** | **0** | **0** | **0** | **0** |

### 5.2 Pruebas nuevas y pruebas existentes reutilizadas

| Grupo | Pruebas | Aserciones |
|---|---:|---:|
| Nuevas (9 archivos) | 463 | 3294 |
| Existentes reutilizadas | 224 | 1063 |
| **Total** | **687** | **4357** |

### 5.3 Trazabilidad: ID → método exacto

#### Unitarias

| ID | Archivo / método | Qué fija |
|---|---|---|
| U-01 | `tests/Unit/EmocionMotorCalculoTest.php::test_el_estres_coincide_con_el_calculo_manual` | Tabla manual de estrés para 9 emociones y energías 1/50/100 |
| U-02 | `...::test_el_rango_valido_de_energia_coincide_con_la_referencia` | Barrido completo 1–100 contra referencia independiente (900 casos) |
| U-03 | `...::test_el_estres_siempre_queda_entre_0_y_100` | Acotación incluso con energía fuera de rango |
| U-04 | `...::test_el_mismo_estimulo_produce_siempre_el_mismo_estres` | Determinismo |
| U-05 | `...::test_el_prefijo_de_la_recomendacion_respeta_la_prioridad` | Prioridad burnout > estrés > energía baja > equilibrio |
| U-06 | `...::test_cada_emocion_tiene_su_mensaje_propio` | Cobertura de los 9 mensajes |
| U-07 | `...::test_cada_contexto_tiene_su_cierre` | Cobertura de los 4 cierres |
| U-08 | `tests/Unit/EvaluacionPsicometricaClasificacionTest.php::test_la_precedencia_afectiva_coincide_con_las_reglas` | 14 casos de precedencia y fronteras SISCO |
| U-09 | `tests/Unit/RandomForestServiceMathTest.php::test_la_prediccion_y_la_confianza_coinciden_con_la_tabla` | 18 vectores con predicción/confianza calculadas |
| U-10 | `...::test_el_servicio_coincide_con_la_referencia_en_el_barrido` | 300 combinaciones contra referencia independiente |
| U-11 | `...::test_las_probabilidades_suman_cien_y_la_confianza_es_la_mayor` | Consistencia de softmax y confianza |
| U-12 | `...::test_las_cinco_clases_siempre_estan_presentes` | Cobertura de las 5 clases |
| U-13 | `...::test_el_empate_se_resuelve_de_forma_determinista` | Empates estables |
| U-14 | `tests/Unit/RegistroEmocionSeveridadTest.php::test_el_estado_diario_respeta_sus_fronteras` | 40/40.01 y 70/70.01 |
| U-15 | `...::test_los_colores_y_pulsos_corresponden_a_cada_nivel` | Presentación coherente |
| U-16 | `...::test_el_nivel_sisco_se_traduce_sin_perder_informacion` | Traducción bajo/moderado/severo |
| U-17 | `...::test_las_dos_escalas_no_son_intercambiables` | Evita confundir semáforo diario con SISCO |
| U-18 | `tests/Unit/EmocionEnumTaxonomiaTest.php::test_el_juego_define_ocho_clases` | Taxonomía del juego |
| U-19 | `...::test_el_clasificador_define_cinco_clases` | Taxonomía del modelo |
| U-20 | `...::test_la_matriz_de_validacion_usa_las_mismas_clases_que_el_modelo` | Coherencia matriz/modelo |
| U-21 | `...::test_cada_emocion_del_juego_colapsa_a_una_clase_del_modelo` | Colapso 8→5 |
| U-22 | `...::test_el_mapa_de_colapso_cubre_las_ocho_emociones` | Cobertura completa |
| U-23 | `...::test_los_alias_del_formulario_diario_se_normalizan` | Alias del formulario |
| U-24 | `...::test_la_normalizacion_ignora_mayusculas_y_espacios_exteriores` | Normalización |
| U-25 | `...::test_cada_clave_tiene_su_etiqueta_legible` | Etiquetas humanas |
| U-26 | `tests/Unit/ValidacionCientificaCSVTest.php::test_los_valores_peligrosos_se_prefijan_y_los_normales_no` | Inyección CSV directa y evasiva |

#### Feature / integración

| ID | Archivo / método | Qué fija |
|---|---|---|
| F-01 | `tests/Feature/AuthValidacionTest.php::test_la_contrasena_se_guarda_con_hash_y_no_en_claro` | Hash y ocultación de contraseña |
| F-02 | `...::test_no_se_puede_registrar_dos_veces_el_mismo_correo` | Unicidad de correo |
| F-03 | `...::test_el_registro_valida_confirmacion_longitud_y_edad` | Confirmación, longitud y edad |
| F-04 | `...::test_login_con_correo_inexistente_da_el_mismo_error_generico` | No filtra existencia de cuentas |
| F-05 | `...::test_login_con_campos_vacios_no_autentica` | Validación de login |
| F-06 | `...::test_el_login_regenera_el_id_de_sesion` | Anti-fijación de sesión |
| F-07 | `...::test_el_logout_cierra_la_sesion_y_redirige_a_la_portada` | Logout |
| F-08 | `...::test_las_rutas_privadas_redirigen_al_login_sin_sesion` | Protección de rutas |
| F-09 | `...::test_un_estudiante_no_entra_ni_a_administracion_ni_a_psicologia` | 403 por rol |
| F-10 | `...::test_un_administrador_no_entra_al_espacio_de_autoobservacion` | Separación de funciones |
| F-11 | `...::test_el_login_esta_limitado_a_diez_intentos_por_minuto` | Throttle 10/min |
| F-12 | `tests/Feature/EmocionMotorIntegracionTest.php::test_el_estres_guardado_coincide_con_la_suma_calculada` | Valores finales exactos con léxico/contexto |
| F-13 | `...::test_el_estres_nunca_supera_cien_aunque_se_sumen_todos_los_pesos` | Tope 100 |
| F-14 | `...::test_el_lexico_actual_no_normaliza_tildes` | Limitación documentada |
| F-15 | `...::test_la_alerta_de_burnout_respeta_emocion_promedio_y_energia` | Fronteras de burnout |
| F-16 | `...::test_la_alerta_se_persiste_y_cambia_la_recomendacion` | Persistencia y mensaje |
| F-17 | `...::test_el_registro_rechaza_emociones_y_energias_fuera_del_contrato` | Validación de entrada |
| F-18 | `tests/Feature/ValidacionCalculoSiscoTest.php::test_las_subescalas_el_global_y_el_baremo_coinciden` | 9 casos con valores manuales, incluidas fronteras 39/40 y 69/70 |
| F-19 | `...::test_el_orden_de_precedencia_es_ansiedad_frustracion_tristeza` | Precedencia afectiva |
| F-20 | `...::test_la_clasificacion_afectiva_no_modifica_el_puntaje_global` | Separación entre global y clasificación |
| F-21 | `tests/Feature/AccesoPorTipoTest.php` (existente) | Selector de tipo y registro de los 3 roles |
| F-22 | `tests/Feature/AuthRegistrationTest.php` (existente) | Token de autorización |
| F-23 | `tests/Feature/AdminRegistrationTest.php` (existente) | Alta de administrador |
| F-24 | `tests/Feature/EvaluacionPsicometricaTest.php` (existente) | Persistencia SISCO y FK |
| F-25 | `tests/Feature/EmocionStoreTest.php` (existente) | Contrato del formulario diario |
| F-26 | `tests/Feature/ValidacionCientificaTest.php` (existente) | Matriz, accuracy y CSV |

> La lista completa de las 687 pruebas, con nombres y tiempos, está en `docs/2026-10-30/evidencias/junit_after.xml`.

---

## 6. Defectos confirmados y corregidos

### D-01 — Estrés fuera de rango si se llama al motor con energía inválida

**Archivo:** `app/Http/Controllers/EmocionController.php` → `calcularEstresSimulado()`  
**Severidad:** Baja (la ruta valida `energia` entre 1 y 100; el fallo no era explotable por HTTP).  
**Tipo:** defensa en profundidad / corrección matemática.

**Antes:**

- Rama activa: `round(min(100, base + energia/5))` → no tenía tope inferior.
- Rama pasiva: `round(base + (100 - energia)/3)` → no tenía ningún tope.

Con `ira` y energía `-1000`, el resultado era `-115`. Con `agotado` y energía `-100`, el resultado era `127` (comprobación directa durante la auditoría).

**Prueba que lo detectó:** `U-03`, con salida real:

```text
FAILED  Tests\Unit\EmocionMotorCalculoTest > el estres siempre queda entre 0 y 100
ira con energía -1000 produjo un estrés negativo.
Failed asserting that -115.0 is equal to 0 or is greater than 0.
```

**Corrección aplicada:**

```php
return round(max(0, min(100, $base + $ajuste)));
```

en ambas ramas.

**Después:** `U-03` pasa para energías `-1000, -1, 0, 1, 50, 100, 101, 1000` en las 9 emociones.

**Riesgo residual:** ninguno para el flujo HTTP; el cambio solo endurece una función privada.

---

### D-02 — Evasión del saneamiento CSV con espacios iniciales

**Archivo:** `app/Http/Controllers/ValidacionCientificaController.php` → `sanearCSV()`  
**Severidad:** Media (endurecimiento de seguridad; la exportación es solo para administración).  
**Tipo:** CSV injection.

**Antes:** solo miraba `$valor[0]`. Un valor como `" =1+1"` o `"\t=1+1"` no se prefijaba, aunque Excel/Sheets pueden descartar el espacio inicial y evaluar la fórmula.

**Prueba que lo detectó:** `U-26`, con 4 casos fallando:

```text
Tests: 4 failed, 9 passed (13 assertions)
```

Casos: `" =1+1"`, `"\t=1+1"`, `"\n=1+1"`, `"   @SUM(A1:A2)"`.

**Corrección aplicada:** se comprueba el primer carácter **después de `ltrim()`**, pero se conserva el valor original al prefijar:

```php
$sinEspaciosIniciales = ltrim($valor);

return $sinEspaciosIniciales !== ''
    && in_array($sinEspaciosIniciales[0], ['=', '+', '-', '@'], true)
        ? "'".$valor
        : $valor;
```

**Después:** `U-26` pasa 13/13.

**Riesgo residual:** el saneamiento cubre espacios, tabuladores y saltos de línea iniciales. No pretende ser un parser completo de CSV; la exportación sigue siendo una ruta de administración.

---

### D-03 — Deprecación de PHP 8.5 en configuración del framework

**Archivo afectado:** `vendor/laravel/framework/config/database.php` (no se modifica vendor).  
**Severidad:** Baja / entorno.  
**Tipo:** compatibilidad.

PHP 8.5 emite:

```text
Constant PDO::MYSQL_ATTR_SSL_CA is deprecated since 8.5, use Pdo\Mysql::ATTR_SSL_CA instead
```

PHPUnit marca como `DEPR` las 261 pruebas Feature que arrancan Laravel. **No hay fallos**: el código de salida es 0. El `config/database.php` del proyecto ya contempla PHP ≥ 8.5. Se recomienda actualizar Laravel o fijar PHP 8.4 en CI mientras el framework corrija su configuración por defecto.

---

## 7. Hallazgos abiertos (no corregidos en código)

Estos puntos **no son bugs de implementación**: son decisiones de modelo, especificación o comunicación que deben resolverse con criterio clínico/metodológico.

| ID | Hallazgo | Impacto | Recomendación |
|---|---|---|---|
| H-01 | No hay especificación clínica citada para los pesos 40/50/10 ni para los cortes 40/70 del SISCO. | Alto para defensa académica | Añadir referencia bibliográfica y justificar los pesos, o declararlos como calibración provisional |
| H-02 | El SISCO con todos los reactivos en 1 produce global 10, no 0. | Medio (interpretación) | Explicarlo en la guía y en la UI, o revisar si el término de afrontamiento debe restar también en el mínimo |
| H-03 | La regla de alegría usa `< 35` estricto, no `<= 35`. | Bajo | Documentar la frontera; ya está fijada por prueba |
| H-04 | El burnout puede activarse en el **primer** registro, porque sin historial el promedio es la energía actual. | Medio (falsos positivos) | Exigir un mínimo de registros o una ventana temporal antes de alertar |
| H-05 | El léxico no normaliza tildes: `exámenes` no coincide con `examen`. | Bajo/Medio | Normalizar con `Str::ascii()` o ampliar el léxico |
| H-06 | El “Random Forest” es un ensamble de reglas manuales, no un modelo entrenado; sus “probabilidades” son softmax de votos, no probabilidades calibradas. | Alto para afirmaciones de IA | Presentarlo como “clasificador de reglas” o entrenar/calibrar un modelo real si se afirma “IA” |
| H-07 | El macro-F1 excluye clases sin apoyo ni predicciones. | Medio (métricas) | Reportar también micro-F1, matriz completa y número de clases evaluadas |
| H-08 | En empate, el orden de inserción decide la clase. | Bajo | Documentar el desempate o definir una regla explícita |
| H-09 | Conviven dos escalas de estrés distintas: semáforo diario (40/70) y SISCO (40/70 con otro significado). | Alto (comunicación) | No comparar los números entre pantallas; nombrarlas siempre como “estrés diario” y “SISCO” |

---

## 8. Evidencia generada

| Evidencia | Ruta | Contenido |
|---|---|---|
| Log Unit | `docs/2026-10-30/evidencias/unit_after.log` | 426 pruebas, 3090 aserciones |
| Log Feature | `docs/2026-10-30/evidencias/feature_after.log` | 261 pruebas, 1267 aserciones |
| Log suite completa | `docs/2026-10-30/evidencias/full_after.log` | 687 pruebas, 4357 aserciones |
| Log de pruebas nuevas | `docs/2026-10-30/evidencias/nuevas_after.log` | 463 pruebas, 3294 aserciones |
| Reporte JUnit | `docs/2026-10-30/evidencias/junit_after.xml` | Resultado estructurado, 0 fallos/errores/omitidas |
| Captura real | `docs/2026-10-30/evidencias/login.png` | Pantalla de login (captura automatizada) |
| Exportación demo | `docs/2026-10-30/evidencias/demo_export.csv` | CSV administrativo con 6 muestras sintéticas |

**Salida real del cierre de la suite completa:**

```text
Tests:    261 deprecated, 426 passed (4357 assertions)
Duration: 47.62s
exit=0
```

**Lectura correcta:** las 261 marcadas `deprecated` son las Feature que arrancan Laravel y reciben el aviso de PHP 8.5; **no son fallos**. Las 426 Unit pasan sin aviso. El total es 687 pruebas y 4357 aserciones.

---

## 9. Comandos de reproducción

```powershell
# 1. Limpiar configuración cacheada
php artisan config:clear

# 2. Suite unitaria
php -d error_reporting=8191 artisan test --testsuite=Unit --no-coverage

# 3. Suite de integración
php -d error_reporting=8191 artisan test --testsuite=Feature --no-coverage

# 4. Suite completa con evidencia JUnit
php -d error_reporting=8191 artisan test --no-coverage --log-junit .qa-runtime\junit_after.xml

# 5. Pruebas concretas de esta validación
php artisan test tests/Unit/EmocionMotorCalculoTest.php
php artisan test tests/Unit/EvaluacionPsicometricaClasificacionTest.php
php artisan test tests/Unit/RandomForestServiceMathTest.php
php artisan test tests/Unit/ValidacionCientificaCSVTest.php
php artisan test tests/Feature/AuthValidacionTest.php
php artisan test tests/Feature/EmocionMotorIntegracionTest.php
php artisan test tests/Feature/ValidacionCalculoSiscoTest.php
```

> `error_reporting=8191` reduce el ruido de deprecaciones en consola, pero PHPUnit sigue registrando la deprecación del vendor. No altera el resultado de las pruebas.

---

## 10. Revisión manual pendiente (no cubierta por la suite)

| # | Revisión | Por qué no se automatizó | Evidencia esperada |
|---|---|---|---|
| M-01 | Registro y login reales en navegador para los 3 roles | Requiere navegador y sesión real | Captura de pantalla |
| M-02 | Flujo de registro con código de psicólogo/administrador | Depende de `ADMIN_MASTER_KEY` real | Captura + variable enmascarada |
| M-03 | Registro de emoción y visualización del semáforo | Requiere UI y datos | Captura del dashboard |
| M-04 | Cuestionario SISCO completo y resumen posterior | Requiere UI | Captura del resumen |
| M-05 | Generación y apertura del PDF | Depende de DomPDF y navegador | PDF de muestra |
| M-06 | Exportación CSV abierta en Excel/Sheets | Requiere hoja de cálculo real | Captura del CSV importado |
| M-07 | Panel de validación científica con datos reales | Requiere datos y admin | Captura del panel |
| M-08 | Comportamiento en MySQL/PostgreSQL reales | La suite usa SQLite | Ejecutar migraciones y suite en staging |
| M-09 | Validez clínica de pesos, cortes y mensajes | Requiere profesional de psicología | Acta de revisión |
| M-10 | Accesibilidad y responsive en dispositivos | Requiere revisión visual | Capturas móvil/escritorio |
| M-11 | Throttle con Redis/caché real | La suite usa caché array | Prueba de carga controlada |
| M-12 | HTTPS/proxy en despliegue | Depende de infraestructura | Cabeceras y captura |

**Placeholders de capturas:** en la carpeta `docs/2026-10-30/evidencias/` se pueden añadir `login.png`, `dashboard.png`, `sisco.png`, `csv.png`, `validacion.png` y `reporte.pdf` cuando se realicen las capturas. No se incluyen imágenes inventadas.

---

## 11. Archivos modificados y creados

### Modificados (solo dos, además del cambio previo del usuario)

| Archivo | Cambio |
|---|---|
| `app/Http/Controllers/EmocionController.php` | Acotación `[0,100]` en ambas ramas de `calcularEstresSimulado()` |
| `app/Http/Controllers/ValidacionCientificaController.php` | `sanearCSV()` detecta fórmulas tras espacios/tabuladores/saltos iniciales |

> `bootstrap/app.php` ya estaba modificado por el usuario antes de esta validación. **No se tocó.**

### Nuevos

| Archivo | Propósito |
|---|---|
| `tests/Unit/EmocionMotorCalculoTest.php` | Matemática del motor diario |
| `tests/Unit/EvaluacionPsicometricaClasificacionTest.php` | Precedencia afectiva SISCO |
| `tests/Unit/RandomForestServiceMathTest.php` | Reglas, barrido y softmax del ensamble |
| `tests/Unit/RegistroEmocionSeveridadTest.php` | Fronteras del semáforo diario y SISCO |
| `tests/Unit/EmocionEnumTaxonomiaTest.php` | Taxonomías y colapso 8→5 |
| `tests/Unit/ValidacionCientificaCSVTest.php` | Saneamiento CSV |
| `tests/Feature/AuthValidacionTest.php` | Registro, login, sesión, logout, 403, throttle |
| `tests/Feature/EmocionMotorIntegracionTest.php` | Valores finales y burnout vía HTTP |
| `tests/Feature/ValidacionCalculoSiscoTest.php` | Fórmulas y fronteras SISCO vía HTTP |
| `docs/2026-10-30/INFORME_VALIDACION_30_OCTUBRE.md` | Este informe |
| `docs/2026-10-30/GUIA_EXPOSICION_30_OCTUBRE.md` | Guion de exposición y Q&A |
| `docs/2026-10-30/README.md` | Índice de la carpeta |
| `docs/2026-10-30/CHECKLIST_EXPOSICION.md` | Lista de verificación para la exposición |
| `docs/2026-10-30/PRESENTACION_VALIDACION_30_OCTUBRE.pptx` | Presentación académica (13 diapositivas) |
| `docs/2026-10-30/evidencias/*` | Logs, JUnit, captura y CSV reales |

---

## 12. Recomendaciones para la exposición

1. **Decir “clasificador de reglas”** al hablar del Random Forest, no “modelo entrenado”. Si se dice “IA”, aclarar que es un ensamble determinista de reglas.
2. **No mezclar escalas:** el semáforo diario y el SISCO miden cosas distintas aunque ambos usen 40/70.
3. **Enseñar una frontera:** el caso 39/40 del SISCO es visual y demuestra que el baremo está probado.
4. **Enseñar el defecto corregido:** el estrés negativo con energía inválida y el CSV con espacio inicial son ejemplos concretos de auditoría real.
5. **Reconocer la limitación clínica:** “la implementación es consistente; la validación clínica de los pesos queda pendiente y es una decisión del equipo de psicología”.
6. **No prometer anonimato absoluto:** el código de participante es un pseudónimo HMAC, no un anonimato criptográfico frente a quien tenga la clave.
7. **Tener a mano** `docs/2026-10-30/evidencias/junit_after.xml` y los logs para responder “¿cómo sabes que pasa?”.

---

## 13. Conclusión

La aplicación **pasa la validación técnica local**: 687 pruebas y 4357 aserciones sin fallos, con cobertura específica de los controladores, el registro/login y la matemática de estrés, severidad y clasificación. Los dos defectos encontrados eran reales y acotados; ambos quedaron corregidos y fijados con pruebas de regresión.

La deuda principal no es de código sino de **especificación**: los pesos y cortes del SISCO, las reglas del motor diario y la naturaleza del “Random Forest” necesitan una justificación clínica/metodológica explícita antes de presentarlos como instrumentos validados. Mientras eso no exista, la afirmación correcta es: **“el sistema implementa de forma consistente y verificable las reglas definidas por el equipo; la validez clínica de esas reglas está pendiente de revisión”**.
