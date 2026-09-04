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
 * @description Dashboard principal y resumen estadístico de asistencia diaria.
 * @license     UCC - Universidad Cooperativa de Colombia sede Bucaramanga
 * @year        2026
 */
require_once 'config/db.php';
require_once 'includes/helpers.php';
include 'includes/header.php';

$hoy_real = date('Y-m-d');
$fecha_inicio = clean_input($_GET['fecha_inicio'] ?? '');
$fecha_fin = clean_input($_GET['fecha_fin'] ?? '');

// Si no hay fechas definidas, intentamos buscar el último registro para que el Dashboard no inicie vacío
if (empty($fecha_inicio) || empty($fecha_fin)) {
    $stmtRange = $pdo->query("SELECT MAX(fecha) as max_f FROM asistencia");
    $max_f = $stmtRange->fetchColumn();
    
    if ($max_f) {
        $fecha_inicio = $max_f;
        $fecha_fin = $max_f;
    } else {
        $fecha_inicio = $hoy_real;
        $fecha_fin = $hoy_real;
    }
}
$es_hoy = ($fecha_inicio == $hoy_real && $fecha_fin == $hoy_real);

// Inicializar stats
$stats = [
    'tardes' => 0,
    'sin_marca' => 0,
    'a_tiempo' => 0,
    'ausencias' => 0,
    'total_empleados' => 0,
    'total_presentes' => 0,
    'fecha_stats' => date('d/m/Y', strtotime($fecha_inicio)) . ' a ' . date('d/m/Y', strtotime($fecha_fin)),
    'es_hoy' => $es_hoy
];

