# Genera la presentacion academica de la validacion del 30/10/2026.
# Requiere Microsoft PowerPoint instalado (COM).

$ErrorActionPreference = 'Stop'

$root = Split-Path -Parent $PSScriptRoot
$out = Join-Path $root 'docs\2026-10-30\PRESENTACION_VALIDACION_30_OCTUBRE.pptx'

# Paleta (RGB en COM = 0xBBGGRR)
$NAVY  = 0x442A1F
$TEAL  = 0xA4A50E
$AMBER = 0x0B9EF5
$ROSE  = 0x4F4FCE
$WHITE = 0xFFFFFF
$GRAY  = 0x595959
$LIGHT = 0xF2F2F2
$DARK  = 0x1F1F1F

function Add-TextBox($slide, $left, $top, $width, $height, $text, $size, $color, $bold, $align) {
    $sh = $slide.Shapes.AddTextbox(1, $left, $top, $width, $height)
    $tr = $sh.TextFrame.TextRange
    $tr.Text = $text
    $tr.Font.Name = 'Calibri'
    $tr.Font.Size = $size
    if ($bold -eq '-1' -or $bold -eq -1 -or $bold -eq $true) { $tr.Font.Bold = -1 } else { $tr.Font.Bold = 0 }
    $tr.Font.Color.RGB = $color
    if ($align) { $tr.ParagraphFormat.Alignment = $align }
    $sh.TextFrame.WordWrap = -1
    $sh.TextFrame.AutoSize = 0
    return $sh
}

function Add-Rect($slide, $left, $top, $width, $height, $color, $lineColor) {
    $sh = $slide.Shapes.AddShape(1, $left, $top, $width, $height)
    $sh.Fill.ForeColor.RGB = $color
    $sh.Fill.Visible = -1
    if ($lineColor) {
        $sh.Line.ForeColor.RGB = $lineColor
        $sh.Line.Visible = -1
    } else {
        $sh.Line.Visible = 0
    }
    return $sh
}

function Set-Notes($slide, $text) {
    try {
        $notes = $slide.NotesPage.Shapes(2)
        $notes.TextFrame.TextRange.Text = $text
    } catch {
        # Ignorar si el placeholder no existe en esta version.
    }
}

function New-Slide($pres, $title, $subtitle) {
    $slide = $pres.Slides.Add($pres.Slides.Count + 1, 12)
    # Barra superior
    Add-Rect $slide 0 0 960 72 $NAVY | Out-Null
    Add-Rect $slide 0 68 960 4 $TEAL | Out-Null
    Add-TextBox $slide 36 18 700 40 $title 24 $WHITE '-1' 1 | Out-Null
    if ($subtitle) {
        Add-TextBox $slide 36 46 700 24 $subtitle 11 $LIGHT '0' 1 | Out-Null
    }
    # Pie
    Add-Rect $slide 0 528 960 12 $LIGHT | Out-Null
    Add-TextBox $slide 36 528 200 12 'Start-Emotion - Validacion 30/10/2026' 8 $GRAY '0' 1 | Out-Null
    return $slide
}

$app = New-Object -ComObject PowerPoint.Application
$app.Visible = 1
$app.DisplayAlerts = 1
$pres = $app.Presentations.Add()
$pres.PageSetup.SlideWidth = 960
$pres.PageSetup.SlideHeight = 540

# ---------- 1. Portada ----------
$slide = $pres.Slides.Add(1, 12)
Add-Rect $slide 0 0 960 540 $NAVY | Out-Null
Add-Rect $slide 0 250 960 6 $TEAL | Out-Null
Add-TextBox $slide 60 90 840 60 'Validacion tecnica de Start-Emotion' 34 $WHITE '-1' 2 | Out-Null
Add-TextBox $slide 60 160 840 40 '(S-Emotion)' 20 $LIGHT '0' 2 | Out-Null
Add-TextBox $slide 60 290 840 60 'Controladores, registro/login y logica matematica de estrés, severidad y clasificacion emocional' 16 $LIGHT '0' 2 | Out-Null
Add-TextBox $slide 60 400 840 30 'Actividad del 30 de octubre de 2026  |  Local, sin despliegue' 12 $LIGHT '0' 2 | Out-Null
Add-TextBox $slide 60 470 840 30 'Resultado: 687 pruebas / 4357 aserciones / 0 fallos' 14 $TEAL '-1' 2 | Out-Null
Set-Notes $slide 'Apertura (0:00-0:20): saludar, nombrar proyecto y alcance. No empezar con arquitectura.'

