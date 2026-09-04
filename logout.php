<?php
/**
 * @project     SICA - Sistema Integrado de Control de Asistencia
 * @author      Keiner Daniel Bautista Angarita
 * @version     1.1.0
 * @description Módulo del sistema SICA - Logout con cierre de sesión registrada
 * @license     UCC - Universidad Cooperativa de Colombia sede Bucaramanga
 * @year        2026
 */

require_once 'config/db.php';
require_once 'includes/session_manager.php';
require_once 'includes/session_config.php';

session_start();

// Determinar razón del logout
$reason = $_GET['reason'] ?? 'manual';
$razon_cierre = match($reason) {
    'inactivity' => 'Inactividad de 5 minutos',
    'multiple_session' => 'Nueva sesión abierta en otro navegador',
    'manual' => 'Cierre de sesión voluntario',
    default => 'Cierre de sesión'
};

// Cerrar sesión en base de datos
if (isset($_SESSION['user_id'])) {
    closeSession($pdo, $razon_cierre);
}

// Limpiar sesiones antiguas
cleanupOldSessions($pdo);

// Destruir sesión
session_destroy();

// Redirigir con parámetro de razón
header('Location: login.php?reason=' . urlencode($reason));
exit;

