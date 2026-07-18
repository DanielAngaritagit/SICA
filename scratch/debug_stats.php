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

$fecha = date('Y-m-d');
echo "Fecha actual: $fecha\n";

// Total empleados
$stmt = $pdo->query("SELECT COUNT(*) FROM empleados WHERE estado = 'activo'");
$total_emp = $stmt->fetchColumn();
echo "Total empleados activos: $total_emp\n";

// Asistencias hoy
$stmt = $pdo->prepare("SELECT COUNT(DISTINCT id_empleado) FROM asistencia WHERE fecha = ?");
$stmt->execute([$fecha]);
$presentes = $stmt->fetchColumn();
echo "Presentes hoy ($fecha): $presentes\n";

// Tardes hoy
$stmt = $pdo->prepare("SELECT COUNT(DISTINCT id_empleado) FROM asistencia WHERE fecha = ? AND (es_tarde = TRUE OR es_tarde_pm = TRUE)");
$stmt->execute([$fecha]);
$tardes = $stmt->fetchColumn();
echo "Tardes hoy ($fecha): $tardes\n";

// Ausencias calculadas como en index.php
$hay_datos = ($presentes > 0);
if ($hay_datos) {
    $ausencias = max(0, $total_emp - $presentes);
} else {
    $ausencias = 0;
}
echo "Ausencias (lógica index.php): $ausencias\n";

// Listar empleados sin asistencia hoy
if ($hay_datos) {
    echo "\nEmpleados Ausentes:\n";
    $stmt = $pdo->prepare("SELECT nombre_completo FROM empleados WHERE estado = 'activo' AND id NOT IN (SELECT id_empleado FROM asistencia WHERE fecha = ?)");
    $stmt->execute([$fecha]);
    while ($row = $stmt->fetch()) {
        echo "- " . $row['nombre_completo'] . "\n";
    }
}

?>
