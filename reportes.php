<?php
/**
 *  ____              _      _ 
 * |  _ \  __ _ _ __ (_) ___| |
 * | | | |/ _` | '_ \| |/ _ \ |
 * | |_| | (_| | | | | |  __/ |
 * |____/ \__,_|_| |_|_|\___|_|
 * 
 * @project     SICA - Sistema Integrado de Control de Asistencia
 * @author      Keiner Daniel Bautista Angarita
 * @version     1.0.0
 * @description Módulo de Reportes y Exportación Profesional (Normalizado 3FN)
 * @license     UCC - Universidad Cooperativa de Colombia sede Bucaramanga
 * @year        2026
 */

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/vendor/autoload.php';
use PhpOffice\PhpSpreadsheet\IOFactory;

// Sanitización Global de Filtros (Senior Standards)
// Validar y normalizar fechas para evitar que valores inválidos caigan en 1970
function normalizar_fecha_ymd($fecha) {
    if (empty($fecha)) {
        return false;
    }
    $fecha = trim($fecha);
    $formatos = ['Y-m-d', 'd/m/Y', 'd-m-Y', 'Y/m/d'];

    foreach ($formatos as $formato) {
        $dt = DateTime::createFromFormat('!'.$formato, $fecha);
        if ($dt && $dt->format($formato) === $fecha) {
            $normalized = $dt->format('Y-m-d');
            if ($normalized === '1970-01-01') {
                return false;
            }
            return $normalized;
        }
    }

    return false;
}

function obtener_rango_fechas_archivos_reportes() {
    $baseDir = __DIR__ . '/ARCHIVOS/Reportes Ingresos';
    if (!is_dir($baseDir)) {
        return null;
    }

    $fechas = [];
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($baseDir, FilesystemIterator::SKIP_DOTS));
    foreach ($iterator as $file) {
        if (!$file->isFile()) {
            continue;
        }
        $ext = strtolower($file->getExtension());
        if ($ext !== 'xlsx') {
            continue;
        }
        if (preg_match('/^(\d{2})-(\d{2})-(\d{4})/', $file->getBasename(), $matches)) {
            $fechas[] = sprintf('%04d-%02d-%02d', $matches[3], $matches[2], $matches[1]);
        }
    }

    if (empty($fechas)) {
        return null;
    }

    sort($fechas);
    return ['min' => reset($fechas), 'max' => end($fechas)];
}

$fecha_inicio_raw = clean_input($_GET['fecha_inicio'] ?? '');
$fecha_fin_raw = clean_input($_GET['fecha_fin'] ?? '');

$stmtRange = $pdo->query("SELECT MIN(fecha) as min_f, MAX(fecha) as max_f FROM asistencia WHERE fecha NOT IN ('1970-01-01','1899-12-30')");
$rangeData = $stmtRange->fetch();
$min_f = $rangeData['min_f'];
$max_f = $rangeData['max_f'];

$fileRange = obtener_rango_fechas_archivos_reportes();
if ($fileRange && (!$min_f || !$max_f)) {
    // Solo usar fechas de archivo cuando no existan datos reales en la base.
    $min_f = $min_f ?: $fileRange['min'];
    $max_f = $max_f ?: $fileRange['max'];
}

$fecha_inicio = normalizar_fecha_ymd($fecha_inicio_raw);
$fecha_fin = normalizar_fecha_ymd($fecha_fin_raw);

if (!$fecha_inicio && $fecha_fin) {
    $fecha_inicio = $fecha_fin;
}
if (!$fecha_fin && $fecha_inicio) {
    $fecha_fin = $fecha_inicio;
}

if (!$fecha_inicio || !$fecha_fin) {
    if ($max_f) {
        $fecha_fin = $fecha_fin ?: $max_f;
        $fecha_inicio = $fecha_inicio ?: date('Y-m-d', strtotime($max_f . ' -30 days'));
        if ($min_f && $fecha_inicio < $min_f) {
            $fecha_inicio = $min_f;
        }
    } else {
        $fecha_inicio = date('Y-m-01');
        $fecha_fin = date('Y-m-d');
    }
} else {
    if ($fecha_inicio > $fecha_fin) {
        list($fecha_inicio, $fecha_fin) = [$fecha_fin, $fecha_inicio];
    }
    if ($min_f && $fecha_inicio < $min_f) {
        $fecha_inicio = $min_f;
    }
    if ($max_f && $fecha_fin > $max_f) {
        $fecha_fin = $max_f;
    }
    if ($fecha_inicio > $fecha_fin) {
        $fecha_inicio = $fecha_fin;
    }
}

