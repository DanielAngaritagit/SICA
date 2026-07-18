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
 * @version     1.1.0
 * @description Reporte Web de Asistencia Estricta (Validación contra horarios Excel)
 * @license     UCC - Universidad Cooperativa de Colombia sede Bucaramanga
 * @year        2026
 */

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/helpers.php';

// 1. Manejo de Filtros
$fecha_inicio = !empty($_GET['fecha_inicio']) ? clean_input($_GET['fecha_inicio']) : date('Y-m-d', strtotime('-7 days'));
$fecha_fin = !empty($_GET['fecha_fin']) ? clean_input($_GET['fecha_fin']) : date('Y-m-d');
$id_empleado_filtro = !empty($_GET['id_empleado']) ? (int)$_GET['id_empleado'] : 0;

// Limitar el rango para evitar colapsar el servidor si hay miles de registros
$start_ts = strtotime($fecha_inicio);
$end_ts = strtotime($fecha_fin);
$days_diff = ($end_ts - $start_ts) / (60 * 60 * 24);

if ($days_diff > 31) {
    $error_msg = "Por favor seleccione un rango máximo de 31 días para un rendimiento óptimo.";
    $fecha_fin = date('Y-m-d', strtotime($fecha_inicio . ' +31 days'));
}

include 'includes/header.php';

// 2. Obtener lista de empleados y sus horarios
$where_emp = $id_empleado_filtro ? "AND e.id = ?" : "";
$params_emp = $id_empleado_filtro ? [$id_empleado_filtro] : [];

$sql_empleados = "SELECT e.id, e.documento, e.nombre_completo, COALESCE(c.nombre, 'Sin cargo') as cargo, 
                         hs.dia_semana, hs.entrada_am, hs.salida_am, hs.entrada_pm, hs.salida_pm,
                         h.entrada_am as b_e_am, h.salida_am as b_s_am, h.entrada_pm as b_e_pm, h.salida_pm as b_s_pm
                  FROM empleados e
                  LEFT JOIN cargos c ON e.id_cargo = c.id
                  LEFT JOIN horarios_semanales hs ON e.id = hs.id_empleado
                  LEFT JOIN horarios h ON e.id_horario = h.id
                  WHERE e.estado = 'activo' $where_emp
                  ORDER BY e.nombre_completo ASC, hs.dia_semana ASC";

$stmt_emp = $pdo->prepare($sql_empleados);
$stmt_emp->execute($params_emp);
$raw_data = $stmt_emp->fetchAll();

// Organizar datos de empleados y sus horarios
$empleados = [];
foreach ($raw_data as $row) {
    $emp_id = $row['id'];
    if (!isset($empleados[$emp_id])) {
        $empleados[$emp_id] = [
            'id' => $emp_id,
            'documento' => $row['documento'],
            'nombre' => $row['nombre_completo'],
            'cargo' => $row['cargo'],
            'horarios' => []
        ];
    }
    if ($row['dia_semana']) {
        $empleados[$emp_id]['horarios'][$row['dia_semana']] = [
            'e_am' => $row['entrada_am'],
            's_am' => $row['salida_am'],
            'e_pm' => $row['entrada_pm'],
            's_pm' => $row['salida_pm']
        ];
    }
    // Horario base como respaldo
    $empleados[$emp_id]['horario_base'] = [
        'e_am' => $row['b_e_am'],
        's_am' => $row['b_s_am'],
        'e_pm' => $row['b_e_pm'],
        's_pm' => $row['b_s_pm']
    ];
}

// 3. Obtener marcas de asistencia en el rango (JOIN robusto)
$sql_asistencia = "SELECT a.* FROM asistencia a 
                   JOIN empleados e ON a.id_empleado = e.id
                   WHERE a.fecha BETWEEN ? AND ? " . ($id_empleado_filtro ? "AND a.id_empleado = ?" : "");
$params_asist = [$fecha_inicio, $fecha_fin];
if ($id_empleado_filtro) $params_asist[] = $id_empleado_filtro;

$stmt_asist = $pdo->prepare($sql_asistencia);
$stmt_asist->execute($params_asist);
$marcas_raw = $stmt_asist->fetchAll();

$debug_count = count($marcas_raw);

$marcas = [];
foreach ($marcas_raw as $m) {
    // Asegurar que la fecha esté en formato YYYY-MM-DD para el índice
    $f_idx = date('Y-m-d', strtotime($m['fecha']));
    $marcas[$m['id_empleado']][$f_idx] = $m;
}

