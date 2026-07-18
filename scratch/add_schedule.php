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

try {
    // Check if it already exists to avoid duplicates
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM horarios WHERE nombre = ?");
    $stmt->execute(['Horario Profesor (Mañana)']);
    if ($stmt->fetchColumn() > 0) {
        echo "El horario 'Horario Profesor (Mañana)' ya existe.\n";
        exit;
    }

    $sql = "INSERT INTO horarios (nombre, entrada_teorica, salida_teorica, margen_tolerancia) VALUES (?, ?, ?, ?)";
    $stmt = $pdo->prepare($sql);
    // 06:00 AM to 12:00 PM, 15 min tolerance
    $stmt->execute(['Horario Profesor (Mañana)', '06:00:00', '12:00:00', 15]);

    echo "Éxito: Horario Profesor (06:00 - 12:00) agregado correctamente.\n";
}
catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
