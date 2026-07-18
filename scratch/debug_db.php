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
$stmt = $pdo->query("SELECT documento, nombre_completo FROM empleados LIMIT 10");
$res = $stmt->fetchAll();
header('Content-Type: text/plain');
print_r($res);
?>
