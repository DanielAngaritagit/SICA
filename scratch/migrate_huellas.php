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

echo "Iniciando migración a estructura multi-huella...\n";

try {
    // 1. Crear la nueva tabla
    $pdo->exec("CREATE TABLE IF NOT EXISTS empleado_relojes (
        id SERIAL PRIMARY KEY,
        id_empleado INTEGER NOT NULL,
        id_reloj VARCHAR(50) NOT NULL,
        created_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP,
        CONSTRAINT fk_empleado_reloj FOREIGN KEY (id_empleado) REFERENCES empleados(id) ON DELETE CASCADE,
        CONSTRAINT unique_reloj_global UNIQUE (id_reloj)
    )");
    echo "✅ Tabla 'empleado_relojes' lista.\n";

    // 2. Migrar datos existentes
    $stmt = $pdo->query("SELECT id, id_reloj FROM empleados WHERE id_reloj IS NOT NULL AND id_reloj != ''");
    $empleados = $stmt->fetchAll();

    $migrados = 0;
    $stmtIns = $pdo->prepare("INSERT INTO empleado_relojes (id_empleado, id_reloj) VALUES (?, ?) ON CONFLICT (id_reloj) DO NOTHING");

    foreach ($empleados as $emp) {
        $stmtIns->execute([$emp['id'], $emp['id_reloj']]);
        if ($stmtIns->rowCount() > 0) {
            $migrados++;
        }
    }

    echo "✅ Migración completada. $migrados relojes asociados.\n";

}
catch (PDOException $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}
