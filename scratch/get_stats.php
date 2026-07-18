<?php
/**
 * @project     SICA - Sistema Integrado de Control de Asistencia
 * @author      Keiner Daniel Bautista Angarita
 * @version     1.0.0
 * @description Script para calcular estadísticas rápidas de asistencia
 * @license     UCC - Universidad Cooperativa de Colombia sede Bucaramanga
 * @year        2026
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers.php';

// Rango de fechas: Todo o últimos 30 días
$stmtRange = $pdo->query("SELECT MIN(fecha) as min_f, MAX(fecha) as max_f FROM asistencia");
$range = $stmtRange->fetch();

$fecha_inicio = $range['min_f'] ?? date('Y-m-01');
$fecha_fin = $range['max_f'] ?? date('Y-m-d');

echo "Periodo: $fecha_inicio al $fecha_fin\n";

$sql = "SELECT a.*, 
               h.entrada_am as b_e_am, h.salida_am as b_s_am, h.entrada_pm as b_e_pm, h.salida_pm as b_s_pm,
               hs.entrada_am as s_e_am, hs.salida_am as s_s_am, hs.entrada_pm as s_e_pm, hs.salida_pm as s_s_pm
        FROM asistencia a 
        JOIN empleados e ON a.id_empleado = e.id 
        LEFT JOIN horarios h ON e.id_horario = h.id
        LEFT JOIN horarios_semanales hs ON (e.id = hs.id_empleado AND hs.dia_semana = EXTRACT(ISODOW FROM a.fecha))
        WHERE a.fecha BETWEEN ? AND ?
        ORDER BY a.fecha DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute([$fecha_inicio, $fecha_fin]);
$asistencias = $stmt->fetchAll();

$stats = [
    'total' => count($asistencias),
    'a_tiempo' => 0,
    'retrasos' => 0,
    'incompletas' => 0,
    'ausencias' => 0
];

foreach ($asistencias as $asist) {
    $h_ref = [
        'entrada_am' => $asist['s_e_am'] ?? $asist['b_e_am'],
        'salida_am' => $asist['s_s_am'] ?? $asist['b_s_am'],
        'entrada_pm' => $asist['s_e_pm'] ?? $asist['b_e_pm'],
        'salida_pm' => $asist['s_s_pm'] ?? $asist['b_s_pm'],
    ];
    $check = calcular_estado_asistencia($asist, $h_ref);
    
    if (in_array('AUSENCIA', $check['estados'])) {
        $stats['ausencias']++;
    } else {
        if (in_array('RETRASO', $check['estados'])) $stats['retrasos']++;
        if (in_array('INCOMPLETA', $check['estados'])) $stats['incompletas']++;
        if (in_array('A TIEMPO', $check['estados'])) $stats['a_tiempo']++;
    }
}

echo "Total registros: " . $stats['total'] . "\n";
echo "Puntuales: " . $stats['a_tiempo'] . "\n";
echo "Retrasos: " . $stats['retrasos'] . "\n";
echo "Incompletos: " . $stats['incompletas'] . "\n";
echo "Ausencias: " . $stats['ausencias'] . "\n";