// 3.1 Obtener novedades en el rango para justificar ausencias o retrasos
$sql_novedades = "SELECT n.*, tn.nombre as tipo_nom, tn.afecta_tardanza 
                  FROM novedades n
                  JOIN tipos_novedad tn ON n.id_tipo_novedad = tn.id
                  WHERE n.estado = 'activo' 
                  AND (n.fecha_inicio <= ? AND n.fecha_fin >= ?)";
$stmt_nov = $pdo->prepare($sql_novedades);
$stmt_nov->execute([$fecha_fin, $fecha_inicio]);
$novedades_raw = $stmt_nov->fetchAll();

$novedades = [];
foreach ($novedades_raw as $nov) {
    $novedades[$nov['id_empleado']][] = $nov;
}

// 4. Generar el reporte comparativo
$reporte = [];
$totales = ['A TIEMPO' => 0, 'RETRASO' => 0, 'INCOMPLETA' => 0, 'AUSENCIA' => 0];

for ($d = $start_ts; $d <= $end_ts; $d += 86400) {
    $fecha_actual = date('Y-m-d', $d);
    $dia_semana = date('N', $d); // 1 (Lunes) a 7 (Domingo)

    foreach ($empleados as $emp_id => $emp) {
        $horario_hoy = $emp['horarios'][$dia_semana] ?? $emp['horario_base'] ?? null;
        
        // Si aun así no tiene horario programado, lo mostramos pero con aviso
        $sin_horario = false;
        if (!$horario_hoy || (!$horario_hoy['e_am'] && !$horario_hoy['e_pm'])) {
            $sin_horario = true;
        }

        $asist = $marcas[$emp_id][$fecha_actual] ?? null;
        $nov_hoy = null;
        if (isset($novedades[$emp_id])) {
            foreach ($novedades[$emp_id] as $n) {
                if ($fecha_actual >= $n['fecha_inicio'] && $fecha_actual <= $n['fecha_fin']) {
                    $nov_hoy = $n;
                    break;
                }
            }
        }
        
        if (!$asist) {
            if ($nov_hoy) {
                // No hay marca pero hay novedad -> JUSTIFICADO
                $estado = strtoupper($nov_hoy['tipo_nom']);
                $clase = 'badge-info';
                $detalle = "Novedad registrada: " . ($nov_hoy['observacion'] ?: 'Sin detalle');
            } elseif ($sin_horario) {
                // No hay marca y NO hay horario -> DIA LIBRE / NO ASIGNADO
                $estado = 'NO ASIGNADO';
                $clase = 'badge-absent';
                $detalle = 'Sin horario programado para este día';
            } else {
                // No hay marca pero hay horario -> AUSENCIA
                $estado = 'AUSENCIA';
                $clase = 'badge-absent';
                $detalle = 'No se encontraron marcas en el archivo biométrico para este día';
                $totales['AUSENCIA']++;
            }
        } else {
            // Hay marca, usar la lógica centralizada
            if ($sin_horario) {
                $estado = 'EXTRA';
                $clase = 'badge-ok';
                $detalle = 'Marcación en día/hora no programada';
            } else {
                $h_ref = [
                    'entrada_am' => $horario_hoy['e_am'],
                    'salida_am' => $horario_hoy['s_am'],
                    'entrada_pm' => $horario_hoy['e_pm'],
                    'salida_pm' => $horario_hoy['s_pm']
                ];
                $calc = calcular_estado_asistencia($asist, $h_ref, $pdo);
                
                // Priorizar estados para el reporte
                if ($nov_hoy) {
                    $estado = strtoupper($nov_hoy['tipo_nom']);
                    $clase = 'badge-info';
                    $detalle = "Justificado por Novedad: " . ($nov_hoy['observacion'] ?: $estado);
                } elseif (in_array('INCOMPLETA', $calc['estados'])) {
                    $estado = 'INCOMPLETA';
                    $clase = 'badge-warning';
                    $totales['INCOMPLETA']++;
                    $detalle = "Faltan marcas de entrada o salida obligatorias";
                } elseif (in_array('RETRASO', $calc['estados'])) {
                    $estado = 'RETRASO';
                    $clase = 'badge-late';
                    $totales['RETRASO']++;
                    $detalle = "Llegada tarde: " . ($calc['minutos_am'] > 0 ? "AM (+{$calc['minutos_am']}m) " : "") . ($calc['minutos_pm'] > 0 ? "PM (+{$calc['minutos_pm']}m)" : "");
                } else {
                    $estado = 'A TIEMPO';
                    $clase = 'badge-ok';
                    $totales['A TIEMPO']++;
                    $detalle = "Cumplió con su horario";
                }
        }

        $reporte[] = [
            'fecha' => $fecha_actual,
            'nombre' => $emp['nombre'],
            'documento' => $emp['documento'],
            'cargo' => $emp['cargo'],
            'estado' => $estado,
            'clase' => $clase,
            'detalle' => $detalle,
            'asist' => $asist
        ];
    }
}
}

