<?php
/**
 * @project     SICA - Sistema Integrado de Control de Asistencia
 * @description Configuración segura de la cookie de sesión (HttpOnly, SameSite
 *              y Secure cuando aplica). Debe cargarse ANTES de cualquier
 *              session_start() en la aplicación.
 */

if (session_status() === PHP_SESSION_NONE) {
    $esHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['SERVER_PORT'] ?? null) == 443)
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        // Solo exige HTTPS cuando la petición ya llegó por HTTPS: en desarrollo
        // local (sin TLS) la cookie debe seguir funcionando igual.
        'secure'   => $esHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}
