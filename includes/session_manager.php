<?php
/**
 * @project     SICA - Sistema Integrado de Control de Asistencia
 * @author      Keiner Daniel Bautista Angarita
 * @version     1.0.0
 * @description Gestión básica de sesiones activas para SICA.
 * @license     UCC - Universidad Cooperativa de Colombia sede Bucaramanga
 * @year        2026
 */

function ensureSessionTable(PDO $pdo)
{
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS active_sessions (
            id SERIAL PRIMARY KEY,
            user_id INTEGER NOT NULL,
            session_id VARCHAR(128) NOT NULL UNIQUE,
            user_name VARCHAR(100),
            user_role VARCHAR(20),
            started_at TIMESTAMPTZ DEFAULT CURRENT_TIMESTAMP,
            last_activity TIMESTAMPTZ DEFAULT CURRENT_TIMESTAMP,
            closed_at TIMESTAMPTZ,
            close_reason TEXT,
            active BOOLEAN DEFAULT TRUE
        )"
    );
    $pdo->exec("CREATE INDEX IF NOT EXISTS idx_active_sessions_user ON active_sessions(user_id)");
    $pdo->exec("CREATE INDEX IF NOT EXISTS idx_active_sessions_active ON active_sessions(active)");
}

function registerActiveSession(PDO $pdo, $userId, $userName, $userRole)
{
    ensureSessionTable($pdo);

    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    $currentSession = session_id();
    if (empty($currentSession)) {
        session_id('sess_' . bin2hex(random_bytes(16)));
        session_start();
        $currentSession = session_id();
    }

    // Cerrar sesiones activas anteriores del mismo usuario
    $stmt = $pdo->prepare("SELECT session_id FROM active_sessions WHERE user_id = ? AND active = TRUE");
    $stmt->execute([$userId]);
    $activeSessions = $stmt->fetchAll();

    if (!empty($activeSessions)) {
        $currentSessionIsActive = false;
        foreach ($activeSessions as $session) {
            if ($session['session_id'] === $currentSession) {
                $currentSessionIsActive = true;
                continue;
            }
            $update = $pdo->prepare("UPDATE active_sessions SET active = FALSE, closed_at = NOW(), close_reason = 'Sesión reemplazada por nuevo inicio', last_activity = NOW() WHERE session_id = ?");
            $update->execute([$session['session_id']]);
        }

        if ($currentSessionIsActive) {
            $update = $pdo->prepare(
                "UPDATE active_sessions
                 SET user_name = ?, user_role = ?, last_activity = NOW()
                 WHERE session_id = ?"
            );
            $update->execute([$userName, $userRole, $currentSession]);

            $_SESSION['user_id'] = $userId;
            $_SESSION['user_nombre'] = $userName;
            $_SESSION['user_rol'] = $userRole;
            $_SESSION['session_start_time'] = time();
            return true;
        }

        return 'conflict';
    }

    $select = $pdo->prepare("SELECT * FROM active_sessions WHERE session_id = ?");
    $select->execute([$currentSession]);
    $existingSession = $select->fetch();

    if ($existingSession) {
        $update = $pdo->prepare(
            "UPDATE active_sessions
             SET user_id = ?, user_name = ?, user_role = ?, started_at = NOW(), last_activity = NOW(), closed_at = NULL, close_reason = NULL, active = TRUE
             WHERE session_id = ?"
        );
        $update->execute([$userId, $userName, $userRole, $currentSession]);
    } else {
        $insert = $pdo->prepare(
            "INSERT INTO active_sessions (user_id, session_id, user_name, user_role, started_at, last_activity, active)
             VALUES (?, ?, ?, ?, NOW(), NOW(), TRUE)"
        );

        if (!$insert->execute([$userId, $currentSession, $userName, $userRole])) {
            return false;
        }
    }

    $_SESSION['user_id'] = $userId;
    $_SESSION['user_nombre'] = $userName;
    $_SESSION['user_rol'] = $userRole;
    $_SESSION['session_start_time'] = time();
    return true;
}

function validateSession(PDO $pdo)
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    if (empty($_SESSION['user_id'])) {
        return false;
    }

    ensureSessionTable($pdo);

    $currentSession = session_id();
    $stmt = $pdo->prepare("SELECT * FROM active_sessions WHERE user_id = ? AND session_id = ? AND active = TRUE");
    $stmt->execute([$_SESSION['user_id'], $currentSession]);
    $sessionRow = $stmt->fetch();

    if (!$sessionRow) {
        return false;
    }

    $lastActivity = strtotime($sessionRow['last_activity']);
    $timeout = 300; // 5 minutos
    if ($lastActivity !== false && (time() - $lastActivity) > $timeout) {
        $update = $pdo->prepare("UPDATE active_sessions SET active = FALSE, closed_at = NOW(), close_reason = 'Inactividad', last_activity = NOW() WHERE id = ?");
        $update->execute([$sessionRow['id']]);
        return false;
    }

    // Evitar múltiples sesiones activas para mismo usuario
    $stmt = $pdo->prepare("SELECT COUNT(*) AS count FROM active_sessions WHERE user_id = ? AND active = TRUE");
    $stmt->execute([$_SESSION['user_id']]);
    $count = $stmt->fetchColumn();
    if ($count > 1) {
        return false;
    }

    $update = $pdo->prepare("UPDATE active_sessions SET last_activity = NOW() WHERE id = ?");
    $update->execute([$sessionRow['id']]);

    return true;
}

function closeSession(PDO $pdo, $reason = 'Cierre de sesión')
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    if (empty($_SESSION['user_id'])) {
        return;
    }

    ensureSessionTable($pdo);

    $currentSession = session_id();
    $update = $pdo->prepare(
        "UPDATE active_sessions
         SET active = FALSE,
             closed_at = NOW(),
             close_reason = ?,
             last_activity = NOW()
         WHERE user_id = ? AND session_id = ? AND active = TRUE"
    );
    $update->execute([$reason, $_SESSION['user_id'], $currentSession]);
}

function cleanupOldSessions(PDO $pdo)
{
    ensureSessionTable($pdo);

    $stmt = $pdo->prepare(
        "UPDATE active_sessions
         SET active = FALSE,
             closed_at = NOW(),
             close_reason = 'Inactividad automática',
             last_activity = NOW()
         WHERE active = TRUE AND last_activity < NOW() - INTERVAL '5 minutes'"
    );
    $stmt->execute();

    $stmt = $pdo->prepare(
        "DELETE FROM active_sessions
         WHERE closed_at IS NOT NULL AND closed_at < NOW() - INTERVAL '30 days'"
    );
    $stmt->execute();
}
?>