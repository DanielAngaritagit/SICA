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
    echo "--- Iniciando Migración de Base de Datos (SICA) ---\n";

    // 1. Tabla Asistencia: Agregar columnas de auditoría y asegurar nombres correctos
    $sql_asistencia = "
    ALTER TABLE asistencia ADD COLUMN IF NOT EXISTS hora_e1 TIME;
    ALTER TABLE asistencia ADD COLUMN IF NOT EXISTS hora_s1 TIME;
    ALTER TABLE asistencia ADD COLUMN IF NOT EXISTS hora_e2 TIME;
    ALTER TABLE asistencia ADD COLUMN IF NOT EXISTS hora_s2 TIME;
    ALTER TABLE asistencia ADD COLUMN IF NOT EXISTS es_tarde_pm BOOLEAN DEFAULT FALSE;
    ALTER TABLE asistencia ADD COLUMN IF NOT EXISTS t_hora_e1 TIME;
    ALTER TABLE asistencia ADD COLUMN IF NOT EXISTS t_hora_s1 TIME;
    ALTER TABLE asistencia ADD COLUMN IF NOT EXISTS t_hora_e2 TIME;
    ALTER TABLE asistencia ADD COLUMN IF NOT EXISTS t_hora_s2 TIME;
    ALTER TABLE asistencia ADD COLUMN IF NOT EXISTS origen_entrada VARCHAR(50) DEFAULT 'MANUAL';
    ALTER TABLE asistencia ADD COLUMN IF NOT EXISTS minutos_tarde_am INTEGER DEFAULT 0;
    ALTER TABLE asistencia ADD COLUMN IF NOT EXISTS minutos_tarde_pm INTEGER DEFAULT 0;
    ALTER TABLE asistencia ADD COLUMN IF NOT EXISTS dispositivo_entrada VARCHAR(120);
    ALTER TABLE asistencia ADD COLUMN IF NOT EXISTS dispositivo_salida VARCHAR(120);
    ";
    $pdo->exec($sql_asistencia);
    echo "✔ Tabla 'asistencia' actualizada con columnas de auditoría.\n";

    // 2. Tabla Empleados: Depurar columna id_reloj (opcionalmente dejarla pero priorizar la tabla)
    $sql_relojes = "
    CREATE TABLE IF NOT EXISTS empleado_relojes (
        id SERIAL PRIMARY KEY,
        id_empleado INTEGER NOT NULL,
        id_reloj VARCHAR(50) NOT NULL,
        created_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP,
        CONSTRAINT fk_empleado_reloj FOREIGN KEY (id_empleado) REFERENCES empleados(id) ON DELETE CASCADE,
        CONSTRAINT unique_reloj_global UNIQUE (id_reloj)
    );
    ";
    $pdo->exec($sql_relojes);
    echo "✔ Tabla 'empleado_relojes' verificada.\n";

    // Migrar datos de empleados.id_reloj a empleado_relojes si existen
    $pdo->exec("
        DO $$
        BEGIN
            IF EXISTS (
                SELECT 1
                FROM information_schema.columns
                WHERE table_name = 'empleados'
                  AND column_name = 'id_reloj'
            ) THEN
                INSERT INTO empleado_relojes (id_empleado, id_reloj)
                SELECT id, id_reloj
                FROM empleados
                WHERE id_reloj IS NOT NULL AND id_reloj != ''
                ON CONFLICT (id_reloj) DO NOTHING;
            END IF;
        END $$;
    ");
    echo "✔ Migración de IDs de reloj antiguos completada.\n";

    // 3. Tabla Horarios: Asegurar nombres de columnas
    $sql_horarios = "
    ALTER TABLE horarios ADD COLUMN IF NOT EXISTS entrada_am TIME;
    ALTER TABLE horarios ADD COLUMN IF NOT EXISTS salida_am TIME;
    ALTER TABLE horarios ADD COLUMN IF NOT EXISTS entrada_pm TIME;
    ALTER TABLE horarios ADD COLUMN IF NOT EXISTS salida_pm TIME;
    ";
    $pdo->exec($sql_horarios);
    echo "✔ Tabla 'horarios' actualizada.\n";

    // 4. Tabla Horarios Semanales: Crear si no existe
    $sql_semanales = "
    CREATE TABLE IF NOT EXISTS horarios_semanales (
        id SERIAL PRIMARY KEY,
        id_empleado INTEGER NOT NULL,
        dia_semana INTEGER NOT NULL,
        entrada_am TIME,
        salida_am TIME,
        entrada_pm TIME,
        salida_pm TIME,
        created_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP,
        CONSTRAINT fk_empleado_semanal FOREIGN KEY (id_empleado) REFERENCES empleados(id) ON DELETE CASCADE,
        CONSTRAINT unique_empleado_dia UNIQUE (id_empleado, dia_semana)
    );
    ";
    $pdo->exec($sql_semanales);
    echo "✔ Tabla 'horarios_semanales' verificada.\n";

    // 4.1 Ajustar constraint de roles para incluir usuario operativo
    $pdo->exec("
    DO $$
    BEGIN
        IF EXISTS (
            SELECT 1
            FROM information_schema.table_constraints
            WHERE table_name = 'usuarios'
              AND constraint_name = 'usuarios_rol_check'
        ) THEN
            ALTER TABLE usuarios DROP CONSTRAINT usuarios_rol_check;
        END IF;
        ALTER TABLE usuarios
        ADD CONSTRAINT usuarios_rol_check
        CHECK (rol IN ('super_admin', 'admin', 'rrhh', 'operativo'));
    END $$;
    ");
    echo "✔ Constraint de roles actualizado.\n";

    // 5. Catálogo de tipos de novedad
    $pdo->exec("
    CREATE TABLE IF NOT EXISTS tipos_novedad (
        id SERIAL PRIMARY KEY,
        codigo VARCHAR(40) UNIQUE NOT NULL,
        nombre VARCHAR(100) NOT NULL,
        afecta_tardanza BOOLEAN DEFAULT FALSE,
        categoria VARCHAR(50) DEFAULT 'General',
        created_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP
    );
    ");
    echo "✔ Tabla 'tipos_novedad' verificada.\n";

    // 6. Tabla de novedades
    $pdo->exec("
    CREATE TABLE IF NOT EXISTS novedades (
        id SERIAL PRIMARY KEY,
        id_empleado INTEGER NOT NULL,
        id_tipo_novedad INTEGER NOT NULL,
        fecha_inicio DATE NOT NULL,
        fecha_fin DATE NOT NULL,
        hora_inicio TIME,
        hora_fin TIME,
        observacion TEXT,
        estado VARCHAR(20) NOT NULL DEFAULT 'activo' CHECK (estado IN ('activo', 'anulado')),
        created_by INTEGER,
        created_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP,
        CONSTRAINT fk_novedad_empleado FOREIGN KEY (id_empleado) REFERENCES empleados(id) ON DELETE CASCADE,
        CONSTRAINT fk_novedad_tipo FOREIGN KEY (id_tipo_novedad) REFERENCES tipos_novedad(id),
        CONSTRAINT fk_novedad_usuario FOREIGN KEY (created_by) REFERENCES usuarios(id) ON DELETE SET NULL
    );
    ");
    echo "✔ Tabla 'novedades' verificada.\n";

    // 7. Semilla de tipos base
    $pdo->exec("
    INSERT INTO tipos_novedad (codigo, nombre, afecta_tardanza) VALUES
        ('permiso', 'Permiso laboral', TRUE),
        ('incapacidad', 'Incapacidad', TRUE),
        ('comision_externa', 'Comision externa', TRUE),
        ('hora_extra', 'Hora extra', FALSE),
        ('recargo_nocturno', 'Recargo nocturno', FALSE),
        ('recargo_dominical', 'Recargo dominical', FALSE)
    ON CONFLICT (codigo) DO NOTHING;
    ");
    echo "✔ Tipos de novedad base verificados.\n";

    echo "\n--- Migración Finalizada con Éxito ---\n";

} catch (Exception $e) {
    die("❌ Error catastrófico en la migración: " . $e->getMessage());
}
?>