$tipo_reporte = clean_input($_GET['tipo_reporte'] ?? 'general');
$id_empleado = clean_int($_GET['id_empleado'] ?? 0);
$id_cargo = clean_int($_GET['id_cargo'] ?? 0);
$id_dependencia = clean_int($_GET['id_dependencia'] ?? 0);
$id_facultad = clean_int($_GET['id_facultad'] ?? 0);
$mostrar_informe_original = isset($_GET['mostrar_informe_original']) && $_GET['mostrar_informe_original'] === '1';

$baseDir = __DIR__ . '/ARCHIVOS/Reportes Ingresos';
$informe_original_rel = 'Junio-Julio/Informe de los registros originales.xlsx';
$informe_original_path = $baseDir . '/' . $informe_original_rel;
$datosArchivoOriginal = [];
$columnasArchivoOriginal = [];
$errorArchivoOriginal = '';

if ($mostrar_informe_original) {
    if (file_exists($informe_original_path)) {
        try {
            $reader = IOFactory::createReader('Xlsx');
            $reader->setReadDataOnly(true);
            $spreadsheet = $reader->load($informe_original_path);
            $worksheet = $spreadsheet->getActiveSheet();
            $rows = $worksheet->toArray(null, true, true, false);
            if (!empty($rows)) {
                $columnasArchivoOriginal = $rows[0];
                $datosArchivoOriginal = array_slice($rows, 1);
            }
        } catch (Exception $e) {
            $errorArchivoOriginal = 'No se pudo leer el archivo original: ' . $e->getMessage();
        }
    } else {
        $errorArchivoOriginal = 'El archivo original no existe en el servidor.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'guardar_observacion') {
    header('Content-Type: application/json; charset=utf-8');
    validarTokenCsrf();
    $id_asistencia = clean_int($_POST['id_asistencia'] ?? 0);
    $id_empleado = clean_int($_POST['id_empleado'] ?? 0);
    $fecha = clean_input($_POST['fecha'] ?? '');
    $observaciones = clean_input($_POST['observaciones'] ?? '');

    if (!$observaciones) {
        echo json_encode(['success' => false, 'message' => 'La observación no puede estar vacía.']);
        exit;
    }

    if (!$id_asistencia && (!$id_empleado || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha))) {
        echo json_encode(['success' => false, 'message' => 'Datos de asistencia inválidos.']);
        exit;
    }

    try {
        if ($id_asistencia) {
            $stmtObs = $pdo->prepare("UPDATE asistencia SET observaciones = ? WHERE id = ?");
            $stmtObs->execute([$observaciones, $id_asistencia]);
        } else {
            $stmtObs = $pdo->prepare("INSERT INTO asistencia (id_empleado, fecha, observaciones, es_tarde, es_tarde_pm, minutos_tarde_am, minutos_tarde_pm) VALUES (?, ?, ?, FALSE, FALSE, 0, 0)");
            $stmtObs->execute([$id_empleado, $fecha, $observaciones]);
            $id_asistencia = $pdo->lastInsertId();
        }

        echo json_encode(['success' => true, 'message' => 'Observación guardada correctamente.']);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Error al guardar la observación.']);
    }
    exit;
}

$datosExcel = [];
$columnasExcel = [];
$errorExcel = '';

// Lógica de Exportación Profesional (Redirect a exportar_asistencia.php)
if (isset($_GET['action']) && $_GET['action'] == 'export') {
    $queryString = $_SERVER['QUERY_STRING'];
    header("Location: exportar_asistencia.php?$queryString");
    exit;
}

include 'includes/header.php';

// Cargar Catálogos para Filtros (Normalización 3FN)
$cargos = $pdo->query("SELECT id, nombre FROM cargos ORDER BY nombre")->fetchAll();
$facultades = $pdo->query("SELECT id, nombre FROM facultades ORDER BY nombre")->fetchAll();
$dependencias = $pdo->query("SELECT id, nombre FROM dependencias ORDER BY nombre")->fetchAll();
$empleados_list = $pdo->query("SELECT id, nombre_completo FROM empleados WHERE estado = 'activo' ORDER BY nombre_completo")->fetchAll();

// 1. Obtener todos los empleados que coincidan con los filtros de cargo/dependencia/facultad
$empleados_db = [];
$asistencias = [];
$stats = [
    'total' => 0,
    'a_tiempo' => 0,
    'retrasos' => 0,
    'incompletas' => 0,
    'ausencias' => 0
];

$where_e = "WHERE e.estado = 'activo'";
$params_e = [];
if ($tipo_reporte === 'empleado' && $id_empleado) { $where_e .= " AND e.id = ?"; $params_e[] = $id_empleado; }
if ($id_cargo) { $where_e .= " AND e.id_cargo = ?"; $params_e[] = $id_cargo; }
if ($id_dependencia) { $where_e .= " AND e.id_dependencia = ?"; $params_e[] = $id_dependencia; }
if ($id_facultad) { $where_e .= " AND e.id_facultad = ?"; $params_e[] = $id_facultad; }

