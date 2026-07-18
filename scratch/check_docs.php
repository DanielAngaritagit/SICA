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
$stmt = $pdo->query("SELECT documento, nombre_completo, estado FROM empleados");
$res = $stmt->fetchAll();
if (empty($res)) {
    echo "No employees found in database.\n";
}
else {
    foreach ($res as $row) {
        echo "Doc: {$row['documento']} | Name: {$row['nombre_completo']} | Status: {$row['estado']}\n";
    }
}
