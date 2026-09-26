<?php
/**
 *  ____              _      _ 
 * |  _ \  __ _ _ __ (_) ___| |
 * | | | |/ _` | '_ \| |/ _ \ |
 * | |_| | (_| | | | | |  __/ |
 * |____/ \__,_|_| |_|_|\___|_|
 * 
 * @project     SICA - Sistema Integrado de Control de Asistencia
 * @author      Keiner Daniel Bautista Angarita
 * @version     1.1.0
 * @description Módulo de autenticación con interfaz Premium Glassmorphism.
 * @license     UCC - Universidad Cooperativa de Colombia sede Bucaramanga
 * @year        2026
 */

require_once 'config/db.php';
require_once 'config/db_migrate.php';
require_once 'includes/session_manager.php';
require_once 'includes/csrf.php'; // ya deja la sesión iniciada
require_once 'includes/login_throttle.php';

$error = '';
$message = '';

// Manejar razón del logout anterior
$reason = $_GET['reason'] ?? '';
if ($reason === 'inactivity') {
    $message = '⏱️ Tu sesión fue cerrada por inactividad. Por favor, inicia sesión de nuevo.';
} elseif ($reason === 'multiple_session') {
    $message = '🔐 Se abrió una nueva sesión en otro navegador, cerrando la anterior.';
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    validarTokenCsrf();

    $usuario = trim($_POST['usuario']);
    $password = $_POST['password'];

    // Si se ingresa un correo, tomamos solo la parte del usuario (antes del @)
    if (strpos($usuario, '@') !== false) {
        $usuario = explode('@', $usuario)[0];
    }

    $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE usuario = ?");
    $stmt->execute([$usuario]);
    $user = $stmt->fetch();

    $segundosBloqueo = segundosBloqueoLogin($pdo, $usuario);

    if ($segundosBloqueo > 0) {
        $minutos = (int) ceil($segundosBloqueo / 60);
        $error = "Demasiados intentos fallidos. Por seguridad, intenta de nuevo en $minutos minuto(s).";
    } elseif ($user && password_verify($password, $user['password'])) {
        limpiarIntentosLogin($pdo, $usuario);
        // Registrar la nueva sesión (cierra las anteriores automáticamente)
        $reg = registerActiveSession($pdo, $user['id'], $user['nombre'], $user['rol']);
        if ($reg === true) {
            header('Location: index.php');
            exit;
        } elseif ($reg === 'conflict') {
            // Borrar cualquier dato de sesión de este intento: no debe quedar abierta ninguna sesión
            if (session_status() === PHP_SESSION_ACTIVE) {
                $_SESSION = [];
                session_destroy();
            }
            $error = '';
            $message = '🔐 Se detectó otra sesión abierta para esta cuenta. Por seguridad, ambas sesiones fueron cerradas.';
        } else {
            $error = "Error al iniciar sesión. Por favor, intente de nuevo.";
        }
    } else {
        registrarIntentoFallidoLogin($pdo, $usuario);
        $error = "Usuario o contraseña incorrectos.";
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SICA | Acceso al Sistema</title>
    <link rel="icon" type="image/x-icon" href="img/favicon.ico">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;800&display=swap" rel="stylesheet">
    <!-- FontAwesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        :root {
            --glass-bg: rgba(255, 255, 255, 0.85);
            --glass-border: rgba(255, 255, 255, 0.4);
            --primary-gradient: linear-gradient(135deg, #00acc9 0%, #132740 100%);
        }

        html, body {
            width: 100%;
            margin: 0;
            padding: 0;
            overflow-x: hidden;
        }

        body {
            font-family: 'Outfit', sans-serif;
            background: var(--primary-gradient);
            background-attachment: fixed;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
        }

        /* Elementos decorativos animados */
        .bg-blob {
            position: absolute;
            width: 500px;
            height: 500px;
            background: rgba(0, 172, 201, 0.3);
            filter: blur(80px);
            border-radius: 50%;
            z-index: 0;
            animation: float 20s infinite alternate;
        }
        .blob-1 { top: -10%; left: -10%; background: rgba(128, 186, 39, 0.2); }
        .blob-2 { bottom: -10%; right: -10%; }

        @keyframes float {
            0% { transform: translate(0, 0) scale(1); }
            100% { transform: translate(50px, 50px) scale(1.1); }
        }

        .login-container {
            width: 100%;
            max-width: 420px;
            padding: 15px; /* Reducido para móviles */
            z-index: 10;
            display: flex;
            justify-content: center;
        }

        .glass-card {
            width: 100%; /* Asegurar que use el ancho disponible */
            background: var(--glass-bg);
            backdrop-filter: blur(15px);
            -webkit-backdrop-filter: blur(15px);
            border: 1px solid var(--glass-border);
            border-radius: 28px;
            padding: 40px;
            box-shadow: 0 25px 50px rgba(0,0,0,0.15);
            text-align: center;
            transform: translateY(0);
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            box-sizing: border-box; /* Fundamental */
        }
        .glass-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 30px 60px rgba(0,0,0,0.2);
        }

        .logo-ucc {
            height: 70px;
            margin-bottom: 25px;
            filter: drop-shadow(0 5px 15px rgba(0,0,0,0.05));
        }

        .login-title {
            font-size: 1.8rem;
            font-weight: 800;
            color: #132740;
            margin-bottom: 8px;
        }
        .login-subtitle {
            font-size: 0.9rem;
            color: #666;
            margin-bottom: 35px;
            font-weight: 400;
        }

        /* Estilos de Formulario Premium */
        .input-group {
            position: relative;
            margin-bottom: 25px;
            text-align: left;
        }
        .input-group label {
            display: block;
            font-size: 0.85rem;
            font-weight: 600;
            color: #444;
            margin-bottom: 8px;
            margin-left: 5px;
        }
        .input-wrapper {
            position: relative;
            display: flex;
            align-items: center;
        }
        .input-wrapper i.fa-user, .input-wrapper i.fa-lock {
            position: absolute;
            left: 18px;
            color: #888;
            transition: color 0.3s;
            z-index: 5;
        }
        .input-control {
            width: 100%;
            background: white;
            border: 2px solid transparent;
            border-radius: 16px;
            padding: 14px 18px 14px 48px;
            font-size: 1rem;
            font-weight: 500;
            color: #132740;
            transition: all 0.3s ease;
            box-shadow: 0 4px 10px rgba(0,0,0,0.03);
            font-family: 'Outfit', sans-serif;
        }
        .input-control:focus {
            outline: none;
            border-color: #00acc9;
            box-shadow: 0 0 0 4px rgba(0, 172, 201, 0.1);
        }
        .input-control:focus + i {
            color: #00acc9;
        }

        .toggle-password {
            position: absolute;
            right: 18px;
            cursor: pointer;
            color: #888;
            transition: color 0.3s;
            z-index: 5;
        }
        .toggle-password:hover { color: #132740; }

        .btn-login {
            width: 100%;
            background: linear-gradient(135deg, #00acc9 0%, #132740 100%);
            color: white;
            border: none;
            padding: 16px;
            border-radius: 16px;
            font-size: 1.1rem;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 10px;
            box-shadow: 0 10px 20px rgba(0, 172, 201, 0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        .btn-login:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 30px rgba(0, 172, 201, 0.3);
        }
        .btn-login:active { transform: translateY(-1px); }

        .error-alert {
            background: rgba(229, 83, 83, 0.1);
            color: #e55353;
            padding: 12px;
            border-radius: 12px;
            margin-bottom: 25px;
            font-size: 0.9rem;
            font-weight: 600;
            border-left: 4px solid #e55353;
            display: flex;
            align-items: center;
            gap: 10px;
            justify-content: center;
        }

        .footer-info {
            margin-top: 30px;
            font-size: 0.75rem;
            color: #888;
            line-height: 1.5;
        }

        @media (max-width: 480px) {
            .glass-card {
                padding: 30px 15px; /* Reducido lateralmente */
                border-radius: 20px;
            }
            .login-title { font-size: 1.4rem; }
            .logo-ucc { height: 55px; margin-bottom: 20px; }
            .input-control { padding: 12px 12px 12px 42px; font-size: 0.95rem; }
            .input-wrapper i.fa-user, .input-wrapper i.fa-lock { left: 15px; }
            .btn-login { padding: 14px; font-size: 1rem; }
        }

        /* Soporte para pantallas muy cortas (Landscape) */
        @media (max-height: 600px) {
            body {
                align-items: flex-start;
                padding: 40px 0;
            }
        }
    </style>
</head>
<body>
    <div class="bg-blob blob-1"></div>
    <div class="bg-blob blob-2"></div>

    <div class="login-container">
        <div class="glass-card">
            <img src="img/logo_ucc_vertical_vigilada_2.png" alt="Logo UCC" class="logo-ucc">
            
            <h1 class="login-title">SICA</h1>
            <p class="login-subtitle">Gestión de Asistencia - Sede Bucaramanga</p>

            <?php if ($message): ?>
                <div class="error-alert" style="background: rgba(76, 175, 80, 0.1); color: #4caf50; border-left-color: #4caf50;">
                    <i class="fas fa-info-circle"></i>
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="error-alert">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(generarTokenCsrf()); ?>">
                <div class="input-group">
                    <label>Usuario / Correo UCC</label>
                    <div class="input-wrapper">
                        <i class="fas fa-user"></i>
                        <input type="text" name="usuario" class="input-control" placeholder="Ej: k.bautista" required autofocus>
                    </div>
                </div>

                <div class="input-group">
                    <label>Contraseña</label>
                    <div class="input-wrapper">
                        <i class="fas fa-lock"></i>
                        <input type="password" name="password" id="password" class="input-control" placeholder="••••••••" required>
                        <i class="fas fa-eye toggle-password" id="togglePassword"></i>
                    </div>
                </div>

                <button type="submit" class="btn-login">
                    Acceder <i class="fas fa-arrow-right"></i>
                </button>
            </form>

            <div class="footer-info">
                Universidad Cooperativa de Colombia &copy; 2026<br>
                <small>Sistema de Control de Asistencia</small><br>
                <small>
                    <a href="politica-privacidad.php" style="color:#666;">Datos personales</a> ·
                    <a href="politica-seguridad.php" style="color:#666;">Seguridad</a> ·
                    <a href="terminos-condiciones.php" style="color:#666;">Términos de uso</a>
                </small>
            </div>
        </div>
    </div>

    <script>
        const togglePassword = document.querySelector('#togglePassword');
        const password = document.querySelector('#password');

        togglePassword.addEventListener('click', function (e) {
            const type = password.getAttribute('type') === 'password' ? 'text' : 'password';
            password.setAttribute('type', type);
            this.classList.toggle('fa-eye');
            this.classList.toggle('fa-eye-slash');
        });

        console.log(
          "%c Desarrollado por Keiner Daniel Bautista Angarita para la Universidad Cooperativa de Colombia sede Bucaramanga 2026", 
          "background: #222; color: #7e01bcff; font-size: 20px; font-weight: bold;"
        );
    </script>
</body>
</html>
