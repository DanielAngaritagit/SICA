<?php
/**
 * @project     SICA - Sistema Integrado de Control de Asistencia
 * @author      Keiner Daniel Bautista Angarita
 * @version     1.0.0
 * @description Limpieza total de la tabla de novedades
 * @license     UCC - Universidad Cooperativa de Colombia sede Bucaramanga
 * @year        2026
 */

require_once __DIR__ . '/../config/db.php';

try {
    echo "--- Iniciando Limpieza Total de Novedades ---\n";
    
    // Usamos TRUNCATE para mayor eficiencia y reinicio de secuencia
    $pdo->exec("TRUNCATE TABLE novedades RESTART IDENTITY CASCADE");
    
    echo "✔ Se han eliminado todos los registros de la tabla 'novedades'.\n";
    echo "✔ El contador de IDs ha sido reiniciado.\n";
    echo "--- Proceso Finalizado ---\n";
} catch (Exception $e) {
    echo "❌ Error al limpiar la tabla: " . $e->getMessage() . "\n";
}
