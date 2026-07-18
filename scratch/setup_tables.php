<?php
/**
 * @project     SICA - Sistema Integrado de Control de Asistencia
 * @author      Keiner Daniel Bautista Angarita
 * @version     1.0.0
 * @description Asegurar existencia de tablas necesarias para horarios
 * @license     UCC - Universidad Cooperativa de Colombia sede Bucaramanga
 * @year        2026
 */

require_once 'config/db.php';

try {
    // Tabla para detalle diario de horarios (PostgreSQL)
    $sql = "CREATE TABLE IF NOT EXISTS horarios_semanales (
        id SERIAL PRIMARY KEY,
        id_empleado INTEGER REFERENCES empleados(id) ON DELETE CASCADE,
        dia_semana INTEGER CHECK (dia_semana BETWEEN 1 AND 7),
        entrada_am TIME,
        salida_am TIME,
        entrada_pm TIME,
        salida_pm TIME,
        UNIQUE(id_empleado, dia_semana)
    )";
    $pdo->exec($sql);
    echo "Tabla 'horarios_semanales' verificada/creada correctamente.\n";

    // Asegurar que la tabla horarios tenga las columnas am/pm
    // (Por si acaso, aunque ya vimos que las tiene)
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
