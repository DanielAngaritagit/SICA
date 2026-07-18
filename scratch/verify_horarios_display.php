<?php
/**
 * @project     SICA - Sistema Integrado de Control de Asistencia
 * @author      Keiner Daniel Bautista Angarita
 * @version     1.0.0
 * @description Verificación de visualización de horarios
 * @license     UCC - Universidad Cooperativa de Colombia sede Bucaramanga
 * @year        2026
 */

require_once 'config/db.php';

try {
    $stmt = $pdo->query("SELECT COUNT(*) FROM horarios");
    $total = $stmt->fetchColumn();
    
    echo "Total de plantillas en el sistema: $total\n";
    echo "------------------------------------------\n";
    
    $stmt = $pdo->query("SELECT nombre, entrada_am, salida_am, entrada_pm, salida_pm FROM horarios ORDER BY id DESC LIMIT 5");
    echo "Últimas 5 plantillas creadas:\n";
    while ($row = $stmt->fetch()) {
        echo "- " . $row['nombre'] . ": (" . format_time_12h($row['entrada_am']) . " - " . format_time_12h($row['salida_am']) . ") (" . format_time_12h($row['entrada_pm']) . " - " . format_time_12h($row['salida_pm']) . ")\n";
    }

    echo "\n------------------------------------------\n";
    $stmt = $pdo->query("SELECT COUNT(*) FROM empleados WHERE id_horario IS NOT NULL");
    $votos = $stmt->fetchColumn();
    echo "Empleados con horario asignado actualmente: $votos\n";

} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
