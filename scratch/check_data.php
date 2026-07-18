<?php
/**
 * @project     SICA - Sistema Integrado de Control de Asistencia
 * @author      Keiner Daniel Bautista Angarita
 * @version     1.0.0
 * @description Script de diagnóstico para verificar precisión de reportes
 * @license     UCC - Universidad Cooperativa de Colombia sede Bucaramanga
 * @year        2026
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers.php';

$sql = "SELECT e.nombre_completo, a.fecha, a.hora_e1, a.hora_s1, a.hora_e2, a.hora_s2,
               h.nombre as horario_nom, h.entrada_am, h.salida_am, h.entrada_pm, h.salida_pm
        FROM asistencia a
        JOIN empleados e ON a.id_empleado = e.id
        LEFT JOIN horarios h ON e.id_horario = h.id
        WHERE a.fecha = '2026-04-28'
        LIMIT 10";

$stmt = $pdo->query($sql);
$data = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "DIAGNOSTICO DE ASISTENCIA 2026-04-28\n";
echo str_repeat("=", 80) . "\n";

foreach ($data as $row) {
    $horario_ref = [
        'entrada_am' => $row['entrada_am'],
        'salida_am' => $row['salida_am'],
        'entrada_pm' => $row['entrada_pm'],
        'salida_pm' => $row['salida_pm'],
    ];
    $info = calcular_estado_asistencia($row, $horario_ref);
    
    echo "Empleado: " . $row['nombre_completo'] . "\n";
    echo "Horario: " . $row['horario_nom'] . " (" . $row['entrada_am'] . " - " . $row['salida_pm'] . ")\n";
    echo "Marcas:  E1: " . $row['hora_e1'] . " | S1: " . $row['hora_s1'] . " | E2: " . $row['hora_e2'] . " | S2: " . $row['hora_s2'] . "\n";
    echo "Calculo: Retraso: " . ($info['es_retraso'] ? 'SI' : 'NO') . " (" . $info['minutos_am'] . "m AM, " . $info['minutos_pm'] . "m PM)\n";
    echo "Estados: " . implode(", ", $info['estados']) . "\n";
    echo str_repeat("-", 80) . "\n";
}
