<?php
/**
 * @project     SICA - Sistema Integrado de Control de Asistencia
 * @author      Keiner Daniel Bautista Angarita
 * @version     1.0.0
 * @description Archivo de bienvenida de prueba para validación de branding.
 * @license     UCC - Universidad Cooperativa de Colombia sede Bucaramanga
 * @year        2026
 */
?>
<!--
  ____              _      _ 
 |  _ \  __ _ _ __ (_) ___| |
 | | | |/ _` | '_ \| |/ _ \ |
 | |_| | (_| | | | | |  __/ |
 |____/ \__,_|_| |_|_|\___|_|
 
 Desarrollado por Keiner Daniel Bautista Angarita
-->
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SICA - Hola Mundo</title>
    <style>
        :root {
            --azul-ucc: #00acc9;
            --verde-ucc: #80ba27;
            --oscuro-ucc: #132740;
            --gris-ucc: #5f5e5e;
            --bg: #f8f9fa;
        }
        body {
            margin: 0;
            padding: 0;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: var(--bg);
            color: var(--oscuro-ucc);
        }
        .container {
            text-align: center;
            background: white;
            padding: 3rem;
            border-radius: 20px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.05);
            border-top: 6px solid var(--azul-ucc);
            max-width: 450px;
            width: 90%;
            transition: transform 0.3s ease;
        }
        .container:hover {
            transform: translateY(-5px);
        }
        h1 {
            margin: 0;
            font-size: 3rem;
            background: linear-gradient(45deg, var(--oscuro-ucc), var(--azul-ucc));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            font-weight: 800;
        }
        p {
            color: var(--gris-ucc);
            margin-top: 1rem;
            font-weight: 600;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            font-size: 0.9rem;
        }
        .branding {
            margin-top: 2.5rem;
            font-size: 0.85rem;
            color: var(--gris-ucc);
            border-top: 1px solid #eee;
            padding-top: 1.5rem;
            line-height: 1.6;
        }
        .logo-img {
            height: 60px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <div class="container">
        <img src="img/logo_ucc_vertical_vigilada_2.png" alt="Logo UCC" class="logo-img">
        <h1>Hola Mundo</h1>
        <p>Sistema Integrado de Control de Asistencia (SICA)</p>
        <div class="branding">
            &copy; 2026 - Keiner Daniel Bautista Angarita<br>
            <strong>Universidad Cooperativa de Colombia</strong><br>
            Sede Bucaramanga
        </div>
    </div>

    <script>
    console.log(
      "%c Desarrollado por Keiner Daniel Bautista Angarita para la Universidad Cooperativa de Colombia sede Bucaramanga 2026", 
      "background: #222; color: #7e01bcff; font-size: 20px; font-weight: bold;"
    );
    </script>
</body>
</html>
