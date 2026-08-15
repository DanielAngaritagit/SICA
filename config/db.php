<?php
/**
 * @project     SICA - Sistema Integrado de Control de Asistencia
 * @author      Keiner Daniel Bautista Angarita
 * @version     1.0.0
 * @description Módulo del sistema SICA
 * @license     UCC - Universidad Cooperativa de Colombia sede Bucaramanga
 * @year        2026
 */

// Configuración de la base de datos (PostgreSQL) — nunca hardcodeada en este archivo, que sí
// se sube al repositorio. Se lee de variables de entorno (así funciona en cualquier servidor,
// incluido un hosting remoto donde "localhost" no significa nada); en desarrollo local, si no
// hay variables de entorno configuradas, se completa con config/db.local.php (no versionado,
// ver config/db.local.php.example).
$dbPassEnv = getenv('DB_PASS');
if ($dbPassEnv === false) {
    $localConfigPath = __DIR__ . '/db.local.php';
    if (file_exists($localConfigPath)) {
        require $localConfigPath; // debe definir $dbPassLocal
    }
}

define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_PORT', getenv('DB_PORT') ?: '5432');
define('DB_USER', getenv('DB_USER') ?: 'postgres');
define('DB_PASS', $dbPassEnv !== false ? $dbPassEnv : ($dbPassLocal ?? null));
define('DB_NAME', getenv('DB_NAME') ?: 'sica_db');
// 'prefer' es el valor por defecto real de libpq (usa SSL si el servidor lo ofrece, si no sigue
// sin SSL) — se deja explícito y configurable en vez de implícito. Neon (y casi cualquier host en
// la nube) exige SSL; en local, Postgres normalmente no lo tiene configurado y sigue conectando
// igual bajo 'prefer'.
define('DB_SSLMODE', getenv('DB_SSLMODE') ?: 'prefer');

if (DB_PASS === null) {
    die("<div style='font-family:sans-serif; padding:20px; border:1px solid #cc0000; background:#fff5f5; border-radius:8px; color:#660000;'>
            <h3>Falta configurar la base de datos</h3>
            <p>No se encontró la contraseña de PostgreSQL. En desarrollo local, copia
            <code>config/db.local.php.example</code> a <code>config/db.local.php</code> y complétalo.
            En un servidor, configura la variable de entorno <code>DB_PASS</code>.</p>
        </div>");
}

// Normalización de entorno
date_default_timezone_set('America/Bogota');

try {
    // DSN para PostgreSQL
    $dsn = "pgsql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";sslmode=" . DB_SSLMODE;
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
        $dsn_no_db = "pgsql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=postgres;sslmode=" . DB_SSLMODE;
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