# ---------- 2. Objetivo ----------
$slide = New-Slide $pres '1. Objetivo de la actividad' 'Validacion local, reproducible y con evidencia'
Add-TextBox $slide 50 90 860 420 "Verificar, con pruebas automatizadas y revision tecnica, tres frentes del sistema:`n`n- Controladores: AuthController, EmocionController, EvaluacionPsicometricaController, RandomForestService, ValidacionCientificaController.`n- Registro y login: alta de cuentas, roles, sesión, logout, proteccion de rutas, throttle.`n- Matematica: estrés diario, semáforo, burnout, SISCO, baremo, clasificacion afectiva, Random Forest.`n`nLimites respetados: SQLite en memoria, sin produccion, sin git push, sin despliegue, sin migraciones destructivas." 16 $DARK '0' 1
Set-Notes $slide 'Objetivo y alcance (0:20-0:50): tres frentes, trabajo solo local, no se tocó bootstrap/app.php.'

# ---------- 3. Componentes ----------
$slide = New-Slide $pres '2. Componentes evaluados' 'Separacion de roles y de datos'
Add-TextBox $slide 50 90 420 420 "Estudiante`n- Dashboard y registro emocional`n- Historial y reporte PDF`n- Evaluacion SISCO`n- Minijuegos y telemetria`n- Privacidad y consentimiento`n`nPsicologo`n- Pacientes con consentimiento`n- Invitaciones`n`nAdministrador`n- Cuentas y roles`n- Feedback`n- Validacion cientifica y CSV" 15 $DARK '0' 1
Add-Rect $slide 490 90 420 420 $LIGHT | Out-Null
Add-TextBox $slide 510 110 380 380 "Middleware y roles forzados por el servidor:`n`n- `estudiante` separa autoobservacion de administracion y psicologia.`n- `role:Psicologo` y `role:Administrador` controlan acceso.`n- El administrador no entra al dashboard ni al registro de emociones.`n- El estudiante no entra a `/usuarios` ni a `/psicologia/pacientes` (403).`n`nHay pruebas que fijan ambos 403." 14 $DARK '0' 1
Set-Notes $slide 'Arquitectura (0:50-1:35): tres cajas y separacion por middleware, no solo por interfaz.'

# ---------- 4. Metodologia ----------
$slide = New-Slide $pres '3. Metodologia de validacion' 'Computacional vs. clinica'
Add-TextBox $slide 50 90 860 420 "1. Inspeccion del repositorio y del estado de Git antes de modificar.`n2. Ejecucion de la linea base existente.`n3. Pruebas Unit para matematica aislada (formulas privadas, umbrales, taxonomia).`n4. Pruebas Feature para flujos con HTTP, sesion y base de datos (integracion).`n5. Verificacion de formulas contra una implementacion de referencia independiente y valores manuales.`n6. Dos defectos confirmados con pruebas que fallaban; correccion minima; repeticion de la suite.`n7. Generacion de logs reales y reporte JUnit XML.`n`nDistincion clave: Unit no arranca Laravel ni toca BD; Feature arranca la aplicacion y usa SQLite en memoria." 15 $DARK '0' 1
Set-Notes $slide 'Metodo: distinguir Unit de Feature; no llamar Feature unitarias.'

# ---------- 5. Pruebas ----------
$slide = New-Slide $pres '4. Pruebas unitarias y de integracion' '687 en total'
Add-Rect $slide 60 100 260 150 $LIGHT | Out-Null
Add-TextBox $slide 60 110 260 40 'Unit' 18 $NAVY '-1' 2
Add-TextBox $slide 60 150 260 60 '426 pruebas`n3090 aserciones' 16 $DARK '0' 2
Add-Rect $slide 350 100 260 150 $LIGHT | Out-Null
Add-TextBox $slide 350 110 260 40 'Feature (integracion)' 18 $NAVY '-1' 2
Add-TextBox $slide 350 150 260 60 '261 pruebas`n1267 aserciones' 16 $DARK '0' 2
Add-Rect $slide 640 100 260 150 $LIGHT | Out-Null
Add-TextBox $slide 640 110 260 40 'Nuevas' 18 $NAVY '-1' 2
Add-TextBox $slide 640 150 260 60 '463 pruebas`n3294 aserciones`n(9 archivos)' 16 $DARK '0' 2
Add-TextBox $slide 50 280 860 230 "Metodos privados probados con ReflectionMethod sin setAccessible (evita deprecacion de PHP 8.5).`nLas 261 Feature aparecen como `deprecated` por una constante PDO del framework en PHP 8.5; no son fallos.`nTrazabilidad: IDs U-01..U-26 y F-01..F-26 en el informe." 15 $DARK '0' 1
Set-Notes $slide 'Resultados de pruebas: 687/4357, 0 fallos/errores/omitidas.'