try {
    // 1. Obtener todos los empleados activos
    $sql_e = "SELECT e.id, e.nombre_completo, e.documento, c.nombre as cargo,
                     h.entrada_am as b_e_am, h.salida_am as b_s_am, h.entrada_pm as b_e_pm, h.salida_pm as b_s_pm
              FROM empleados e
              LEFT JOIN cargos c ON e.id_cargo = c.id
              LEFT JOIN horarios h ON e.id_horario = h.id
              WHERE e.estado = 'activo'
              ORDER BY e.nombre_completo ASC";
    $empleados_db = $pdo->query($sql_e)->fetchAll(PDO::FETCH_ASSOC);
    $stats['total_empleados'] = count($empleados_db);

    // 2. Obtener TODA la asistencia del periodo con horarios semanales
    $asistencias_raw = $pdo->prepare("SELECT a.*, hs.entrada_am as s_e_am, hs.salida_am as s_s_am, hs.entrada_pm as s_e_pm, hs.salida_pm as s_s_pm 
                                       FROM asistencia a 
                                       LEFT JOIN horarios_semanales hs ON (a.id_empleado = hs.id_empleado AND hs.dia_semana = EXTRACT(ISODOW FROM a.fecha))
                                       WHERE a.fecha BETWEEN ? AND ?");
    $asistencias_raw->execute([$fecha_inicio, $fecha_fin]);
    $asist_data = [];
    foreach ($asistencias_raw->fetchAll(PDO::FETCH_ASSOC) as $a) { $asist_data[$a['id_empleado']][$a['fecha']] = $a; }

    // Arrays para guardar detalles clasificados
    $lista_tarde = [];
    $lista_incompleto = [];
    $lista_a_tiempo = [];
    $lista_ausente = [];

    // 3. Procesar día por día igual que en reportes.php
    $start = strtotime($fecha_inicio);
    $end = strtotime($fecha_fin);
    $stats_diarias_map = [];

    for ($d = $start; $d <= $end; $d += 86400) {
        $f = date('Y-m-d', $d);
        $presentes_hoy = 0;
        $tardes_hoy = 0;

        foreach ($empleados_db as $emp) {
            $emp_id = $emp['id'];
            $asist = $asist_data[$emp_id][$f] ?? null;

            $reg = [
                'id_empleado' => $emp_id,
                'fecha' => $f,
                'hora_e1' => $asist['hora_e1'] ?? null,
                'hora_s1' => $asist['hora_s1'] ?? null,
                'hora_e2' => $asist['hora_e2'] ?? null,
                'hora_s2' => $asist['hora_s2'] ?? null,
                's_e_am' => $asist['s_e_am'] ?? null,
                's_s_am' => $asist['s_s_am'] ?? null,
                's_e_pm' => $asist['s_e_pm'] ?? null,
                's_s_pm' => $asist['s_s_pm'] ?? null,
                'b_e_am' => $emp['b_e_am'], 'b_s_am' => $emp['b_s_am'],
                'b_e_pm' => $emp['b_e_pm'], 'b_s_pm' => $emp['b_s_pm']
            ];

            $h_ref = [
                'entrada_am' => $reg['s_e_am'] ?? $reg['b_e_am'],
                'salida_am' => $reg['s_s_am'] ?? $reg['b_s_am'],
                'entrada_pm' => $reg['s_e_pm'] ?? $reg['b_e_pm'],
                'salida_pm' => $reg['s_s_pm'] ?? $reg['b_s_pm']
            ];

            $check = calcular_estado_asistencia($reg, $h_ref, $pdo);
            $empleado_detalle = [
                'nombre_completo' => $emp['nombre_completo'],
                'cargo' => $emp['cargo'],
                'hora_e1' => $reg['hora_e1'],
                'hora_s1' => $reg['hora_s1'],
                'hora_e2' => $reg['hora_e2'],
                'hora_s2' => $reg['hora_s2'],
                'fecha' => $f
            ];

            if (in_array('AUSENCIA', $check['estados'])) {
                $stats['ausencias']++;
                $lista_ausente[] = $empleado_detalle;
            } else {
                $presentes_hoy++;
                $stats['total_presentes']++;
                
                // Exclusividad para gráficos: Un empleado no puede sumar a 2 métricas principales del pie chart
                $clasificado = false;
                
                if (in_array('INCOMPLETA', $check['estados'])) {
                    $stats['sin_marca']++;
                    $lista_incompleto[] = $empleado_detalle;
                    $clasificado = true;
                }
                
                if (in_array('RETRASO', $check['estados'])) {
                    $stats['tardes']++;
                    $tardes_hoy++;
                    $lista_tarde[] = $empleado_detalle;
                    if (!$clasificado) {
                        $clasificado = true;
                    }
                }
                
                if (!$clasificado && in_array('A TIEMPO', $check['estados'])) {
                    $stats['a_tiempo']++;
                    $lista_a_tiempo[] = $empleado_detalle;
                }
            }
        }
        $stats_diarias_map[$f] = [
            'fecha' => date('d M', $d),
            'presentes' => $presentes_hoy,
            'tardes' => $tardes_hoy
        ];
    }

    $hay_datos_fecha = ($stats['total_presentes'] > 0);
    $stats_diarias = array_values($stats_diarias_map);

} catch (PDOException $e) {
    echo "<div class='alert alert-danger'>Error de sistema: " . $e->getMessage() . "</div>";
}

// ===== CÁLCULO NUEVO CON MÉTRICAS CONSISTENTES (v2.0) =====
// Usar cálculo por REGISTROS (recomendado para períodos con múltiples días)
$metricas = calcular_metricas_por_registros($stats, ['decimales' => 2]);

// Extraer variables para compatibilidad con template actual
$total = $metricas['total'];
$pct_tardes = $metricas['pct_tardes'];
$pct_incompletas = $metricas['pct_incompletas'];
$pct_a_tiempo = $metricas['pct_a_tiempo'];
$pct_ausencias = $metricas['pct_ausencias'];

// Tasa de Impuntualidad (usando fórmula básica: Registros_Tarde / Total_Registros)
$impuntualidad = calcular_tasa_impuntualidad(
    $stats['tardes'],
    $total,
    $stats['total_empleados'],
    $stats['ausencias'],
    'basico'
);

// Lógica de filtrado por categoría
$detalle_empleados = [];
$categoria_nombre = '';
$cat_filtro = clean_input($_GET['cat'] ?? null);

if ($cat_filtro) {
    switch ($cat_filtro) {
        case 'tarde':
            $categoria_nombre = 'Llegadas Tarde';
            $detalle_empleados = $lista_tarde;
            break;
        case 'a_tiempo':
            $categoria_nombre = 'A Tiempo';
            $detalle_empleados = $lista_a_tiempo;
            break;
        case 'ausente':
            $categoria_nombre = 'Ausentes';
            $detalle_empleados = $lista_ausente;
            break;
        case 'incompleto':
            $categoria_nombre = 'Incompletas';
            $detalle_empleados = $lista_incompleto;
            break;
    }
}
?>

<style>
/* Estilos Dashboard Premium - Layout Restaurado */
.dashboard-card {
    background: rgba(255, 255, 255, 0.9);
    backdrop-filter: blur(12px);
    -webkit-backdrop-filter: blur(12px);
    border: 1px solid rgba(255, 255, 255, 0.4);
    border-radius: 24px;
    box-shadow: 0 10px 40px rgba(0,0,0,0.06);
    padding: 35px;
    margin-bottom: 30px;
}
.dashboard-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 40px;
}
.dashboard-title {
    margin: 0;
    font-size: 1.7rem;
    font-weight: 800;
    color: var(--ucc-dark);
    border-left: 6px solid var(--azul-diversidad);
    padding-left: 20px;
}
.status-badge {
    background: linear-gradient(135deg, #e8f5e9, #c8e6c9);
    color: #2e7d32;
    padding: 6px 14px;
    border-radius: 50px;
    font-size: 0.7rem;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 1px;
    margin-left: 15px;
}
.status-badge.historical {
    background: linear-gradient(135deg, #fff3cd, #ffeeba);
    color: #856404;
}

/* Layout de Gráficos (Fila Principal) */
.main-charts-row {
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 100px;
    margin-bottom: 50px;
    padding: 20px 0;
}

@media (max-width: 850px) {
    .main-charts-row {
        flex-direction: column;
        gap: 40px;
    }
}

.chart-wrapper {
    position: relative;
    width: 280px;
    height: 280px;
}
.chart-center-content {
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    text-align: center;
    pointer-events: none;
    width: 80%;
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: center;
    z-index: 5;
}
.chart-value {
    font-size: 2.6rem;
    font-weight: 900;
    line-height: 1;
    margin-bottom: 2px;
    color: var(--ucc-dark);
    transition: all 0.2s ease;
}
.chart-label {
    font-size: 0.75rem;
    color: #777;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.8px;
    line-height: 1.2;
    transition: all 0.2s ease;
}

.total-summary-circle {
    width: 220px;
    height: 220px;
    border-radius: 50%;
    border: 12px solid #e3f2fd;
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: center;
    background: white;
    box-shadow: 0 15px 35px rgba(0, 172, 201, 0.1);
    position: relative;
    transition: transform 0.3s ease;
}
.total-summary-circle:hover {
    transform: scale(1.05);
}
.total-number {
    font-size: 3.5rem;
    font-weight: 800;
    color: var(--azul-diversidad);
    line-height: 1;
}
.total-label {
    font-size: 0.9rem;
    color: #555;
    font-weight: 600;
    margin-top: 5px;
}

/* Iconos de Estadísticas (Fila Inferior) */
.stats-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 20px;
    border-top: 1px solid rgba(0,0,0,0.06);
    padding-top: 40px;
}

@media (max-width: 768px) {
    .stats-grid {
        grid-template-columns: 1fr 1fr;
    }
}

.stat-card {
    text-decoration: none;
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 15px;
    border-radius: 16px;
    transition: all 0.3s ease;
    border: 1px solid transparent;
}
.stat-card:hover, .stat-card.active {
    background: rgba(255, 255, 255, 0.8);
    box-shadow: 0 8px 20px rgba(0,0,0,0.05);
    border-color: rgba(0,0,0,0.05);
    transform: translateY(-3px);
}

.icon-circle {
    width: 54px;
    height: 54px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 1.2rem;
    box-shadow: 0 6px 15px rgba(0,0,0,0.1);
}
.icon-circle.red { background: #e55353; }
.icon-circle.yellow { background: #f9b115; }
.icon-circle.green { background: #2eb85c; }
.icon-circle.blue { background: #00acc9; }

.stat-info {
    display: flex;
    flex-direction: column;
}
.stat-name {
    font-size: 0.95rem;
    font-weight: 700;
    color: #333;
}
.stat-count {
    font-size: 0.8rem;
    color: #777;
    font-weight: 600;
}

/* Sección de Tendencia */
.trend-section {
    margin-top: 40px;
    background: rgba(248, 250, 252, 0.6);
    border-radius: 20px;
    padding: 25px;
    border: 1px solid rgba(0,0,0,0.03);
}
.trend-title {
    font-size: 1.1rem;
    font-weight: 800;
    color: var(--ucc-dark);
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    gap: 10px;
}

.date-picker-capsule {
    background: white;
    padding: 6px 6px 6px 18px;
    border-radius: 50px;
    border: 2px solid var(--azul-diversidad);
    display: flex;
    align-items: center;
    gap: 10px;
    box-shadow: 0 4px 12px rgba(0, 172, 201, 0.1);
}
.date-picker-capsule input {
    border: none;
    outline: none;
    font-weight: 600;
    color: #333;
    font-size: 0.9rem;
    cursor: pointer;
}
.date-picker-capsule .btn-apply {
    background: #555;
    color: white;
    border: none;
    padding: 8px 20px;
    border-radius: 50px;
    font-weight: 700;
    cursor: pointer;
    transition: background 0.3s;
}
.date-picker-capsule .btn-apply:hover { background: #333; }

/* Responsividad Avanzada */
@media (max-width: 768px) {
    html, body {
        width: 100%;
        margin: 0;
        padding: 0;
        overflow-x: hidden;
        position: relative;
    }
    .container {
        max-width: 100% !important;
        width: 100% !important;
        margin: 0 !important;
        padding: 10px !important;
        box-sizing: border-box;
    }
    header {
        padding: 0.75rem 10px !important;
        width: 100% !important;
        max-width: 100% !important;
        box-sizing: border-box;
        left: 0;
    }
    .dashboard-card {
        padding: 20px 15px;
        border-radius: 12px;
        margin-bottom: 20px;
        width: 100%;
    }
    .dashboard-header {
        flex-direction: column;
        align-items: stretch;
        gap: 15px;
    }
    .dashboard-header > div:first-child {
        flex-wrap: wrap;
        gap: 8px;
    }
    .status-badge {
        margin-left: 0;
        display: inline-block;
        font-size: 0.65rem;
    }
    .dashboard-title {
        font-size: 1.2rem;
        padding-left: 12px;
        border-left-width: 4px;
        width: 100%;
    }
    .date-picker-capsule {
        width: 100%;
        max-width: 100%;
        box-sizing: border-box;
        padding: 8px 12px;
        flex-wrap: wrap;
        justify-content: center;
        border-radius: 12px;
    }
    .date-picker-capsule input {
        width: calc(50% - 12px);
        font-size: 0.8rem;
        text-align: center;
    }
    .date-picker-capsule .btn-apply {
        width: 100%;
        margin-top: 8px;
        padding: 10px;
    }
    .main-charts-row {
        gap: 25px;
        padding: 10px 0;
    }
    .chart-wrapper {
        width: 200px;
        height: 200px;
    }
    .chart-value {
        font-size: 1.8rem;
    }
    .total-summary-circle {
        width: 170px;
        height: 170px;
        border-width: 6px;
    }
    .total-number {
        font-size: 2.2rem;
    }
    .stats-grid {
        grid-template-columns: 1fr;
        gap: 15px;
    }
    .actions-buttons {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 480px) {
    .dashboard-title {
        font-size: 1.1rem;
    }
    .icon-circle {
        width: 44px;
        height: 44px;
        font-size: 1rem;
    }
    .stat-name {
        font-size: 0.85rem;
    }
    .stat-card {
        padding: 10px;
        gap: 10px;
    }
}
/* Acciones Rápidas Estilizadas */
.actions-card h2 {
    margin: 0 0 25px 0;
    font-size: 1.4rem;
    color: var(--ucc-dark);
}
.actions-buttons {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
    gap: 20px;
}
.btn-action {
    padding: 22px;
    border-radius: 18px;
    text-decoration: none;
    font-weight: 700;
    display: flex;
    align-items: center;
    gap: 18px;
    transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    border: 1px solid rgba(0,0,0,0.04);
}
.btn-action.primary {
    background: linear-gradient(135deg, #469ba7, #3a838d);
    color: white;
    box-shadow: 0 10px 20px rgba(70, 155, 167, 0.2);
}
.btn-action.secondary {
    background: linear-gradient(135deg, #6c757d, #495057);
    color: white;
    box-shadow: 0 10px 20px rgba(108, 117, 125, 0.2);
}
.btn-action:hover {
    transform: translateY(-5px) scale(1.02);
    box-shadow: 0 15px 30px rgba(0,0,0,0.15);
    color: white;
}
.btn-action i {
    font-size: 1.6rem;
    opacity: 0.9;
}
.btn-action span {
    font-size: 1.05rem;
    display: block;
}
.btn-action small {
    display: block;
    font-weight: 400;
    opacity: 0.8;
    font-size: 0.8rem;
    margin-top: 2px;
}
</style>

<div class="dashboard-card">
    <div class="dashboard-header">
        <div style="display: flex; align-items: center;">
            <h2 class="dashboard-title">Resumen de Asistencia por Rango</h2>
            <?php if ($es_hoy): ?>
                <span class="status-badge">EN VIVO</span>
            <?php else: ?>
                <span class="status-badge historical">HISTÓRICO</span>
            <?php endif; ?>
        </div>
        
        <form id="dateForm" action="index.php" method="GET" class="date-picker-capsule">
            <input type="date" name="fecha_inicio" id="fechaInicio" class="restrict-dates" value="<?php echo htmlspecialchars($fecha_inicio); ?>">
            <span style="color: #ccc;">|</span>
            <input type="date" name="fecha_fin" id="fechaFin" class="restrict-dates" value="<?php echo htmlspecialchars($fecha_fin); ?>">
            <?php if ($cat_filtro): ?><input type="hidden" name="cat" value="<?php echo htmlspecialchars($cat_filtro); ?>"><?php endif; ?>
            <button type="submit" class="btn-apply">Aplicar</button>
        </form>
    </div>

    <?php if (!$hay_datos_fecha): ?>
    <div style="background-color: #fff3cd; color: #856404; padding: 15px 25px; border-radius: 12px; margin-bottom: 30px; border-left: 5px solid #ffeeba; display: flex; align-items: center; gap: 12px; font-size: 0.95rem;">
        <i class="fas fa-exclamation-circle" style="font-size: 1.2rem;"></i>
        <span>No se encontraron registros de asistencia para el rango seleccionado. Intente otro rango o procese un archivo biométrico.</span>
    </div>
    <?php endif; ?>

    <!-- Layout de Gráficos de Alto Impacto -->
    <div class="main-charts-row">
        <div class="chart-wrapper">
            <canvas id="assistanceChart"></canvas>
            <div class="chart-center-content" id="chartCenter">
                <div class="chart-value" id="centerValue" style="color: <?php
                    if ($cat_filtro === 'a_tiempo') echo '#2eb85c';
                    elseif ($cat_filtro === 'ausente') echo '#00acc9';
                    elseif ($cat_filtro === 'tarde') echo '#e55353';
                    elseif ($cat_filtro === 'incompleto') echo '#f9b115';
                    else echo '#e55353';
                ?>;">
                    <?php
                        if ($cat_filtro === 'a_tiempo') echo $pct_a_tiempo . '%';
                        elseif ($cat_filtro === 'ausente') echo $pct_ausencias . '%';
                        elseif ($cat_filtro === 'tarde') echo $pct_tardes . '%';
                        elseif ($cat_filtro === 'incompleto') echo $pct_incompletas . '%';
                        else echo $pct_tardes . '%';
                    ?>
                </div>
                <div class="chart-label" id="centerLabel">
                    <?php
                        if ($cat_filtro === 'a_tiempo') echo 'A Tiempo';
                        elseif ($cat_filtro === 'ausente') echo 'Ausencias';
                        elseif ($cat_filtro === 'tarde') echo 'Llegadas Tarde';
                        elseif ($cat_filtro === 'incompleto') echo 'Incompletas';
                        else echo 'Tasa de<br>Impuntualidad';
                    ?>
                </div>
            </div>
        </div>
        
        <div class="total-summary-circle">
            <div class="total-number">
                <?php
                    if ($cat_filtro === 'a_tiempo') echo $stats['a_tiempo'];
                    elseif ($cat_filtro === 'ausente') echo $stats['ausencias'];
                    elseif ($cat_filtro === 'tarde') echo $stats['tardes'];
                    elseif ($cat_filtro === 'incompleto') echo $stats['sin_marca'];
                    else echo $metricas['total'];
                ?>
            </div>
            <div class="total-label">
                <?php
                    if ($cat_filtro) echo 'Total ' . $categoria_nombre;
                    else echo $metricas['base_descriptiva'];
                ?>
            </div>
        </div>
    </div>

    <!-- Iconos de Navegación Rápida -->
    <div class="stats-grid">
        <a href="index.php?fecha_inicio=<?php echo $fecha_inicio; ?>&fecha_fin=<?php echo $fecha_fin; ?>&cat=tarde" class="stat-card <?php echo $cat_filtro === 'tarde' ? 'active' : ''; ?>">
            <div class="icon-circle red">
                <i class="fas fa-clock"></i>
            </div>
            <div class="stat-info">
                <span class="stat-name">Llegadas Tarde</span>
                <span class="stat-count">(<?php echo $stats['tardes']; ?> / <?php echo $pct_tardes; ?>%)</span>
            </div>
        </a>
        
        <a href="index.php?fecha_inicio=<?php echo $fecha_inicio; ?>&fecha_fin=<?php echo $fecha_fin; ?>&cat=incompleto" class="stat-card <?php echo $cat_filtro === 'incompleto' ? 'active' : ''; ?>">
            <div class="icon-circle yellow">
                <i class="fas fa-exclamation-triangle"></i>
            </div>
            <div class="stat-info">
                <span class="stat-name">Incompletas</span>
                <span class="stat-count">(<?php echo $stats['sin_marca']; ?> / <?php echo $pct_incompletas; ?>%)</span>
            </div>
        </a>

        <a href="index.php?fecha_inicio=<?php echo $fecha_inicio; ?>&fecha_fin=<?php echo $fecha_fin; ?>&cat=a_tiempo" class="stat-card <?php echo $cat_filtro === 'a_tiempo' ? 'active' : ''; ?>">
            <div class="icon-circle green">
                <i class="fas fa-check-circle"></i>
            </div>
            <div class="stat-info">
                <span class="stat-name">A Tiempo</span>
                <span class="stat-count">(<?php echo $stats['a_tiempo']; ?> / <?php echo $pct_a_tiempo; ?>%)</span>
            </div>
        </a>

        <a href="index.php?fecha_inicio=<?php echo $fecha_inicio; ?>&fecha_fin=<?php echo $fecha_fin; ?>&cat=ausente" class="stat-card <?php echo $cat_filtro === 'ausente' ? 'active' : ''; ?>">
            <div class="icon-circle blue">
                <i class="fas fa-user-times"></i>
            </div>
            <div class="stat-info">
                <span class="stat-name">Ausencias</span>
                <span class="stat-count">(<?php echo $stats['ausencias']; ?> / <?php echo $pct_ausencias; ?>%)</span>
            </div>
        </a>
    </div>

    <!-- Sección de Tendencias (Opcional, pero intuitiva para rangos) -->
    <?php if ($fecha_inicio !== $fecha_fin || count($stats_diarias) > 1): ?>
    <div class="trend-section">
        <div class="trend-title">
            <i class="fas fa-chart-line" style="color: var(--azul-diversidad);"></i>
            Análisis de Tendencia Histórica
        </div>
        <div style="height: 250px; width: 100%;">
            <canvas id="trendChart"></canvas>
        </div>
    </div>
    <?php endif; ?>

    <?php if ($cat_filtro && !empty($detalle_empleados)): ?>
    <div class="detail-table-card">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
            <h3 style="margin:0;">Detalle: <?php echo $categoria_nombre; ?></h3>
            <a href="index.php?fecha_inicio=<?php echo $fecha_inicio; ?>&fecha_fin=<?php echo $fecha_fin; ?>" class="btn btn-secondary" style="padding: 5px 15px; font-size: 0.85rem;">Limpiar Filtro</a>
        </div>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>Colaborador</th>
                        <th>Cargo</th>
                        <?php if ($cat_filtro === 'tarde' || $cat_filtro === 'incompleto'): ?>
                        <th>Marcaciones</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($detalle_empleados as $det): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($det['nombre_completo'] ?? ''); ?></strong></td>
                        <td><small><?php echo htmlspecialchars($det['cargo'] ?? ''); ?></small></td>
                        <?php if ($cat_filtro === 'tarde' || $cat_filtro === 'incompleto'): ?>
                        <td>
                            <small>
                                <?php
                                    $marcas = array_filter([$det['hora_e1'] ?? null, $det['hora_s1'] ?? null, $det['hora_e2'] ?? null, $det['hora_s2'] ?? null]);
                                    echo !empty($marcas) ? implode(' | ', array_map('format_time_12h', $marcas)) : 'Sin marcas';
                                ?>
                            </small>
                        </td>
                        <?php endif; ?>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php elseif ($cat_filtro): ?>
    <div class="detail-table-card">
        <p style="text-align: center; color: #666; font-style: italic;">No hay colaboradores en la categoría "<?php echo $categoria_nombre; ?>" para esta fecha.</p>
    </div>
    <?php endif; ?>
</div>

<div class="dashboard-card actions-card">
    <h2 class="dashboard-title" style="margin-bottom: 25px; border:none; padding:0;">Acciones Rápidas</h2>
    <div class="actions-buttons">
        <a href="carga_masiva.php" class="btn-action primary">
            <i class="fas fa-file-upload" style="font-size: 1.5rem;"></i>
            <div style="display: flex; flex-direction: column;">
                <span>Cargar Asistencia</span>
                <small style="font-weight: 400; opacity: 0.8;">Procesar archivo biométrico (Excel)</small>
            </div>
        </a>
        <a href="empleados.php" class="btn-action secondary">
            <i class="fas fa-users-cog" style="font-size: 1.5rem;"></i>
            <div style="display: flex; flex-direction: column;">
                <span>Gestión de Empleados</span>
                <small style="font-weight: 400; opacity: 0.8;">Configurar cargos y horarios</small>
            </div>
        </a>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // --- Gráfico de Dona (Distribución) ---
    const canvasAssistance = document.getElementById('assistanceChart');
    if (canvasAssistance) {
        const ctxAssistance = canvasAssistance.getContext('2d');
    const aTiempo = <?php echo $stats['a_tiempo']; ?>;
    const aTarde = <?php echo $stats['tardes']; ?>;
    const sinMarca = <?php echo $stats['sin_marca']; ?>;
    const ausencias = <?php echo $stats['ausencias']; ?>;
    const catFiltro = <?php echo json_encode($cat_filtro); ?>;
    const centerValue = document.getElementById('centerValue');
    const centerLabel = document.getElementById('centerLabel');
    const totalEmps = <?php echo $total; ?>;
    
    // Función para encontrar y mostrar el segmento con mayor cantidad
    const mostrarMaximo = () => {
        const data = [aTiempo, aTarde, sinMarca, ausencias];
        const labels = ['A Tiempo', 'Llegadas Tarde', 'Incompletas', 'Ausencias'];
        const colors = ['#2eb85c', '#e55353', '#f9b115', '#00acc9'];
        
        let maxIndex = 0;
        let maxValue = data[0];
        
        for (let i = 1; i < data.length; i++) {
            if (data[i] > maxValue) {
                maxValue = data[i];
                maxIndex = i;
            }
        }
        
        const percentage = ((maxValue / totalEmps) * 100).toFixed(2);
        centerValue.innerText = percentage + '%';
        centerValue.style.color = colors[maxIndex];
        centerLabel.innerText = labels[maxIndex];
    };
    
    // Mostrar máximo apenas carga la página (si no hay filtro activo)
    if (!catFiltro) {
        mostrarMaximo();
    }
    
    new Chart(ctxAssistance, {
        type: 'doughnut',
        data: {
            labels: ['A Tiempo', 'Llegadas Tarde', 'Incompletas', 'Ausencias'],
            datasets: [{
                data: [aTiempo, aTarde, sinMarca, ausencias],
                backgroundColor: ['#2eb85c', '#e55353', '#f9b115', '#00acc9'],
                hoverBackgroundColor: ['#1e7e34', '#b21f2d', '#d39e00', '#007b8a'],
                borderWidth: 0,
                hoverOffset: 15
            }]
        },
        options: {
            cutout: '75%',
            responsive: true,
            maintainAspectRatio: true,
            plugins: {
                legend: { display: false },
                tooltip: {
                    enabled: false // Desactivamos el tooltip flotante para usar el centro
                }
            },
            onHover: (event, elements) => {
                if (elements.length > 0) {
                    const index = elements[0].index;
                    const labels = ['A Tiempo', 'Llegadas Tarde', 'Incompletas', 'Ausencias'];
                    const data = [aTiempo, aTarde, sinMarca, ausencias];
                    const colors = ['#2eb85c', '#e55353', '#f9b115', '#00acc9'];
                    const percentage = ((data[index] / totalEmps) * 100).toFixed(2);
                    
                    centerValue.innerText = percentage + '%';
                    centerValue.style.color = colors[index];
                    centerLabel.innerText = labels[index];
                } else {
                    // Cuando sale del hover, restaurar al máximo
                    mostrarMaximo();
                }
            },
            onClick: (event, elements) => {
                if (elements.length > 0) {
                    const index = elements[0].index;
                    const cats = ['a_tiempo', 'tarde', 'incompleto', 'ausente'];
                    const cat = cats[index];
                    const fInicio = '<?php echo $fecha_inicio; ?>';
                    const fFin = '<?php echo $fecha_fin; ?>';
                    window.location.href = `index.php?fecha_inicio=${fInicio}&fecha_fin=${fFin}&cat=${cat}`;
                }
            }
        }
    });
    }

    // --- Gráfico de Tendencia (Líneas) ---
    const canvasTrend = document.getElementById('trendChart');
    if (canvasTrend) {
        const ctxTrend = canvasTrend.getContext('2d');
    const trendData = <?php echo json_encode($stats_diarias); ?>;
    
    new Chart(ctxTrend, {
        type: 'line',
        data: {
            labels: trendData.map(d => d.fecha),
            datasets: [
                {
                    label: 'Presentes',
                    data: trendData.map(d => d.presentes),
                    borderColor: '#00acc9',
                    backgroundColor: 'rgba(0, 172, 201, 0.1)',
                    fill: true,
                    tension: 0.4,
                    borderWidth: 3,
                    pointRadius: 4,
                    pointBackgroundColor: '#00acc9'
                },
                {
                    label: 'Tardes',
                    data: trendData.map(d => d.tardes),
                    borderColor: '#e55353',
                    backgroundColor: 'transparent',
                    fill: false,
                    tension: 0.4,
                    borderWidth: 2,
                    borderDash: [5, 5],
                    pointRadius: 3,
                    pointBackgroundColor: '#e55353'
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    grid: { color: 'rgba(0,0,0,0.05)' },
                    ticks: { font: { size: 11 } }
                },
                x: {
                    grid: { display: false },
                    ticks: { font: { size: 11 } }
                }
            },
            plugins: {
                legend: {
                    position: 'top',
                    align: 'end',
                    labels: { boxWidth: 10, usePointStyle: true, font: { size: 12, weight: 'bold' } }
                },
                tooltip: {
                    mode: 'index',
                    intersect: false,
                    padding: 12,
                    backgroundColor: 'rgba(19, 39, 64, 0.9)',
                    cornerRadius: 8
                }
            }
        }
    });
    }
});
</script>

<?php include 'includes/date_restriction.php'; ?>
<?php include 'includes/footer.php';
