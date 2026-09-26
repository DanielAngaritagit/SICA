<?php
/**
 * @project     SICA - Sistema Integrado de Control de Asistencia
 * @description Política de seguridad de la información, pública y sin autenticación.
 */
$tituloPagina = 'Política de Seguridad de la Información';
require 'includes/legal_header.php';
?>

<div class="card">
    <h2>Política de Seguridad de la Información</h2>
    <p style="color: var(--gris-equidad);">SICA — Versión 1.0. Última actualización: <?php echo date('Y'); ?>.</p>

    <p>
        Esta política describe las medidas técnicas y organizativas que la Universidad Cooperativa de Colombia,
        sede Bucaramanga, implementa en el Sistema Integrado de Control de Asistencia (SICA) para proteger los
        datos personales y laborales de los funcionarios, en desarrollo del deber de seguridad que exige el
        artículo 4, literal g), y el artículo 17, literal d), de la <strong>Ley 1581 de 2012</strong>. Cualquier
        acceso no autorizado a este sistema puede constituir un delito conforme a la
        <strong>Ley 1273 de 2009</strong> ("Ley de Delitos Informáticos").
    </p>

    <h2 class="h5" style="border:none; padding:0; margin-top:2rem;">1. Medidas técnicas</h2>
    <ul>
        <li><strong>Contraseñas cifradas:</strong> se almacenan con <em>hash</em> bcrypt (nunca en texto plano).</li>
        <li><strong>Bloqueo por intentos fallidos de inicio de sesión:</strong> tras varios intentos fallidos consecutivos, la cuenta queda bloqueada temporalmente para dificultar ataques de fuerza bruta.</li>
        <li><strong>Sesión única por usuario:</strong> si se abre una nueva sesión desde otro navegador, la anterior se cierra automáticamente, y se notifica al usuario.</li>
        <li><strong>Cierre por inactividad:</strong> la sesión se cierra automáticamente tras un período de inactividad.</li>
        <li><strong>Cookies de sesión</strong> configuradas con los atributos <code>HttpOnly</code> y <code>SameSite</code>, y con la marca <code>Secure</code> cuando la conexión es HTTPS.</li>
        <li><strong>Protección CSRF (Cross-Site Request Forgery):</strong> todo formulario que modifica datos (crear/editar/eliminar empleados, usuarios, asistencia y novedades) exige un token único por sesión, verificado con comparación segura.</li>
        <li><strong>Validación real del tipo de archivo</strong> en las cargas masivas de Excel: se verifica el contenido real del archivo, no solo su extensión, antes de procesarlo.</li>
        <li><strong>Restricción de ejecución en la carpeta de archivos subidos:</strong> ningún archivo cargado por un usuario puede ejecutarse como código en el servidor.</li>
        <li><strong>Bloqueo de acceso directo</strong> a archivos de configuración, respaldos de base de datos y registros del sistema, que solo pueden ser leídos por la aplicación misma.</li>
    </ul>

    <h2 class="h5" style="border:none; padding:0; margin-top:2rem;">2. Medidas organizativas</h2>
    <ul>
        <li><strong>Control de acceso basado en roles</strong> (Gestión Humana, Jefe de Gestión Tecnológica, Operativo, Super Administrador), bajo el principio de mínimo privilegio: cada rol accede únicamente a la información necesaria para su función.</li>
        <li>Las funciones críticas de administración (gestión de usuarios, sincronización de datos, importación masiva) están restringidas exclusivamente al rol de Super Administrador.</li>
        <li>Revisión periódica de las dependencias y componentes de software utilizados, para corregir vulnerabilidades conocidas.</li>
    </ul>

    <h2 class="h5" style="border:none; padding:0; margin-top:2rem;">3. Gestión de incidentes de seguridad</h2>
    <p>
        Ante una vulneración de la seguridad de los datos personales (acceso, uso o divulgación no autorizados), la
        Universidad dará aviso a los titulares afectados y, cuando el incidente sea de gravedad, lo reportará a la
        Superintendencia de Industria y Comercio a través del Registro Nacional de Bases de Datos (RNBD), conforme
        al artículo 17, literal n), de la Ley 1581 de 2012.
    </p>

    <h2 class="h5" style="border:none; padding:0; margin-top:2rem;">4. Retención y eliminación de datos</h2>
    <p>
        Los registros de asistencia y novedades se conservan mientras exista la relación laboral y por el término
        adicional que exijan las normas laborales, tributarias y de seguridad social aplicables. Vencido ese
        término, y ante solicitud del titular donde no exista un deber legal de conservación, los datos se
        eliminan de forma segura.
    </p>

    <h2 class="h5" style="border:none; padding:0; margin-top:2rem;">5. Reporte de vulnerabilidades</h2>
    <p style="margin-bottom:0;">
        Si una persona identifica una posible vulnerabilidad de seguridad en el sistema, puede reportarla de forma
        responsable escribiendo a <strong>[CORREO DE CONTACTO DE SEGURIDAD / GESTIÓN TECNOLÓGICA]</strong>, evitando
        explotarla, divulgarla públicamente o acceder a datos que no le pertenecen.
    </p>
</div>

<?php require 'includes/legal_footer.php'; ?>
