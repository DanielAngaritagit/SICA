<?php
/**
 * @project     SICA - Sistema Integrado de Control de Asistencia
 * @author      Keiner Daniel Bautista Angarita
 * @version     1.0.0
 * @description Módulo del sistema SICA
 * @license     UCC - Universidad Cooperativa de Colombia sede Bucaramanga
 * @year        2026
 */

require_once 'includes/auth.php';
require_once 'includes/helpers.php';
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema Integrado de Control de Asistencia (SICA)</title>
    <link rel="icon" type="image/x-icon" href="img/favicon.ico">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/modals.css">
    <link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Incluir barra de inactividad -->
    <style>
        #inactivity-bar {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: rgba(0, 0, 0, 0.1);
            z-index: 9998;
        }
        #inactivity-progress {
            height: 100%;
            width: 0%;
            background: linear-gradient(90deg, #4caf50, #8bc34a);
            transition: width 1s linear;
            box-shadow: 0 0 10px rgba(76, 175, 80, 0.5);
        }
        #inactivity-indicator {
            position: fixed;
            bottom: 20px;
            right: 20px;
            background: rgba(76, 175, 80, 0.2);
            padding: 10px 15px;
            border-radius: 20px;
            font-size: 12px;
            color: #4caf50;
            font-weight: bold;
            z-index: 9997;
            display: none;
            pointer-events: none;
        }
    </style>
</head>
<body>
    <!-- Barra de progreso de inactividad -->
    <div id="inactivity-bar">
        <div id="inactivity-progress"></div>
    </div>
    <div id="inactivity-indicator">⏱️ <span id="time-remaining">5:00</span></div>
    
    <header>
        <div class="logo" style="display: flex; align-items: center; gap: 15px;">
            <img src="img/logo_ucc_vertical_vigilada_2.png" alt="Logo UCC" style="height: 50px;">
            <h1 style="margin: 0; font-size: 1.5rem;">
                <span class="titulo-largo">Sistema Integrado de Control de Asistencia (SICA)</span>
                <span class="titulo-corto">SICA</span>
            </h1>
        </div>
        <button class="menu-toggle" id="menu-toggle" aria-label="Abrir menú">
            <div class="hamburger-icon">
                <span></span>
                <span></span>
                <span></span>
            </div>
            <span class="menu-text">MENÚ</span>
        </button>
        <nav id="main-nav">
            <a href="index.php" <?php echo($current_page == 'index.php') ? 'class="active"' : ''; ?>>Dashboard</a>
            
            <?php if (hasRole(['super_admin', 'admin', 'rrhh'])): ?>
                <a href="empleados.php" <?php echo($current_page == 'empleados.php' || $current_page == 'empleado_form.php') ? 'class="active"' : ''; ?>>Empleados</a>
            <?php
endif; ?>

            <?php if (hasRole(['super_admin', 'admin', 'rrhh'])): ?>
                <a href="carga_masiva.php" <?php echo($current_page == 'carga_masiva.php') ? 'class="active"' : ''; ?>>Carga</a>
            <?php
endif; ?>

            <?php if (hasRole(['super_admin', 'admin', 'rrhh'])): ?>
                <a href="novedades.php" <?php echo($current_page == 'novedades.php') ? 'class="active"' : ''; ?>>Novedades</a>
            <?php
endif; ?>

            <a href="reportes.php" <?php echo($current_page == 'reportes.php') ? 'class="active"' : ''; ?>>Reportes</a>

            <?php if (hasRole('super_admin')): ?>
                <a href="usuarios.php" <?php echo($current_page == 'usuarios.php') ? 'class="active"' : ''; ?>>Gestión de Usuarios</a>
            <?php
endif; ?>

            <span class="user-info">
                <span class="user-name" title="<?php echo htmlspecialchars($_SESSION['user_nombre'] ?? ''); ?>">
                    <?php echo htmlspecialchars($_SESSION['user_nombre'] ?? ''); ?>
                </span>
                <a href="logout.php" class="logout-link">[Salir]</a>
            </span>
        </nav>
    </header>

    <script src="assets/js/modals.js"></script>
    <script src="assets/js/inactivity-manager.js"></script>
    <script>
        document.getElementById('menu-toggle').addEventListener('click', function() {
            document.getElementById('main-nav').classList.toggle('active');
            this.classList.toggle('open');
        });
    </script>
    <div class="container">
