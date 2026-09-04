<?php
/**
 * @project     SICA - Sistema Integrado de Control de Asistencia
 * @author      Keiner Daniel Bautista Angarita
 * @version     1.1.0
 * @description Módulo del sistema SICA - Con gestión de sesiones y inactividad
 * @license     UCC - Universidad Cooperativa de Colombia sede Bucaramanga
 * @year        2026
 */

require_once dirname(__FILE__) . '/session_config.php';
session_start();

// Cargar configuración de BD y gestor de sesiones
require_once dirname(__FILE__) . '/../config/db.php';
require_once dirname(__FILE__) . '/../config/db_migrate.php';
require_once dirname(__FILE__) . '/session_manager.php';
require_once dirname(__FILE__) . '/csrf.php';

// Si no hay sesión, redirigir al login (a menos que ya estemos en login.php)
if (!isset($_SESSION['user_id']) && basename($_SERVER['PHP_SELF']) != 'login.php') {
    header('Location: login.php');
    exit;
}

// Validar sesión activa (verifica inactividad y múltiples sesiones)
if (isset($_SESSION['user_id']) && basename($_SERVER['PHP_SELF']) != 'login.php') {
    if (!validateSession($pdo)) {
        // Sesión inválida, expirada o cerrada
        session_destroy();
        header('Location: login.php?expired=1');
        exit;
    }
}

// Función para verificar roles
function hasRole($roles)
{
    if (!isset($_SESSION['user_rol']))
        return false;
    if (is_array($roles)) {
        return in_array($_SESSION['user_rol'], $roles);
    }
    return $_SESSION['user_rol'] == $roles;
}

// Función para restringir el acceso a una página
function restrictTo($roles)
{
    if (!hasRole($roles)) {
        die("Acceso denegado. No tienes permisos para ver esta página.");
    }
}