# ---------- 6. Resultados ----------
$slide = New-Slide $pres '5. Resultados globales' 'Evidencia real'
Add-Rect $slide 80 110 250 170 $TEAL | Out-Null
Add-TextBox $slide 80 125 250 40 '687' 40 $WHITE '-1' 2
Add-TextBox $slide 80 175 250 40 'pruebas' 16 $WHITE '0' 2
Add-Rect $slide 355 110 250 170 $NAVY | Out-Null
Add-TextBox $slide 355 125 250 40 '4357' 40 $WHITE '-1' 2
Add-TextBox $slide 355 175 250 40 'aserciones' 16 $WHITE '0' 2
Add-Rect $slide 630 110 250 170 $AMBER | Out-Null
Add-TextBox $slide 630 125 250 40 '0 / 0 / 0' 30 $DARK '-1' 2
Add-TextBox $slide 630 175 250 40 'fallos / errores / omitidas' 14 $DARK '0' 2
Add-TextBox $slide 50 300 860 210 "Suite completa en 47.62 s sobre SQLite :memory:.`nNo se usó la base de datos de producción ni datos personales.`nEvidencia: docs/2026-10-30/evidencias/full_after.log y junit_after.xml." 15 $DARK '0' 1
Set-Notes $slide 'Resultado global: 687 pruebas, 4357 aserciones, 0 fallos.'

# ---------- 7. Matematica ----------
$slide = New-Slide $pres '6. Validacion matematica de puntajes' 'Motor diario + SISCO'
Add-TextBox $slide 50 90 430 420 "Motor diario`nBase por emocion (ira 85, ansioso 75, agotado 60, tristeza 50, melancolia 45, productivo 20, relajado 10, felicidad/entusiasta 5).`nActivas: base + energia/5.`nPasivas: base + (100 - energia)/3.`nLexico: examen +15, reprobar +20, presion +15...`nContexto: Exámenes +15, Proyecto +10, Clases +5.`nFinal: min(100, base + texto + contexto).`nBurnout: emocion de riesgo + promedio ultimos 3 < 35 + energia actual < 35." 13 $DARK '0' 1
Add-TextBox $slide 490 90 420 420 "SISCO (10 reactivos Likert 1-5)`nEstresores = round(((suma-4)/16)*100)`nSintomas = round(((suma-4)/16)*100)`nAfrontamiento = round(((suma-2)/8)*100)`n`nGlobal = round(max(0, min(100,`n  0.40*estresores + 0.50*sintomas + 0.10*(100-afrontamiento))))`n`nBaremo: >=70 severo, >=40 moderado, resto bajo.`nFronteras probadas: 39/40 y 69/70." 13 $DARK '0' 1
Set-Notes $slide 'Enseñar una frontera: 39 bajo, 40 moderado. No mezclar escalas.'

# ---------- 8. Severidad ----------
$slide = New-Slide $pres '7. Clasificacion de niveles de severidad' 'Dos escalas distintas'
Add-TextBox $slide 50 90 430 200 "Semáforo diario`n- >70: Critico`n- >40: Elevado`n- resto: Estable`n`nCortes estrictos: 70 exacto = Elevado, 40 exacto = Estable." 15 $DARK '0' 1
Add-Rect $slide 50 300 430 210 $LIGHT | Out-Null
Add-TextBox $slide 70 320 390 170 "Clasificacion afectiva (precedencia)`n1. global < 35 y a_resolucion >= 4 -> alegria`n2. s_ansiedad >= 4 y e_tiempo >= 4 -> ansiedad`n3. s_frustracion >= 4 o e_profesores >= 4 -> frustracion`n4. s_fatiga >= 4 y s_concentracion >= 4 -> tristeza`n5. en otro caso -> neutralidad" 13 $DARK '0' 1
Add-TextBox $slide 490 90 420 420 "SISCO`n- >=70: severo`n- >=40: moderado`n- resto: bajo`n`nAlegría usa < 35 estricto.`n`nAdvertencia: con todos los reactivos en 1, las subescalas dan 0 pero el global da 10 (el termino de afrontamiento aporta 10)." 15 $DARK '0' 1
Set-Notes $slide 'H-02: todos en 1 da global 10. H-09: no comparar los numeros entre pantallas.'

# ---------- 9. Correcciones ----------
$slide = New-Slide $pres '8. Demostracion de las dos correcciones' 'Defectos reales, acotados'
Add-TextBox $slide 50 90 430 230 "D-01 Estrés fuera de rango`nEmocionController::calcularEstresSimulado()`n`nAntes: ira con energia -1000 -> -115; agotado con -100 -> 127.`n`nCorreccion: round(max(0, min(100, base + ajuste))) en ambas ramas.`n`nRegresion: U-03." 13 $DARK '0' 1
Add-Rect $slide 490 90 420 230 $ROSE | Out-Null
Add-TextBox $slide 510 100 380 210 "D-02 Evasion CSV`nValidacionCientificaController::sanearCSV()`n`nAntes: solo miraba el primer caracter; un espacio inicial evadia la proteccion.`n`nCorreccion: comprobar el primer caracter tras ltrim(), conservando el valor original.`n`nRegresion: U-26, 4 casos que fallaban ahora pasan." 13 $WHITE '0' 1
Add-TextBox $slide 50 340 860 170 "D-03 (entorno): deprecacion de PHP 8.5 en vendor/laravel. No es fallo de la aplicacion; config del proyecto ya usa Pdo\\Mysql::ATTR_SSL_CA para PHP >= 8.5." 14 $DARK '0' 1
Set-Notes $slide 'Mostrar el defecto antes y despues; no decir "arreglé todo".'

