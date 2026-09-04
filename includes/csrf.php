<?php
/**
 * @project     SICA - Sistema Integrado de Control de Asistencia
 * @description Protección CSRF: un token único por sesión, verificado en cada POST que cambia estado.
 */

if (session_status() === PHP_SESSION_NONE) {
    require_once dirname(__FILE__) . '/session_config.php';
    session_start();
}

/** Devuelve el token de la sesión actual, generándolo la primera vez. */
function generarTokenCsrf(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/** Corta la ejecución si el POST no trae el token correcto de esta sesión. */
function validarTokenCsrf(): void
{
    $tokenRecibido = $_POST['csrf_token'] ?? '';
    if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $tokenRecibido)) {
        http_response_code(403);
        die('Token de seguridad inválido o expirado. Volvé atrás, recargá la página e intentá de nuevo.');
    }
}
