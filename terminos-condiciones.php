<?php
/**
 * @project     SICA - Sistema Integrado de Control de Asistencia
 * @description Términos de uso del sistema, públicos y sin autenticación.
 */
$tituloPagina = 'Términos de Uso del Sistema';
require 'includes/legal_header.php';
?>

<div class="card">
    <h2>Términos de Uso del Sistema</h2>
    <p style="color: var(--gris-equidad);">SICA — Versión 1.0. Última actualización: <?php echo date('Y'); ?>.</p>

    <div class="alert" style="background:#e7f5ff; border-left:4px solid #00acc9; padding:1rem; border-radius:8px;">
        SICA no es un servicio al público ni de comercio electrónico: es una herramienta interna de la Universidad
        Cooperativa de Colombia, sede Bucaramanga. Estos términos regulan el uso del sistema por parte del personal
        autorizado (Gestión Humana, Gestión Tecnológica, personal operativo y administradores), no una relación de
        consumo.
    </div>

    <h2 class="h5" style="border:none; padding:0; margin-top:2rem;">1. Objeto</h2>
    <p>
        SICA es el Sistema Integrado de Control de Asistencia de la Universidad, destinado a registrar y gestionar
        la asistencia, los horarios y las novedades de personal administrativo y docente. El acceso al sistema se
        otorga únicamente a personal de la Universidad expresamente autorizado.
    </p>

    <h2 class="h5" style="border:none; padding:0; margin-top:2rem;">2. Acceso y cuentas de usuario</h2>
    <ul>
        <li>Las cuentas de acceso son creadas exclusivamente por el Super Administrador; SICA no permite el autorregistro.</li>
        <li>Cada usuario es responsable de la confidencialidad de su contraseña y de toda actividad realizada desde su cuenta.</li>
        <li>El usuario debe reportar de inmediato al área de Gestión Tecnológica cualquier sospecha de acceso no autorizado a su cuenta.</li>
        <li>Al retirarse de su cargo, el acceso del usuario debe ser revocado por el Super Administrador.</li>
    </ul>

    <h2 class="h5" style="border:none; padding:0; margin-top:2rem;">3. Roles y alcance de uso</h2>
    <table style="width:100%; border-collapse:collapse; margin:1rem 0;">
        <thead>
            <tr style="background:var(--bg-light); text-align:left;">
                <th style="padding:0.6rem; border-bottom:2px solid #eee;">Rol</th>
                <th style="padding:0.6rem; border-bottom:2px solid #eee;">Alcance de uso permitido</th>
            </tr>
        </thead>
        <tbody>
            <tr><td style="padding:0.6rem; border-bottom:1px solid #eee;">Gestión Humana</td><td style="padding:0.6rem; border-bottom:1px solid #eee;">Gestión de empleados, asistencia y novedades, incluidas las de salud.</td></tr>
            <tr><td style="padding:0.6rem; border-bottom:1px solid #eee;">Jefe de Gestión Tecnológica</td><td style="padding:0.6rem; border-bottom:1px solid #eee;">Administración técnica y operativa del sistema.</td></tr>
            <tr><td style="padding:0.6rem; border-bottom:1px solid #eee;">Operativo</td><td style="padding:0.6rem; border-bottom:1px solid #eee;">Consulta exclusiva de reportes.</td></tr>
            <tr><td style="padding:0.6rem;">Super Administrador</td><td style="padding:0.6rem;">Acceso completo, incluida la gestión de usuarios del sistema.</td></tr>
        </tbody>
    </table>
    <p>
        Cada usuario debe utilizar el sistema estrictamente dentro del alcance de su rol y únicamente para las
        finalidades institucionales descritas en la Política de Tratamiento de Datos Personales.
    </p>

    <h2 class="h5" style="border:none; padding:0; margin-top:2rem;">4. Deber de confidencialidad</h2>
    <p>
        Quien acceda a SICA tiene acceso a información personal y, en ocasiones, a datos sensibles de salud de
        otros funcionarios (incapacidades, licencias de maternidad/paternidad). El usuario se obliga a:
    </p>
    <ul>
        <li>Guardar reserva sobre esta información y no divulgarla a terceros no autorizados.</li>
        <li>No consultar datos de empleados fuera del ejercicio legítimo de sus funciones.</li>
        <li>No exportar, copiar o compartir reportes que contengan datos personales fuera de los canales institucionales autorizados.</li>
    </ul>
    <p>
        El incumplimiento de este deber puede dar lugar a las acciones disciplinarias, laborales y legales a que
        haya lugar, incluidas las previstas en la Ley 1581 de 2012 y la Ley 1273 de 2009.
    </p>

    <h2 class="h5" style="border:none; padding:0; margin-top:2rem;">5. Uso aceptable del sistema</h2>
    <ul>
        <li>Está prohibido intentar eludir los controles de seguridad del sistema, incluidos los mecanismos de autenticación, bloqueo de intentos y protección contra falsificación de solicitudes (CSRF).</li>
        <li>Está prohibido registrar información falsa o alterar registros de asistencia sin el soporte correspondiente.</li>
        <li>El reporte de vulnerabilidades debe hacerse por los canales descritos en la Política de Seguridad de la Información, nunca explotándolas.</li>
    </ul>

    <h2 class="h5" style="border:none; padding:0; margin-top:2rem;">6. Disponibilidad del sistema</h2>
    <p>
        La Universidad hace el mejor esfuerzo razonable para mantener el sistema disponible durante el horario
        institucional, sin perjuicio de mantenimientos programados o eventos de fuerza mayor.
    </p>

    <h2 class="h5" style="border:none; padding:0; margin-top:2rem;">7. Modificaciones</h2>
    <p style="margin-bottom:0;">
        Estos términos pueden modificarse para reflejar cambios normativos o del sistema. Los cambios sustanciales
        se comunicarán a los usuarios autorizados a través de los canales institucionales.
    </p>
</div>

<?php require 'includes/legal_footer.php'; ?>
