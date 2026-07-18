<?php
/**
 * @project     SICA - Sistema Integrado de Control de Asistencia
 * @author      Keiner Daniel Bautista Angarita
 * @version     1.0.0
 * @description Script de inspección y reparación de tablas
 * @license     UCC - Universidad Cooperativa de Colombia sede Bucaramanga
 * @year        2026
 */

require_once __DIR__ . '/../config/db.php';

echo "Listando tablas existentes:\n";
try {
    $stmt = $pdo->query("SELECT table_name FROM information_schema.tables WHERE table_schema='public'");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    print_r($tables);

    // Si faltan tablas críticas como novedades o usuarios, podemos re-ejecutar el esquema.
    $schemaPath = __DIR__ . '/../database/schema.sql';
    if (file_exists($schemaPath)) {
        echo "Cargando esquema desde $schemaPath...\n";
        $sql = file_get_contents($schemaPath);
        $pdo->exec($sql);
        echo "Esquema ejecutado correctamente.\n";
        
        // Ejecutar también db_migrate.php si existe
        $migratePath = __DIR__ . '/../config/db_migrate.php';
        if (file_exists($migratePath)) {
            echo "Ejecutando db_migrate.php...\n";
            require_once $migratePath;
            echo "Migración completada.\n";
        }
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
