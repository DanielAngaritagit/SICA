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
 * @description Gestión de Personal - Interfaz Senior intuitiva con KPIs y Avatares.
 * @license     UCC - Universidad Cooperativa de Colombia sede Bucaramanga
 * @year        2026
 */
require_once 'config/db.php';
require_once 'includes/helpers.php';
include 'includes/header.php';

// Restringir acceso
restrictTo(['super_admin', 'admin', 'rrhh']);
$canCreate = hasRole(['super_admin', 'rrhh']);

// Buscador sanitizado
$search = clean_input($_GET['q'] ?? '');
$where = "WHERE 1=1";
$params = [];

if ($search) {
    $where .= " AND (
        e.nombre_completo ILIKE ? 
        OR e.documento ILIKE ? 
        OR c.nombre ILIKE ? 
        OR f.nombre ILIKE ? 
        OR d.nombre ILIKE ? 
    )";
    $term = "%$search%";
    $params = [$term, $term, $term, $term, $term];
}

// Consulta optimizada con JOINs (Velocidad)
$sql = "SELECT e.id, e.documento, e.nombre_completo, e.estado,
               c.nombre as cargo_nombre, 
               f.nombre as facultad_nombre, 
               d.nombre as dependencia_nombre
        FROM empleados e
        LEFT JOIN cargos c ON e.id_cargo = c.id
        LEFT JOIN facultades f ON e.id_facultad = f.id
        LEFT JOIN dependencias d ON e.id_dependencia = d.id
        $where 
        ORDER BY e.nombre_completo ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$empleados = $stmt->fetchAll();

// Estadísticas para el Dashboard
$total = count($empleados);
$activos = 0;
$inactivos = 0;
foreach ($empleados as $emp) {
    if ($emp['estado'] == 'activo') $activos++;
    else $inactivos++;
}
?>

<div class="dashboard-header" style="display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 25px;">
    <div>
        <h2 style="margin: 0; color: var(--azul-fundadores); font-weight: 800; font-size: 1.8rem;">Gestión de Personal</h2>
        <p style="margin: 5px 0 0; color: var(--gris-institucional); font-size: 0.95rem;">Administración y control de colaboradores de la sede.</p>
    </div>
    <?php if ($canCreate): ?>
        <a href="empleado_form.php" class="btn btn-primary" style="padding: 10px 20px; gap: 10px;">
            <i class="fas fa-user-plus"></i> Nuevo Colaborador
        </a>
    <?php endif; ?>
</div>

<!-- Quick Stats Dashboard -->
<div class="summary-cards">
    <div class="summary-card card-blue">
        <i class="fas fa-users"></i>
        <div class="summary-card-content">
            <h4>Total Personal</h4>
            <div class="value"><?php echo $total; ?></div>
        </div>
    </div>
    <div class="summary-card card-green">
        <i class="fas fa-user-check"></i>
        <div class="summary-card-content">
            <h4>Activos</h4>
            <div class="value"><?php echo $activos; ?></div>
        </div>
    </div>
    <div class="summary-card card-yellow">
        <i class="fas fa-user-slash"></i>
        <div class="summary-card-content">
            <h4>Inactivos</h4>
            <div class="value"><?php echo $inactivos; ?></div>
        </div>
    </div>
</div>

