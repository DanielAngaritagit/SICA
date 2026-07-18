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

echo "Fecha actual del sistema (PHP): " . date('Y-m-d H:i:s') . "\n";

$stmt = $pdo->query("SELECT MAX(fecha) as max_fecha, COUNT(*) as total FROM asistencia");
$res = $stmt->fetch();
echo "Total registros: " . $res['total'] . "\n";
echo "Fecha más reciente en asistencia: " . $res['max_fecha'] . "\n";

$hoy = date('Y-m-d');
$stmt = $pdo->prepare("SELECT COUNT(*) FROM asistencia WHERE fecha = ?");
$stmt->execute([$hoy]);
echo "Registros para hoy ($hoy): " . $stmt->fetchColumn() . "\n";

$stmt = $pdo->query("SELECT fecha, COUNT(*) as cant FROM asistencia GROUP BY fecha ORDER BY fecha DESC LIMIT 5");
echo "\nÚltimos 5 días con datos:\n";
while ($row = $stmt->fetch()) {
    echo "- " . $row['fecha'] . ": " . $row['cant'] . " registros\n";
}
