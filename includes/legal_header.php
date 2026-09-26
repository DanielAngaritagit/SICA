<?php
/**
 * @project     SICA - Sistema Integrado de Control de Asistencia
 * @description Encabezado público (sin autenticación) para las páginas legales:
 *              política de privacidad, política de seguridad y términos de uso.
 *              Se define $tituloPagina antes de incluir este archivo.
 */
$tituloPagina = $tituloPagina ?? 'SICA';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SICA | <?php echo htmlspecialchars($tituloPagina); ?></title>
    <link rel="icon" type="image/x-icon" href="img/favicon.ico">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <header>
        <a href="login.php" style="display:flex; align-items:center; gap:12px; text-decoration:none; color:var(--ucc-dark);">
            <img src="img/logo_ucc_vertical_vigilada_2.png" alt="Logo UCC" style="height:40px;">
            <strong>SICA</strong>
        </a>
        <nav style="display:flex; gap:1.25rem; align-items:center; flex-wrap:wrap;">
            <a href="politica-privacidad.php">Datos personales</a>
            <a href="politica-seguridad.php">Seguridad</a>
            <a href="terminos-condiciones.php">Términos de uso</a>
            <a href="login.php" class="btn btn-primary" style="padding:0.4rem 1rem;">Iniciar sesión</a>
        </nav>
    </header>

    <div class="container">
