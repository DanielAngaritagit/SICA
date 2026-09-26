<?php
/**
 * @project     SICA - Sistema Integrado de Control de Asistencia
 * @description Política de tratamiento de datos personales (Habeas Data), pública y sin autenticación.
 */
$tituloPagina = 'Política de tratamiento de datos personales';
require 'includes/legal_header.php';
?>

<div class="card">
    <h2>Política de Tratamiento de Datos Personales</h2>
    <p style="color: var(--gris-equidad);">SICA — Versión 1.0. Última actualización: <?php echo date('Y'); ?>.</p>

    <p>
        En cumplimiento de la <strong>Ley 1581 de 2012</strong> y su decreto reglamentario (hoy compilado en el
        <strong>Decreto Único Reglamentario 1074 de 2015</strong>, Título 2, Capítulo 25) sobre protección de datos
        personales en Colombia (<em>Habeas Data</em>), la <strong>Universidad Cooperativa de Colombia, sede
        Bucaramanga</strong>, en calidad de <strong>Responsable del Tratamiento</strong>, informa la presente
        política a los funcionarios administrativos y docentes cuya asistencia se controla a través del Sistema
        Integrado de Control de Asistencia (SICA).
    </p>

    <div class="alert" style="background:#fff8e1; border-left:4px solid #f9b115; padding:1rem; border-radius:8px;">
        <strong>A quién aplica esta política:</strong> los titulares de los datos son los empleados cuya asistencia
        se registra en SICA. El sistema no tiene autorregistro: las cuentas de acceso las crea directamente el área
        de Gestión Humana o Gestión Tecnológica de la Universidad, quienes actúan como usuarios del sistema en
        nombre de la institución (ver sección 6).
    </div>

    <h2 class="h5" style="border:none; padding:0; margin-top:2rem;">1. Datos personales que se recolectan</h2>
    <ul>
        <li><strong>Datos de identificación:</strong> nombre completo y número de documento de identidad.</li>
        <li><strong>Datos laborales:</strong> cargo, facultad o dependencia a la que está adscrito, tipo de vinculación, estado (activo/inactivo).</li>
        <li><strong>Datos de horario:</strong> jornada laboral asignada, incluidos horarios rotativos.</li>
        <li><strong>Datos de asistencia:</strong> registros de entrada y salida, marcaciones, retardos y ausencias.</li>
        <li>
            <strong>Novedades y datos sensibles de salud:</strong> permisos, vacaciones y, cuando corresponda,
            <strong>incapacidades médicas (generales o por ARL), licencia de maternidad y licencia de
            paternidad</strong>. Esta última categoría constituye <strong>dato sensible</strong> conforme al
            artículo 6 de la Ley 1581 de 2012 (ver sección 3).
        </li>
    </ul>

    <h2 class="h5" style="border:none; padding:0; margin-top:2rem;">2. Finalidades del tratamiento</h2>
    <ul>
        <li>Controlar el cumplimiento de la jornada laboral del personal administrativo y docente.</li>
        <li>Gestionar novedades de personal (permisos, vacaciones, incapacidades, licencias) para efectos de nómina y seguridad social.</li>
        <li>Generar reportes de asistencia para las áreas de Gestión Humana y las respectivas facultades o dependencias.</li>
        <li>Dar cumplimiento a obligaciones legales de tipo laboral, tributario y de seguridad social a cargo de la Universidad como empleador.</li>
        <li>Atender procesos disciplinarios o administrativos internos relacionados con el cumplimiento de horario, cuando a ello haya lugar.</li>
    </ul>

    <h2 class="h5" style="border:none; padding:0; margin-top:2rem;">3. Tratamiento de datos sensibles de salud</h2>
    <p>
        Conforme al artículo 6 de la Ley 1581 de 2012, el tratamiento de datos de salud (incapacidades, licencias
        de maternidad/paternidad) requiere, en principio, autorización previa, expresa e informada del titular. En
        el contexto de la relación laboral, esta autorización se obtiene por parte de Gestión Humana como parte del
        proceso de vinculación y de los trámites propios de incapacidades y licencias ante la EPS/ARL — no se
        recolecta ni se solicita directamente a través de SICA, que únicamente registra la novedad ya reportada y
        soportada por el área de Gestión Humana. El acceso a esta información dentro del sistema está restringido a
        los roles de <strong>Gestión Humana</strong> y <strong>Super Administrador</strong> (ver sección 6).
    </p>

    <h2 class="h5" style="border:none; padding:0; margin-top:2rem;">4. Derechos del titular</h2>
    <p>Conforme al artículo 8 de la Ley 1581 de 2012, todo empleado cuyos datos se procesan en SICA puede:</p>
    <ul>
        <li>Conocer, actualizar y rectificar sus datos personales.</li>
        <li>Solicitar prueba de la autorización otorgada, cuando aplique.</li>
        <li>Ser informado sobre el uso dado a sus datos.</li>
        <li>Presentar quejas ante la Superintendencia de Industria y Comercio (SIC).</li>
        <li>Solicitar la supresión del dato cuando no exista un deber legal de conservarlo (los registros de nómina, seguridad social y control disciplinario tienen términos legales de conservación que deben respetarse).</li>
        <li>Acceder de forma gratuita a sus propios datos.</li>
    </ul>

    <h2 class="h5" style="border:none; padding:0; margin-top:2rem;">5. Procedimiento para consultas y reclamos</h2>
    <p>
        El titular puede ejercer sus derechos dirigiéndose directamente al área de <strong>Gestión Humana</strong>
        de la sede Bucaramanga, o escribiendo a <strong>[CORREO DE CONTACTO DE PROTECCIÓN DE DATOS]</strong>. Los
        plazos de respuesta son los que exige la ley: diez (10) días hábiles para consultas y quince (15) días
        hábiles para reclamos, cada uno prorrogable conforme al artículo 14 de la Ley 1581 de 2012.
    </p>

    <h2 class="h5" style="border:none; padding:0; margin-top:2rem;">6. Quiénes pueden acceder a estos datos dentro de SICA</h2>
    <p>El acceso a los datos dentro del sistema está segmentado por rol, bajo el principio de mínimo privilegio:</p>
    <ul>
        <li><strong>Gestión Humana (rrhh):</strong> acceso a datos de empleados, asistencia y novedades, incluidas las de salud.</li>
        <li><strong>Jefe de Gestión Tecnológica (admin):</strong> acceso operativo al sistema para su administración técnica.</li>
        <li><strong>Operativo (solo reportes):</strong> acceso restringido únicamente a la consulta de reportes.</li>
        <li><strong>Super Administrador:</strong> acceso completo, incluida la gestión de usuarios del propio sistema.</li>
    </ul>

    <h2 class="h5" style="border:none; padding:0; margin-top:2rem;">7. Vigencia y autoridad de control</h2>
    <p style="margin-bottom:0;">
        Esta política rige desde su publicación. El titular puede acudir a la
        <strong>Superintendencia de Industria y Comercio (SIC)</strong> si considera vulnerados sus derechos de
        Habeas Data y su solicitud no fue atendida conforme a lo aquí descrito.
    </p>
</div>

<?php require 'includes/legal_footer.php'; ?>