<div class="card" style="padding: 0; overflow: hidden;">
    <div style="padding: 20px; border-bottom: 1px solid #eee; background: #fff;">
        <form method="GET" action="" style="display: flex; gap: 10px;">
            <div style="flex-grow: 1; position: relative;">
                <input type="text" name="q" class="form-control" placeholder="Buscar por nombre, ID, cargo o facultad..." value="<?php echo htmlspecialchars($search); ?>" style="padding-left: 40px; border-radius: 50px; background: #f8f9fa;">
                <i class="fas fa-search" style="position: absolute; left: 15px; top: 14px; color: #aaa;"></i>
            </div>
            <button type="submit" class="btn btn-primary" style="border-radius: 50px; padding: 0 25px;">Buscar</button>
            <?php if ($search): ?>
                <a href="empleados.php" class="btn btn-secondary" style="border-radius: 50px;"><i class="fas fa-times"></i></a>
            <?php endif; ?>
        </form>
    </div>

    <div class="table-responsive" style="margin-bottom: 0; box-shadow: none; border-radius: 0;">
        <table style="width: 100%; border-collapse: collapse;">
            <thead>
                <tr>
                    <th style="padding: 15px 20px;">Colaborador</th>
                    <th style="padding: 15px 20px;">Cargo e Institución</th>
                    <th style="padding: 15px 20px; text-align: center;">Estado</th>
                    <th style="padding: 15px 20px; text-align: right;">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($empleados)): ?>
                    <?php foreach ($empleados as $emp): ?>
                        <tr style="transition: all 0.2s;">
                            <td style="padding: 12px 20px;">
                                <div style="display: flex; align-items: center; gap: 15px;">
                                    <div style="width: 45px; height: 45px; border-radius: 12px; background: <?php echo get_avatar_color($emp['nombre_completo']); ?>; color: #fff; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 1.1rem; box-shadow: 0 4px 10px rgba(0,0,0,0.1);">
                                        <?php echo get_initials($emp['nombre_completo']); ?>
                                    </div>
                                    <div>
                                        <div style="font-weight: 700; color: var(--azul-fundadores); font-size: 1rem;"><?php echo htmlspecialchars($emp['nombre_completo']); ?></div>
                                        <?php
                                            $doc_display = trim((string)($emp['documento'] ?? ''));
                                            // Mostrar ID solo si existe y parece válido (no vacío, no '0', longitud mínima razonable)
                                            if ($doc_display !== '' && strtolower($doc_display) !== 'n/a' && $doc_display !== '0' && strlen($doc_display) >= 4):
                                        ?>
                                            <div style="font-size: 0.8rem; color: var(--gris-institucional); font-weight: 600;">ID: <?php echo htmlspecialchars($doc_display); ?></div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </td>
                            <td style="padding: 12px 20px;">
                                <div style="font-weight: 600; color: #444; font-size: 0.9rem;"><?php echo htmlspecialchars($emp['cargo_nombre'] ?: 'Sin Cargo'); ?></div>
                                <div style="font-size: 0.75rem; color: var(--gris-institucional);"><?php echo htmlspecialchars($emp['facultad_nombre'] ?: ($emp['dependencia_nombre'] ?: 'N/A')); ?></div>
                            </td>
                            <td style="padding: 12px 20px; text-align: center;">
                                <span class="badge <?php echo $emp['estado'] == 'activo' ? 'badge-ok' : 'badge-absent'; ?>" style="border-radius: 50px; padding: 4px 12px;">
                                    <?php echo strtoupper($emp['estado']); ?>
                                </span>
                            </td>
                            <td style="padding: 12px 20px; text-align: right;">
                                <div style="display: flex; gap: 8px; justify-content: flex-end;">
                                    <a href="empleado_form.php?id=<?php echo $emp['id']; ?>" class="btn" style="background: #f0f2f5; color: var(--azul-fundadores); padding: 8px 12px; font-size: 0.8rem; border-radius: 8px;" title="Ver Expediente">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="reportes.php?q=<?php echo urlencode($emp['documento']); ?>" class="btn" style="background: #f0f2f5; color: var(--verde-solidario); padding: 8px 12px; font-size: 0.8rem; border-radius: 8px;" title="Asistencia">
                                        <i class="fas fa-calendar-check"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="4" style="text-align: center; padding: 60px; color: #999;">
                            <i class="fas fa-user-friends" style="font-size: 3rem; margin-bottom: 15px; opacity: 0.2;"></i>
                            <p style="font-weight: 600;">No se encontraron colaboradores que coincidan con la búsqueda.</p>
                            <a href="empleados.php" class="btn btn-secondary" style="margin-top: 10px;">Ver todos los empleados</a>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<style>
    tr:hover { background-color: #fcfdfe !important; }
    .summary-card { flex: 1; }
    @media (max-width: 768px) {
        .dashboard-header { flex-direction: column; align-items: flex-start !important; gap: 15px; }
        .summary-cards { grid-template-columns: 1fr; }
    }
</style>

<?php include 'includes/footer.php'; ?>
