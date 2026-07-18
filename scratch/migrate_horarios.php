<?php
/**
 * @project     SICA - Sistema Integrado de Control de Asistencia
 * @author      Keiner Daniel Bautista Angarita
 * @version     1.0.0
 * @description Migración para añadir margen de gracia a horarios
 * @license     UCC - Universidad Cooperativa de Colombia sede Bucaramanga
 * @year        2026
 */

require_once __DIR__ . '/../config/db.php';

try {
    // Verificar si la columna existe (PostgreSQL)
    $stmt = $pdo->query("SELECT column_name FROM information_schema.columns WHERE table_name='horarios' AND column_name='margen_gracia'");
    if (!$stmt->fetch()) {
        $pdo->exec("ALTER TABLE horarios ADD COLUMN margen_gracia INTEGER DEFAULT 15");
        echo "Columna margen_gracia añadida exitosamente.\n";
    } else {
        echo "La columna margen_gracia ya existe.\n";
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