# ---------- 10. Evidencias ----------
$slide = New-Slide $pres '9. Evidencias reales' 'Sin imagenes inventadas'
Add-TextBox $slide 50 90 860 420 "Logs reales:`n- docs/2026-10-30/evidencias/full_after.log`n- docs/2026-10-30/evidencias/unit_after.log`n- docs/2026-10-30/evidencias/feature_after.log`n- docs/2026-10-30/evidencias/nuevas_after.log`n`nReporte estructurado:`n- docs/2026-10-30/evidencias/junit_after.xml (687 testcase, 0 failures/errors/skipped)`n`nCaptura real disponible:`n- docs/2026-10-30/evidencias/login.png (pantalla de login)`n- docs/2026-10-30/evidencias/demo_export.csv (exportacion administrativa)`n`nCapturas pendientes se nombran como placeholders y se documentan en M-01..M-12." 14 $DARK '0' 1
Set-Notes $slide 'Tener a mano el JUnit y los logs para responder "¿cómo sabes que pasa?".'

# ---------- 11. Limitaciones ----------
$slide = New-Slide $pres '10. Limitaciones y hallazgos abiertos' 'H-01 a H-09'
Add-TextBox $slide 50 90 860 420 "H-01 Pesos 40/50/10 del SISCO sin fuente clinica citada.`nH-02 Global 10 cuando todos los reactivos son 1.`nH-03 Alegría usa < 35 estricto, no <= 35.`nH-04 Burnout puede activarse en el primer registro.`nH-05 Lexico no normaliza tildes.`nH-06 Random Forest es ensamble de reglas, no modelo entrenado.`nH-07 Macro-F1 excluye clases ausentes.`nH-08 Empate resuelto por orden de insercion.`nH-09 Dos escalas distintas con cortes 40/70.`n`n12 revisiones manuales pendientes (M-01 a M-12): navegador real, PDF, CSV en Excel, MySQL real, accesibilidad, validez clinica." 13 $DARK '0' 1
Set-Notes $slide 'Reconocer la limitacion clinica: implementacion consistente, validez clinica pendiente.'

# ---------- 12. Conclusiones ----------
$slide = New-Slide $pres '11. Conclusiones' 'Afirmacion correcta'
Add-TextBox $slide 50 90 860 420 "La aplicacion pasa la validacion tecnica local: 687 pruebas y 4357 aserciones sin fallos.`n`nSe corrigieron dos defectos reales y acotados; ambos quedaron fijados con pruebas de regresion.`n`nLa deuda principal no es de codigo sino de especificacion: pesos y cortes del SISCO, reglas del motor diario y naturaleza del clasificador necesitan justificacion clinica/metodologica.`n`nAfirmacion correcta:`n'El sistema implementa de forma consistente y verificable las reglas definidas por el equipo; la validez clinica de esas reglas esta pendiente de revision.'" 15 $DARK '0' 1
Set-Notes $slide 'Cierre (4:50-5:00): resultado, dos defectos, deuda de especificacion, gracias.'

# ---------- 13. Q&A ----------
$slide = New-Slide $pres '12. Preguntas probables del docente' 'Respuestas cortas en la guia'
Add-TextBox $slide 50 90 860 420 "¿Es IA entrenada? No: clasificador determinista de reglas.`n¿De donde salen 40/50/10? Sin fuente clinica citada (H-01).`n¿Por qué todos en 1 da 10? Termino de afrontamiento.`n¿Por qué el primer registro puede alertar burnout? Promedio = energia actual (H-04).`n¿Por qué 70 es Elevado y no Critico? Comparacion estricta > 70.`n¿El CSV es anonimo? Pseudonimo HMAC, no anonimato absoluto.`n¿Las Feature son unitarias? No: integracion.`n¿Qué falta para produccion? MySQL real, 12 revisiones manuales, revision clinica." 13 $DARK '0' 1
Set-Notes $slide '17 preguntas con respuesta en GUIA_EXPOSICION_30_OCTUBRE.md.'

$pres.SaveAs($out, 24)
$pres.Close()
$app.Quit()

[System.Runtime.InteropServices.Marshal]::ReleaseComObject($app) | Out-Null
Write-Host "OK: $out"
