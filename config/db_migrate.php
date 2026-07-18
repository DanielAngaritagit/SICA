<?php
/**
 * @project     SICA - Sistema Integrado de Control de Asistencia
 * @author      Keiner Daniel Bautista Angarita
 * @version     1.0.0
 * @description Módulo de migración automática de base de datos
 * @license     UCC - Universidad Cooperativa de Colombia sede Bucaramanga
 * @year        2026
 */

require_once __DIR__ . '/db.php';

try {
    // --- AUTO-MIGRACIÓN DE ESQUEMA ---
    // Verifica si la tabla horarios_semanales existe y crea las dependencias faltantes
    $checkMigrate = $pdo->query("SELECT 1 FROM information_schema.tables WHERE table_schema='public' AND table_name='horarios_semanales'")->fetch();
    if (!$checkMigrate) {
        $pdo->exec("CREATE TABLE IF NOT EXISTS empleado_relojes (
            id SERIAL PRIMARY KEY,
            id_empleado INTEGER NOT NULL REFERENCES empleados(id) ON DELETE CASCADE,
            id_reloj VARCHAR(50) UNIQUE NOT NULL,
            created_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP
        )");
        
        $checkIdReloj = $pdo->query("SELECT 1 FROM information_schema.columns WHERE table_name='empleados' AND column_name='id_reloj'")->fetch();
        if (!$checkIdReloj) {
            $pdo->exec("ALTER TABLE empleados ADD COLUMN id_reloj VARCHAR(50)");
            $pdo->exec("CREATE UNIQUE INDEX IF NOT EXISTS idx_empleados_id_reloj ON empleados (id_reloj)");
        }
        
        $pdo->exec("CREATE TABLE IF NOT EXISTS horarios_semanales (
            id SERIAL PRIMARY KEY,
            id_empleado INTEGER NOT NULL REFERENCES empleados(id) ON DELETE CASCADE,
            dia_semana INTEGER NOT NULL CHECK (dia_semana BETWEEN 1 AND 6),
            entrada_am TIME,
            salida_am TIME,
            entrada_pm TIME,
            salida_pm TIME,
            created_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP,
            CONSTRAINT unique_horario_dia UNIQUE (id_empleado, dia_semana)
        )");
        
        $pdo->exec("CREATE TABLE IF NOT EXISTS empleado_horarios (
            id SERIAL PRIMARY KEY,
            id_empleado INTEGER NOT NULL REFERENCES empleados(id) ON DELETE CASCADE,
            id_horario INTEGER REFERENCES horarios(id) ON DELETE SET NULL,
            fecha_inicio DATE NOT NULL,
            fecha_fin DATE NOT NULL,
            created_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP
        )");
        
        // Agregar columnas en tabla asistencia
        $pdo->exec("ALTER TABLE asistencia ADD COLUMN IF NOT EXISTS dispositivo_entrada VARCHAR(100)");
        $pdo->exec("ALTER TABLE asistencia ADD COLUMN IF NOT EXISTS dispositivo_salida VARCHAR(100)");
        $pdo->exec("ALTER TABLE asistencia ADD COLUMN IF NOT EXISTS origen_entrada VARCHAR(50) DEFAULT 'IMPORT_FILE'");
        $pdo->exec("ALTER TABLE asistencia ADD COLUMN IF NOT EXISTS t_hora_e1 TIME");
        $pdo->exec("ALTER TABLE asistencia ADD COLUMN IF NOT EXISTS t_hora_s1 TIME");
        $pdo->exec("ALTER TABLE asistencia ADD COLUMN IF NOT EXISTS t_hora_e2 TIME");
        $pdo->exec("ALTER TABLE asistencia ADD COLUMN IF NOT EXISTS t_hora_s2 TIME");
    }
    
    // Validar columnas faltantes en tablas de novedades
    $pdo->exec("ALTER TABLE tipos_novedad ADD COLUMN IF NOT EXISTS categoria VARCHAR(50) DEFAULT 'General'");
    $pdo->exec("ALTER TABLE novedades ADD COLUMN IF NOT EXISTS created_by INTEGER REFERENCES usuarios(id) ON DELETE SET NULL");
    
    // Actualizar restricción check de estado en novedades
    try {
        $pdo->exec("ALTER TABLE novedades DROP CONSTRAINT IF EXISTS novedades_estado_check");
        $pdo->exec("ALTER TABLE novedades ADD CONSTRAINT novedades_estado_check CHECK (estado IN ('activo', 'anulado', 'pendiente'))");
    } catch (PDOException $ex) {
        // Ignorar si hay algún problema al modificar la restricción
    }
} catch (PDOException $e) {
    error_log("Error de migración SICA: " . $e->getMessage());
}
?>
