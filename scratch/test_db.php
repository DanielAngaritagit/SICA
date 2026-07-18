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
$stmt = $pdo->query("SELECT id, documento, nombre_completo, (SELECT id_reloj FROM empleado_relojes WHERE id_empleado = empleados.id LIMIT 1) as id_reloj FROM empleados WHERE nombre_completo ILIKE '%Edinson %' LIMIT 5");
print_r($stmt->fetchAll());
$stmt = $pdo->query("SELECT count(*) FROM empleados");
echo "Total empleados: " . $stmt->fetchColumn() . "\n";