// Ordenar reporte por fecha descendente
usort($reporte, function($a, $b) {
    return strcmp($b['fecha'], $a['fecha']);
});

?>

<div class="container-fluid" style="padding: 20px;">
    <!-- Encabezado -->
    <div style="display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 25px;">
        <div>
            <h2 style="color:var(--azul-fundadores); margin:0; font-weight: 800;">
                <i class="fas fa-clipboard-check" style="color: var(--verde-solidario);"></i> Reporte de Asistencia Estricta
            </h2>
            <p style="color: var(--gris-equidad); margin: 0;">Comparativo de marcas reales vs. horarios institucionales importados.</p>
        </div>
        <div style="text-align: right;">
            <span class="badge badge-info" style="font-size: 0.9rem; padding: 10px 15px;">
                <i class="fas fa-calendar-alt"></i> Periodo: <?php echo date('d/m/Y', $start_ts); ?> - <?php echo date('d/m/Y', $end_ts); ?>
            </span>
        </div>
    </div>

    <!-- Filtros -->
    <div class="card" style="padding: 25px; margin-bottom: 30px; border-radius: 15px; box-shadow: var(--shadow-sm);">
        <form method="GET" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; align-items: flex-end;">
            <div class="form-group" style="margin:0;">
                <label style="font-weight:700; font-size:0.8rem; color:var(--azul-fundadores);">FECHA INICIO</label>
                <input type="date" name="fecha_inicio" class="form-control" value="<?php echo $fecha_inicio; ?>">
            </div>
            <div class="form-group" style="margin:0;">
                <label style="font-weight:700; font-size:0.8rem; color:var(--azul-fundadores);">FECHA FIN</label>
                <input type="date" name="fecha_fin" class="form-control" value="<?php echo $fecha_fin; ?>">
            </div>
            <div class="form-group" style="margin:0;">
                <label style="font-weight:700; font-size:0.8rem; color:var(--azul-fundadores);">EMPLEADO</label>
                <select name="id_empleado" class="form-control">
                    <option value="0">-- Todos los Colaboradores --</option>
                    <?php 
                    $emp_list = $pdo->query("SELECT id, nombre_completo FROM empleados WHERE estado = 'activo' ORDER BY nombre_completo")->fetchAll();
                    foreach ($emp_list as $e): 
                    ?>
                        <option value="<?php echo $e['id']; ?>" <?php echo $id_empleado_filtro == $e['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($e['nombre_completo'] ?? ''); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <button type="submit" class="btn btn-primary" style="background: var(--azul-diversidad); width: 100%; height: 45px; border-radius: 10px;">
                    <i class="fas fa-search"></i> Generar Reporte
                </button>
            </div>
        </form>
    </div>

    <!-- Aviso si no hay marcas -->
    <?php if ($debug_count === 0): ?>
        <div class="alert alert-warning" style="background: #fffaf0; border: 1px solid #feebc8; color: #744210; padding: 15px; border-radius: 10px; margin-bottom: 25px; display: flex; align-items: center; gap: 10px;">
            <i class="fas fa-exclamation-circle" style="font-size: 1.2rem;"></i>
            <div>
                <strong>Aviso:</strong> No se encontraron registros de marcaciones (entradas/salidas) para el rango seleccionado. 
                Todos los empleados con horario programado aparecerán como <strong>AUSENCIA</strong> hasta que se carguen los logs de asistencia o se registren marcas manuales.
            </div>
        </div>
    <?php endif; ?>

    <!-- Resumen de Totales -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 15px; margin-bottom: 30px;">
        <?php 
        $cards = [
            ['title' => 'A Tiempo', 'val' => $totales['A TIEMPO'], 'color' => 'var(--verde-solidario)', 'icon' => 'fa-check-circle'],
            ['title' => 'Retrasos', 'val' => $totales['RETRASO'], 'color' => '#e53e3e', 'icon' => 'fa-clock'],
            ['title' => 'Incompletas', 'val' => $totales['INCOMPLETA'], 'color' => '#d69e2e', 'icon' => 'fa-exclamation-triangle'],
            ['title' => 'Ausencias', 'val' => $totales['AUSENCIA'], 'color' => '#718096', 'icon' => 'fa-user-slash'],
        ];
        foreach ($cards as $c):
        ?>
        <div class="card" style="padding: 15px; border-left: 5px solid <?php echo $c['color']; ?>; border-radius: 10px;">
            <div style="font-size: 0.75rem; font-weight: 800; color: #777; text-transform: uppercase;"><?php echo $c['title']; ?></div>
            <div style="display: flex; justify-content: space-between; align-items: center;">
                <span style="font-size: 1.8rem; font-weight: 900; color: <?php echo $c['color']; ?>;"><?php echo $c['val']; ?></span>
                <i class="fas <?php echo $c['icon']; ?>" style="font-size: 1.5rem; color: #eee;"></i>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Tabla de Resultados -->
    <div class="card" style="padding: 0; border: none; border-radius: 15px; overflow: hidden; box-shadow: var(--shadow-md);">
        <div class="table-responsive">
            <table class="table" style="margin-bottom: 0;">
                <thead style="background: var(--azul-fundadores); color: white;">
                    <tr>
                        <th style="padding: 15px; font-size: 0.8rem;">FECHA</th>
                        <th style="padding: 15px; font-size: 0.8rem;">COLABORADOR / CARGO</th>
                        <th style="padding: 15px; font-size: 0.8rem; text-align: center;">ENTRADAS MARCADAS</th>
                        <th style="padding: 15px; font-size: 0.8rem; text-align: center;">ESTADO</th>
                        <th style="padding: 15px; font-size: 0.8rem;">DETALLE</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($reporte)): ?>
                        <tr><td colspan="5" style="text-align:center; padding:50px; color:#999;">No hay horarios programados ni asistencias para el periodo seleccionado.</td></tr>
                    <?php else: ?>
                        <?php foreach ($reporte as $r): ?>
                        <tr style="border-bottom: 1px solid #f1f3f5;">
                            <td style="padding: 15px; font-weight: 700; color: #444;"><?php echo date('d/m/Y', strtotime($r['fecha'])); ?></td>
                            <td style="padding: 15px;">
                                <div style="font-weight: 800; color: var(--azul-fundadores);"><?php echo htmlspecialchars($r['nombre'] ?? ''); ?></div>
                                <div style="font-size: 0.75rem; color: #888;"><?php echo htmlspecialchars($r['cargo'] ?? ''); ?></div>
                            </td>
                            <td style="padding: 15px; text-align: center;">
                                <?php if ($r['asist']): ?>
                                    <div style="font-size: 0.85rem;">
                                        <span class="badge badge-light" title="Entrada 1">AM: <?php echo format_time_12h($r['asist']['hora_e1']); ?></span>
                                        <span class="badge badge-light" title="Entrada 2">PM: <?php echo format_time_12h($r['asist']['hora_e2']); ?></span>
                                    </div>
                                <?php else: ?>
                                    <span style="color: #ccc;">--</span>
                                <?php endif; ?>
                            </td>
                            <td style="padding: 15px; text-align: center;">
                                <span class="badge <?php echo $r['clase']; ?>" style="padding: 8px 12px; min-width: 110px; font-size: 0.7rem; font-weight: 800;">
                                    <?php echo $r['estado']; ?>
                                </span>
                            </td>
                            <td style="padding: 15px; font-size: 0.85rem; color: #666;">
                                <?php echo $r['detalle']; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<style>
    .badge-ok { background: #c6f6d5; color: #22543d; }
    .badge-late { background: #fed7d7; color: #822727; }
    .badge-warning { background: #fef3c7; color: #92400e; }
    .badge-absent { background: #edf2f7; color: #2d3748; border: 1px dashed #cbd5e0; }
    .badge-light { background: #f7fafc; color: #4a5568; border: 1px solid #e2e8f0; margin: 2px; }
    .table tr:hover { background-color: #fcfcfc; }
</style>

<?php include 'includes/footer.php'; ?>

<script>
console.log(
  "%c Desarrollado por Keiner Daniel Bautista Angarita para la Universidad Cooperativa de Colombia sede Bucaramanga 2026", 
  "background: #222; color: #7e01bcff; font-size: 20px; font-weight: bold;"
);
</script>
