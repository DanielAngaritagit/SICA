<?php
/**
 * @project     SICA - Sistema Integrado de Control de Asistencia
 * @description Límite de intentos de inicio de sesión: bloquea temporalmente
 *              un usuario tras varios intentos fallidos consecutivos, para
 *              dificultar ataques de fuerza bruta contra login.php.
 */

const LOGIN_MAX_INTENTOS = 5;
const LOGIN_BLOQUEO_MINUTOS = 5;

function ensureLoginAttemptsTable(PDO $pdo): void
{
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS login_attempts (
            id SERIAL PRIMARY KEY,
            usuario VARCHAR(100) NOT NULL UNIQUE,
            intentos_fallidos INTEGER NOT NULL DEFAULT 0,
            ultimo_intento TIMESTAMPTZ DEFAULT CURRENT_TIMESTAMP,
            bloqueado_hasta TIMESTAMPTZ
        )"
    );
}

/** Segundos restantes de bloqueo para este usuario, o 0 si puede intentar. */
function segundosBloqueoLogin(PDO $pdo, string $usuario): int
{
    ensureLoginAttemptsTable($pdo);

    $stmt = $pdo->prepare("SELECT bloqueado_hasta FROM login_attempts WHERE usuario = ?");
    $stmt->execute([$usuario]);
    $row = $stmt->fetch();

    if (!$row || !$row['bloqueado_hasta']) {
        return 0;
    }

    $restante = strtotime($row['bloqueado_hasta']) - time();
    return $restante > 0 ? $restante : 0;
}

function registrarIntentoFallidoLogin(PDO $pdo, string $usuario): void
{
    ensureLoginAttemptsTable($pdo);

    $stmt = $pdo->prepare("SELECT intentos_fallidos FROM login_attempts WHERE usuario = ?");
    $stmt->execute([$usuario]);
    $row = $stmt->fetch();

    $intentos = ($row['intentos_fallidos'] ?? 0) + 1;
    $bloqueadoHasta = $intentos >= LOGIN_MAX_INTENTOS
        ? date('Y-m-d H:i:s', time() + LOGIN_BLOQUEO_MINUTOS * 60)
        : null;

    $stmt = $pdo->prepare(
        "INSERT INTO login_attempts (usuario, intentos_fallidos, ultimo_intento, bloqueado_hasta)
         VALUES (?, ?, CURRENT_TIMESTAMP, ?)
         ON CONFLICT (usuario) DO UPDATE SET
            intentos_fallidos = EXCLUDED.intentos_fallidos,
            ultimo_intento = CURRENT_TIMESTAMP,
            bloqueado_hasta = EXCLUDED.bloqueado_hasta"
    );
    $stmt->execute([$usuario, $intentos, $bloqueadoHasta]);
}

function limpiarIntentosLogin(PDO $pdo, string $usuario): void
{
    ensureLoginAttemptsTable($pdo);

    $stmt = $pdo->prepare("DELETE FROM login_attempts WHERE usuario = ?");
    $stmt->execute([$usuario]);
}
