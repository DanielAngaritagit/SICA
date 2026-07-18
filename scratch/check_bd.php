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

$stmt = $pdo->query("SELECT id, nombre, entrada_am, salida_am, entrada_pm, salida_pm FROM horarios;");
$horarios = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "<h2>Horarios en BD:</h2>";
echo "<pre>";
print_r($horarios);
echo "</pre>";

$stmt2 = $pdo->query("SELECT a.id, e.nombre_completo, a.fecha, a.hora_e1, a.hora_s1, a.hora_e2, a.hora_s2, h.entrada_am, h.entrada_pm FROM asistencia a JOIN empleados e ON a.id_empleado = e.id LEFT JOIN horarios h ON e.id_horario = h.id ORDER BY a.fecha DESC LIMIT 5;");
$asistencias = $stmt2->fetchAll(PDO::FETCH_ASSOC);

echo "<h2>Asistencias Recientes (Join con Horario):</h2>";
echo "<pre>";
print_r($asistencias);
echo "</pre>";
?>
