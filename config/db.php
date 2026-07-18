<?php
/**
 * @project     SICA - Sistema Integrado de Control de Asistencia
 * @author      Keiner Daniel Bautista Angarita
 * @version     1.0.0
 * @description Módulo del sistema SICA
 * @license     UCC - Universidad Cooperativa de Colombia sede Bucaramanga
 * @year        2026
 */

// Configuración de la base de datos (PostgreSQL)
define('DB_HOST', 'localhost');
define('DB_PORT', '5432');
define('DB_USER', 'postgres');
define('DB_PASS', 'Msi06022006'); // El usuario debe ajustar su contraseña
define('DB_NAME', 'sica_db');

// Normalización de entorno
date_default_timezone_set('America/Bogota');

try {
    // DSN para PostgreSQL
    $dsn = "pgsql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME;
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    
    // Forzar codificación UTF-8
    $pdo->exec("SET NAMES 'UTF8'");
}
catch (PDOException $e) {
    try {
        $dsn_no_db = "pgsql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=postgres";
        $pdo_init = new PDO($dsn_no_db, DB_USER, DB_PASS);
        $pdo_init->exec("CREATE DATABASE " . DB_NAME);

        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        $pdo->exec("SET NAMES 'UTF8'");
        
        // Importar esquema base si se acaba de crear la base de datos
        $schemaPath = __DIR__ . '/../database/schema.sql';
        if (file_exists($schemaPath)) {
            $sql = file_get_contents($schemaPath);
            if (!empty($sql)) {
                $pdo->exec($sql);
            }
        }
    }
    catch (PDOException $ex) {
        error_log("Error SICA: " . $ex->getMessage());
        die("<div style='font-family:sans-serif; padding:20px; border:1px solid #cc0000; background:#fff5f5; border-radius:8px; color:#660000;'>
                <h3>Error de Conexión al Sistema</h3>
                <p>No se pudo establecer conexión con la base de datos. Por favor, verifique que PostgreSQL esté corriendo.</p>
                <small>Ref: " . date('Y-m-d H:i:s') . "</small>
            </div>");
    }
}
?>
