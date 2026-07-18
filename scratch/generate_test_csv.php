<?php
/**
 * @project     SICA - Sistema Integrado de Control de Asistencia
 * @author      Keiner Daniel Bautista Angarita
 * @version     1.0.0
 * @description Módulo del sistema SICA
 * @license     UCC - Universidad Cooperativa de Colombia sede Bucaramanga
 * @year        2026
 */

require_once 'config/db.php';

$stmt = $pdo->query("SELECT e.id, e.documento, e.nombre_completo, c.nombre as cargo FROM empleados e LEFT JOIN cargos c ON e.id_cargo = c.id WHERE e.estado = 'activo' LIMIT 5");
$empleados = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (count($empleados) === 0) {
    echo "No hay empleados registrados. Inserte empleados primero.";
    exit;
}

$fecha = date('Y-m-d');
$csv_content = ""; // Sin cabecera para pasar is_numeric

foreach ($empleados as $e) {
    // Simularemos datos de asistencia
    // Formato Estándar esperado: [0]=Documento, [1]=Nombre, [2]=Fecha, [3]=Entradas, [4]=Salidas
    // (Omitimos el horario en la col 2 para que coincida exacto con la heurística)

    // Empleado 1: A tiempo (07:55 - 18:05)
    if ($e == $empleados[0]) {
        $csv_content .= "{$e['documento']},{$e['nombre_completo']},$fecha,07:55:00,18:05:00\n";
    }
    // Empleado 2: Tarde (08:15 - 18:00)
    elseif ($e == $empleados[1]) {
        $csv_content .= "{$e['documento']},{$e['nombre_completo']},$fecha,08:15:00,18:00:00\n";
    }
    // Empleado 3: Incompleto (solo marca entrada 08:00)
    elseif ($e == $empleados[2]) {
        $csv_content .= "{$e['documento']},{$e['nombre_completo']},$fecha,08:00:00,\n";
    }
}

file_put_contents('prueba_asistencia.csv', $csv_content);
echo "Archivo prueba_asistencia.csv generado exitosamente.\n";
?>