$sql_e = "SELECT e.id, e.nombre_completo, e.documento, c.nombre as cargo_nom, f.nombre as facultad_nom, d.nombre as dependencia_nom,
                 h.entrada_am as b_e_am, h.salida_am as b_s_am, h.entrada_pm as b_e_pm, h.salida_pm as b_s_pm
          FROM empleados e
          LEFT JOIN cargos c ON e.id_cargo = c.id
          LEFT JOIN facultades f ON e.id_facultad = f.id
          LEFT JOIN dependencias d ON e.id_dependencia = d.id
          LEFT JOIN horarios h ON e.id_horario = h.id
          $where_e
          ORDER BY e.nombre_completo ASC";
$stmt_e = $pdo->prepare($sql_e);
$stmt_e->execute($params_e);
$empleados_db = $stmt_e->fetchAll();

// 2. Obtener TODA la asistencia y novedades en el rango para estos empleados
$asistencias_raw = $pdo->prepare("SELECT a.*, hs.entrada_am as s_e_am, hs.salida_am as s_s_am, hs.entrada_pm as s_e_pm, hs.salida_pm as s_s_pm 
                                   FROM asistencia a 
                                   LEFT JOIN horarios_semanales hs ON (a.id_empleado = hs.id_empleado AND hs.dia_semana = EXTRACT(ISODOW FROM a.fecha))
                                   WHERE a.fecha BETWEEN ? AND ?");
$asistencias_raw->execute([$fecha_inicio, $fecha_fin]);
$asist_data = [];
foreach ($asistencias_raw->fetchAll() as $a) { $asist_data[$a['id_empleado']][$a['fecha']] = $a; }

$novedades_raw = $pdo->prepare("SELECT n.*, tn.nombre as tipo_nom FROM novedades n JOIN tipos_novedad tn ON n.id_tipo_novedad = tn.id WHERE n.estado = 'activo' AND (n.fecha_inicio <= ? AND n.fecha_fin >= ?)");
$novedades_raw->execute([$fecha_fin, $fecha_inicio]);
$nov_data = [];
foreach ($novedades_raw->fetchAll() as $n) { $nov_data[$n['id_empleado']][] = $n; }

// Validar si existen datos biométricos reales en este rango (Senior standards & coherencia con Dashboard)
$hay_datos_fecha = !empty($asist_data);

// 3. Construir el reporte final (Día por Día / Empleado por Empleado)
$asistencias = [];
$start = strtotime($fecha_inicio);
$end = strtotime($fecha_fin);

if ($hay_datos_fecha) {
    for ($d = $end; $d >= $start; $d -= 86400) {
        $f = date('Y-m-d', $d);
        $dow = date('N', $d); // 1-7
        
        foreach ($empleados_db as $emp) {
            $emp_id = $emp['id'];
            $asist = $asist_data[$emp_id][$f] ?? null;
            $nov_hoy = null;
            if (isset($nov_data[$emp_id])) {
                foreach ($nov_data[$emp_id] as $n) {
                    if ($f >= $n['fecha_inicio'] && $f <= $n['fecha_fin']) { $nov_hoy = $n; break; }
                }
            }

            // Si no hay nada y Daniel quiere ver a todos, creamos una fila virtual de AUSENCIA
            if (!$asist && !$nov_hoy && $tipo_reporte !== 'general_solo_actividad') {
                // Solo incluimos ausencias si el rango es pequeño o es filtro individual para no saturar
                // Pero Daniel dijo "todos", así que vamos con todos.
            }

            // Incluir siempre a todos los empleados activos para garantizar visibilidad (Wendy, Keiner, etc.)
            if ($asist || $nov_hoy || $tipo_reporte !== 'general_solo_actividad') {
                $asistencias[] = [
                    'fecha' => $f,
                    'id_empleado' => $emp_id,
                    'nombre_completo' => $emp['nombre_completo'],
                    'documento' => $emp['documento'],
                    'cargo_nom' => $emp['cargo_nom'],
                    'facultad_nom' => $emp['facultad_nom'],
                    'dependencia_nom' => $emp['dependencia_nom'],
                    'hora_e1' => $asist['hora_e1'] ?? ($nov_hoy ? $nov_hoy['hora_inicio'] : null),
                    'hora_s1' => $asist['hora_s1'] ?? ($nov_hoy ? $nov_hoy['hora_fin'] : null),
                    'hora_e2' => $asist['hora_e2'] ?? null,
                    'hora_s2' => $asist['hora_s2'] ?? null,
                    'observaciones' => $asist['observaciones'] ?? ($nov_hoy ? "Novedad: " . $nov_hoy['tipo_nom'] : ''),
                    'tipo_novedad' => $nov_hoy ? $nov_hoy['tipo_nom'] : null,
                    'b_e_am' => $emp['b_e_am'], 'b_s_am' => $emp['b_s_am'],
                    'b_e_pm' => $emp['b_e_pm'], 'b_s_pm' => $emp['b_s_pm'],
                    's_e_am' => $asist['s_e_am'] ?? null, 's_s_am' => $asist['s_s_am'] ?? null, 
                    's_e_pm' => $asist['s_e_pm'] ?? null, 's_s_pm' => $asist['s_s_pm'] ?? null,
                    'id_asistencia' => $asist['id'] ?? null,
                    'observaciones' => $asist['observaciones'] ?? ''
                ];
            }
        }
    }
}

// Cálculo de Estadísticas para el Tablero de Resumen
$stats = [
    'total' => count($asistencias),
    'a_tiempo' => 0,
    'retrasos' => 0,
    'incompletas' => 0,
    'ausencias' => 0
];

if ($hay_datos_fecha) {
    foreach ($asistencias as $asist) {
        // Re-usar lógica de cálculo para estadísticas
        $h_ref = [
            'entrada_am' => $asist['s_e_am'] ?? $asist['b_e_am'],
            'salida_am' => $asist['s_s_am'] ?? $asist['b_s_am'],
            'entrada_pm' => $asist['s_e_pm'] ?? $asist['b_e_pm'],
            'salida_pm' => $asist['s_s_pm'] ?? $asist['b_s_pm']
        ];
        $check = calcular_estado_asistencia($asist, $h_ref, $pdo);
        
        if (in_array('AUSENCIA', $check['estados'])) $stats['ausencias']++;
        else {
            if (in_array('RETRASO', $check['estados'])) $stats['retrasos']++;
            if (in_array('INCOMPLETA', $check['estados'])) $stats['incompletas']++;
            if (in_array('A TIEMPO', $check['estados'])) $stats['a_tiempo']++;
        }
    }
}
?>

<div style="margin-bottom: 25px;">
    <h2 style="color:var(--azul-fundadores); margin-bottom: 5px; font-weight: 800;">
        <i class="fas fa-chart-line" style="color: var(--azul-diversidad);"></i> Panel de Reportes
    </h2>
    <p style="color: var(--gris-equidad); margin: 0;">Analiza el cumplimiento de asistencia y puntualidad institucional.</p>
</div>

<?php if (!$hay_datos_fecha): ?>
<div style="background-color: #fff3cd; color: #856404; padding: 15px 25px; border-radius: 12px; margin-bottom: 30px; border-left: 5px solid #ffeeba; display: flex; align-items: center; gap: 12px; font-size: 0.95rem;">
    <i class="fas fa-exclamation-circle" style="font-size: 1.2rem;"></i>
    <span>No se encontraron registros de asistencia para el rango seleccionado. Intente otro rango o procese un archivo biométrico.</span>
</div>
<?php endif; ?>

<!-- Tablero de Resumen Institucional (ADN UCC) -->
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px;">
    <!-- Total: Azul Diversidad -->
    <div class="card" style="margin:0; padding: 20px; border-top: 5px solid var(--azul-diversidad); display: flex; align-items: center; gap: 15px; transition: transform 0.3s ease;">
        <div style="background: rgba(0, 172, 201, 0.1); width: 55px; height: 55px; border-radius: 14px; display: flex; align-items: center; justify-content: center; color: var(--azul-diversidad); font-size: 1.6rem;">
            <i class="fas fa-users-viewfinder"></i>
        </div>
        <div>
            <div style="font-size: 0.7rem; font-weight: 800; color: var(--gris-institucional); text-transform: uppercase; letter-spacing: 0.5px;">Registros Totales</div>
            <div style="font-size: 1.8rem; font-weight: 800; color: var(--azul-fundadores); line-height: 1.2;"><?php echo $stats['total']; ?></div>
        </div>
    </div>
    
    <!-- A Tiempo: Verde Solidario -->
    <div class="card" style="margin:0; padding: 20px; border-top: 5px solid var(--verde-solidario); display: flex; align-items: center; gap: 15px; transition: transform 0.3s ease;">
        <div style="background: rgba(128, 186, 39, 0.1); width: 55px; height: 55px; border-radius: 14px; display: flex; align-items: center; justify-content: center; color: var(--verde-solidario); font-size: 1.6rem;">
            <i class="fas fa-circle-check"></i>
        </div>
        <div>
            <div style="font-size: 0.7rem; font-weight: 800; color: var(--gris-institucional); text-transform: uppercase; letter-spacing: 0.5px;">Asistencia Puntual</div>
            <div style="font-size: 1.8rem; font-weight: 800; color: var(--verde-solidario); line-height: 1.2;"><?php echo $stats['a_tiempo']; ?></div>
        </div>
    </div>

    <!-- Retrasos: Azul Fundadores (con indicador crítico) -->
    <div class="card" style="margin:0; padding: 20px; border-top: 5px solid var(--azul-fundadores); display: flex; align-items: center; gap: 15px; transition: transform 0.3s ease;">
        <div style="background: rgba(19, 39, 64, 0.1); width: 55px; height: 55px; border-radius: 14px; display: flex; align-items: center; justify-content: center; color: var(--azul-fundadores); font-size: 1.6rem;">
            <i class="fas fa-user-clock"></i>
        </div>
        <div>
            <div style="font-size: 0.7rem; font-weight: 800; color: var(--gris-institucional); text-transform: uppercase; letter-spacing: 0.5px;">Registros con Retraso</div>
            <div style="font-size: 1.8rem; font-weight: 800; color: #c53030; line-height: 1.2;"><?php echo $stats['retrasos']; ?></div>
        </div>
    </div>

    <!-- Incompletas: Verde Libertad -->
    <div class="card" style="margin:0; padding: 20px; border-top: 5px solid var(--verde-libertad); display: flex; align-items: center; gap: 15px; transition: transform 0.3s ease;">
        <div style="background: rgba(202, 212, 0, 0.1); width: 55px; height: 55px; border-radius: 14px; display: flex; align-items: center; justify-content: center; color: #8a9100; font-size: 1.6rem;">
            <i class="fas fa-triangle-exclamation"></i>
        </div>
        <div>
            <div style="font-size: 0.7rem; font-weight: 800; color: var(--gris-institucional); text-transform: uppercase; letter-spacing: 0.5px;">Turnos Incompletos</div>
            <div style="font-size: 1.8rem; font-weight: 800; color: #8a9100; line-height: 1.2;"><?php echo $stats['incompletas']; ?></div>
        </div>
    </div>
</div>


<div class="card" style="padding: 0; overflow: hidden; border: none; box-shadow: var(--shadow-md); border-radius: 16px;">
    <!-- Filtros con Diseño Corporativo UCC -->
    <div style="background: #ffffff; padding: 30px; border-bottom: 1px solid #f0f0f0;">
        <form method="get" action="reportes.php" style="display: grid; gap: 20px;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; flex-wrap: wrap; gap: 12px;">
                <h4 style="margin: 0; color: var(--azul-fundadores); font-weight: 800; font-size: 1.1rem; display: flex; align-items: center; gap: 10px;">
                    <span style="background: var(--azul-diversidad); width: 8px; height: 24px; border-radius: 4px; display: inline-block;"></span>
                    Parámetros de Consulta
                </h4>
                <div style="display: flex; gap: 12px; flex-wrap: wrap; align-items: center;">
                    <a href="reportes.php" class="btn" style="background: #f5f5f5; color: var(--gris-equidad); font-size: 0.8rem; padding: 8px 18px; border-radius: 8px; border: 1px solid #e0e0e0;"><i class="fas fa-rotate-left"></i> Restablecer</a>
                    <a href="reportes.php?mostrar_informe_original=1" class="btn btn-secondary" style="background:#e9ecef; color:#2c3e50; font-size: 0.8rem; padding: 8px 18px; border-radius: 8px; border: 1px solid #d1d5db;"><i class="fas fa-file-excel"></i> Ver informe original</a>
                </div>
            </div>
            <div style="display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; align-items: start;">
                <div class="form-group date-filter" style="margin:0; display: block;">
                    <label style="font-weight:800; color:var(--azul-fundadores); font-size:0.7rem; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 8px; display: block;">Fecha Inicial</label>
                    <div style="position: relative;">
                        <i class="fas fa-calendar-day" style="position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: var(--azul-diversidad);"></i>
                        <input type="date" name="fecha_inicio" class="form-control restrict-dates" value="<?php echo $fecha_inicio; ?>" style="padding-left: 40px; border-radius: 10px; border: 2px solid #f0f0f0; width: 100%;">
                    </div>
                </div>
            <div class="form-group date-filter" style="margin:0; display: block;">
                <label style="font-weight:800; color:var(--azul-fundadores); font-size:0.7rem; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 8px; display: block;">Fecha Final</label>
                <div style="position: relative;">
                    <i class="fas fa-calendar-check" style="position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: var(--azul-diversidad);"></i>
                    <input type="date" name="fecha_fin" class="form-control restrict-dates" value="<?php echo $fecha_fin; ?>" style="padding-left: 40px; border-radius: 10px; border: 2px solid #f0f0f0;">
                </div>
            </div>
            <div class="form-group" style="margin:0;">
                <label style="font-weight:800; color:var(--azul-fundadores); font-size:0.7rem; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 8px; display: block;">Criterio de Filtro</label>
                <div style="position: relative;">
                    <i class="fas fa-layer-group" style="position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: var(--azul-diversidad);"></i>
                    <select name="tipo_reporte" id="tipo_reporte" class="form-control" onchange="syncReportFields()" style="padding-left: 40px; border-radius: 10px; border: 2px solid #f0f0f0; appearance: none;">
                        <option value="general" <?php echo $tipo_reporte == 'general' ? 'selected' : ''; ?>>Reporte Consolidado</option>
                        <option value="empleado" <?php echo $tipo_reporte == 'empleado' ? 'selected' : ''; ?>>Individual (Empleado)</option>
                        <option value="cargo" <?php echo $tipo_reporte == 'cargo' ? 'selected' : ''; ?>>Por Cargo Específico</option>
                        <option value="dependencia" <?php echo $tipo_reporte == 'dependencia' ? 'selected' : ''; ?>>Por Dependencia</option>
                        <option value="facultad" <?php echo $tipo_reporte == 'facultad' ? 'selected' : ''; ?>>Por Facultad</option>
                    </select>
                </div>
            </div>

            <div class="form-group filter-dynamic" id="group_empleado" style="margin:0; display: <?php echo $tipo_reporte === 'empleado' ? 'block' : 'none'; ?>;">
                <label style="font-weight:800; color:var(--azul-fundadores); font-size:0.7rem; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 8px; display: block;">Colaborador</label>
                <select name="id_empleado" class="form-control" <?php echo $tipo_reporte !== 'empleado' ? 'disabled' : ''; ?> style="border-radius: 10px; border: 2px solid #f0f0f0;">
                    <option value="0">-- Ver todos --</option>
                    <?php foreach($empleados_list as $e): ?>
                        <option value="<?php echo $e['id']; ?>" <?php echo $id_empleado == $e['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($e['nombre_completo']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group filter-dynamic" id="group_cargo" style="margin:0; display: <?php echo $tipo_reporte === 'cargo' ? 'block' : 'none'; ?>;">
                <label style="font-weight:800; color:var(--azul-fundadores); font-size:0.7rem; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 8px; display: block;">Cargo Institucional</label>
                <div style="position: relative;">
                    <i class="fas fa-briefcase" style="position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: var(--azul-diversidad);"></i>
                    <select name="id_cargo" class="form-control" <?php echo $tipo_reporte !== 'cargo' ? 'disabled' : ''; ?> style="padding-left: 40px; border-radius: 10px; border: 2px solid #f0f0f0;">
                        <option value="0">-- Ver todos --</option>
                        <?php foreach($cargos as $c): ?>
                            <option value="<?php echo $c['id']; ?>" <?php echo $id_cargo == $c['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($c['nombre']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="form-group filter-dynamic" id="group_dependencia" style="margin:0; display: <?php echo $tipo_reporte === 'dependencia' ? 'block' : 'none'; ?>;">
                <label style="font-weight:800; color:var(--azul-fundadores); font-size:0.7rem; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 8px; display: block;">Dependencia / Oficina</label>
                <div style="position: relative;">
                    <i class="fas fa-building" style="position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: var(--azul-diversidad);"></i>
                    <select name="id_dependencia" class="form-control" <?php echo $tipo_reporte !== 'dependencia' ? 'disabled' : ''; ?> style="padding-left: 40px; border-radius: 10px; border: 2px solid #f0f0f0;">
                        <option value="0">-- Ver todas --</option>
                        <?php foreach($dependencias as $d): ?>
                            <option value="<?php echo $d['id']; ?>" <?php echo $id_dependencia == $d['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($d['nombre']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="form-group filter-dynamic" id="group_facultad" style="margin:0; display: <?php echo $tipo_reporte === 'facultad' ? 'block' : 'none'; ?>;">
                <label style="font-weight:800; color:var(--azul-fundadores); font-size:0.7rem; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 8px; display: block;">Facultad</label>
                <div style="position: relative;">
                    <i class="fas fa-graduation-cap" style="position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: var(--azul-diversidad);"></i>
                    <select name="id_facultad" class="form-control" <?php echo $tipo_reporte !== 'facultad' ? 'disabled' : ''; ?> style="padding-left: 40px; border-radius: 10px; border: 2px solid #f0f0f0; width: 100%;">
                        <option value="0">-- Ver todas --</option>
                        <?php foreach($facultades as $f): ?>
                            <option value="<?php echo $f['id']; ?>" <?php echo $id_facultad == $f['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($f['nombre']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div style="grid-column: 1 / -1; display:flex; justify-content:flex-end; gap:12px; margin-top:10px; border-top:1px solid #f5f5f5; padding-top:20px;">
                <button type="submit" class="btn btn-primary" style="background:var(--azul-fundadores); border-radius: 8px;"><i class="fas fa-sync-alt"></i> Aplicar Filtros</button>
                <button type="submit" name="action" value="export" class="btn btn-secondary" style="background:var(--verde-solidario); border:none; border-radius: 8px;"><i class="fas fa-file-excel"></i> Descargar Excel</button>
            </div>
            </div>
        </form>
    </div>

    <div style="padding: 20px;">
        <?php if ($mostrar_informe_original): ?>
            <?php if ($errorArchivoOriginal): ?>
                <div style="padding: 20px; color: #c53030; background: #fff5f5; border: 1px solid #feb2b2; border-radius: 8px; margin-bottom: 20px;">
                    <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($errorArchivoOriginal); ?>
                </div>
            <?php else: ?>
                <div style="margin-bottom: 20px; display:flex; justify-content:space-between; align-items:center; gap:12px;">
                    <div>
                        <h3 style="margin:0; font-size:1rem; color: var(--azul-fundadores);">Informe original</h3>
                        <p style="margin:4px 0 0; color:#546e7a; font-size:0.9rem;">Archivo: <?php echo htmlspecialchars($informe_original_rel); ?> | Filas: <?php echo count($datosArchivoOriginal); ?></p>
                    </div>
                    <a href="reportes.php" class="btn" style="background:#f5f5f5; color:#2c3e50; border:1px solid #d1d5db; border-radius:8px; padding:8px 18px; text-decoration:none;">Volver a reportes</a>
                </div>
                <div class="table-responsive" style="max-height: 72vh; overflow:auto; border:1px solid #e2e8f0; border-radius:12px;">
                    <table style="width: 100%; border-collapse: collapse; table-layout: fixed;">
                        <thead>
                            <tr style="background: #f8f9fa;">
                                <?php foreach ($columnasArchivoOriginal as $col): ?>
                                    <th style="padding: 12px; border-bottom: 2px solid #edf2f7; text-align: left; font-size: 0.75rem; color: #4a5568; font-weight: 700; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 180px;"><?php echo htmlspecialchars((string)$col); ?></th>
                                <?php endforeach; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $rowNum = 1; ?>
                            <?php foreach ($datosArchivoOriginal as $fila): ?>
                                <?php if (empty(array_filter($fila, function($value) { return trim((string)$value) !== ''; }))): continue; endif; ?>
                                <tr style="border-bottom: 1px solid #f1f3f5;">
                                    <?php foreach ($fila as $celda): ?>
                                        <td style="padding: 10px; font-size: 0.82rem; color: #2d3748; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 180px;">
                                            <?php echo htmlspecialchars((string)$celda); ?>
                                        </td>
                                    <?php endforeach; ?>
                                </tr>
                                <?php $rowNum++; ?>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        <?php else: ?>
        <div class="table-responsive">
            <table style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr style="background: #f8f9fa;">
                        <th style="padding: 15px; border-bottom: 2px solid #edf2f7; text-align: left; font-size: 0.7rem; text-transform: uppercase; color: #718096; font-weight: 800;">Fecha</th>
                        <th style="padding: 15px; border-bottom: 2px solid #edf2f7; text-align: left; font-size: 0.7rem; text-transform: uppercase; color: #718096; font-weight: 800;">Colaborador / Cargo</th>
                        <th style="padding: 15px; border-bottom: 2px solid #edf2f7; text-align: left; font-size: 0.7rem; text-transform: uppercase; color: #718096; font-weight: 800;">AM (Ent / Sal)</th>
                        <th style="padding: 15px; border-bottom: 2px solid #edf2f7; text-align: left; font-size: 0.7rem; text-transform: uppercase; color: #718096; font-weight: 800;">PM (Ent / Sal)</th>
                        <th style="padding: 15px; border-bottom: 2px solid #edf2f7; text-align: left; font-size: 0.7rem; text-transform: uppercase; color: #718096; font-weight: 800;">Detalle Retraso</th>
                        <th style="padding: 15px; border-bottom: 2px solid #edf2f7; text-align: center; font-size: 0.7rem; text-transform: uppercase; color: #718096; font-weight: 800;">Estados</th>
                        <th style="padding: 15px; border-bottom: 2px solid #edf2f7; text-align: center; font-size: 0.7rem; text-transform: uppercase; color: #718096; font-weight: 800;">Observaciones</th>
                    </tr>
                </thead>

            <tbody>
                <?php if (!empty($asistencias)): ?>
                    <?php foreach ($asistencias as $a): ?>
                    <tr style="border-bottom: 1px solid #f1f3f5;">
                        <td style="padding: 15px;"><strong><?php echo date('d/m/Y', strtotime($a['fecha'])); ?></strong></td>
                        <td style="padding: 15px;">
                            <div style="font-weight: 700; color: #333;"><?php echo htmlspecialchars($a['nombre_completo']); ?></div>
                            <div style="font-size: 0.8rem; color: #777;"><?php echo htmlspecialchars($a['cargo_nom'] ?: 'N/A'); ?></div>
                        </td>
                        <td style="padding: 15px; vertical-align: top; white-space: nowrap;">
                            <span style="display:block; margin-bottom: 5px;"><?php echo format_time_12h($a['hora_e1']); ?> <small style="color:#aaa;">(E)</small></span>
                            <span style="display:block;"><?php echo format_time_12h($a['hora_s1']); ?> <small style="color:#aaa;">(S)</small></span>
                        </td>
                        <td style="padding: 15px; vertical-align: top; white-space: nowrap;">
                            <span style="display:block; margin-bottom: 5px;"><?php echo format_time_12h($a['hora_e2']); ?> <small style="color:#aaa;">(E)</small></span>
                            <span style="display:block;"><?php echo format_time_12h($a['hora_s2']); ?> <small style="color:#aaa;">(S)</small></span>
                        </td>
                        <td style="padding: 15px;">
                            <?php 
                                $horario_ref = [
                                    'entrada_am' => $a['s_e_am'] ?? $a['b_e_am'],
                                    'salida_am' => $a['s_s_am'] ?? $a['b_s_am'],
                                    'entrada_pm' => $a['s_e_pm'] ?? $a['b_e_pm'],
                                    'salida_pm' => $a['s_s_pm'] ?? $a['b_s_pm']
                                ];
                                $info = calcular_estado_asistencia($a, $horario_ref, $pdo);
                            ?>
                            <div style="display: flex; flex-direction: column; gap: 4px;">
                                <?php if ($info['minutos_am'] > 0): ?>
                                    <span class="badge badge-late" style="font-size: 0.7rem; padding: 4px 8px;">
                                        AM: +<?php echo $info['minutos_am']; ?> min
                                    </span>
                                <?php endif; ?>
                                <?php if ($info['minutos_pm'] > 0): ?>
                                    <span class="badge badge-late" style="font-size: 0.7rem; padding: 4px 8px;">
                                        PM: +<?php echo $info['minutos_pm']; ?> min
                                    </span>
                                <?php endif; ?>
                                <?php if (!$info['es_retraso'] && !$info['incompleta'] && count($info['estados']) == 1 && $info['estados'][0] == 'A TIEMPO'): ?>
                                    <small style="color:#2eb85c; font-weight:600;"><i class="fas fa-check-circle"></i> Cumplido</small>
                                <?php elseif (!$info['es_retraso']): ?>
                                    <small style="color:#718096; font-size: 0.75rem;">Sin retrasos de entrada</small>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td style="padding: 15px; text-align: center;">
                            <div style="display: flex; flex-direction: column; align-items: center; gap: 5px;">
                                <?php foreach ($info['estados'] as $index => $estado): 
                                    $icon = '';
                                    if ($a['tipo_novedad']) {
                                        $estado = strtoupper($a['tipo_novedad']);
                                        $icon = '<i class="fas fa-info-circle"></i>';
                                    } elseif ($estado === 'A TIEMPO') $icon = '<i class="fas fa-check-circle"></i>';
                                    elseif ($estado === 'RETRASO') $icon = '<i class="fas fa-clock"></i>';
                                    elseif ($estado === 'INCOMPLETA') $icon = '<i class="fas fa-exclamation-triangle"></i>';
                                    elseif ($estado === 'AUSENCIA') $icon = '<i class="fas fa-user-slash"></i>';
                                ?>
                                    <span class="badge <?php echo $a['tipo_novedad'] ? 'badge-info' : $info['clases'][$index]; ?>" style="width: 100%; max-width: 120px; display: flex; align-items: center; justify-content: center; gap: 6px; padding: 6px;">
                                        <?php echo $icon . ' ' . $estado; ?>
                                    </span>
                                <?php endforeach; ?>
                            </div>
                        </td>
                        <td style="padding: 15px; max-width: 240px; white-space: normal; vertical-align: top;">
                            <div style="margin-bottom: 8px; font-size: 0.85rem; color: #4a5568; line-height: 1.4; max-height: 4.2rem; overflow: hidden; text-overflow: ellipsis;">
                                <?php echo htmlspecialchars(!empty($a['observaciones']) ? $a['observaciones'] : 'Sin observaciones'); ?>
                            </div>
                            <button type="button" class="btn btn-sm" style="background:#edf2ff;color:#2c5282;border:1px solid #cbd5e0;border-radius: 8px; padding: 6px 10px; cursor: pointer;" onclick="editObservation(<?php echo $a['id_asistencia'] ?? 'null'; ?>, <?php echo json_encode($a['observaciones'] ?? ''); ?>, <?php echo $a['id_empleado']; ?>, '<?php echo $a['fecha']; ?>')">
                                <i class="fas fa-comment-alt" style="margin-right:6px;"></i>Agregar / Editar
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="7" style="text-align:center; padding:50px; color:#999;">No hay registros para este periodo o filtro.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
        </div>
    </div>
</div>
<?php endif; ?>
<?php include 'includes/footer.php'; ?>