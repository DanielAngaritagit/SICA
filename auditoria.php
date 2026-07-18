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
 * @version     1.0.0
 * @description Módulo de Auditoría de Cambios Manuales (ADN UCC)
 * @license     UCC - Universidad Cooperativa de Colombia sede Bucaramanga
 * @year        2026
 */

require_once 'config/db.php';
require_once 'includes/helpers.php';
include 'includes/header.php';

// Solo RRHH y Admins pueden ver auditoría
restrictTo(['super_admin', 'admin', 'rrhh']);

$sql = "SELECT au.*, u.nombre as usuario_nom, e.nombre_completo as empleado_nom, a.fecha as asist_fecha
        FROM auditoria_asistencia au
        LEFT JOIN usuarios u ON au.id_usuario = u.id
        LEFT JOIN asistencia a ON au.id_asistencia = a.id
        LEFT JOIN empleados e ON a.id_empleado = e.id
        ORDER BY au.fecha_registro DESC
        LIMIT 200";

$logs = $pdo->query($sql)->fetchAll();
?>

<div style="margin-bottom: 25px;">
    <h2 style="color:var(--azul-fundadores); margin-bottom: 5px; font-weight: 800;">
        <i class="fas fa-history" style="color: var(--azul-diversidad);"></i> Registro de Auditoría
    </h2>
    <p style="color: var(--gris-equidad); margin: 0;">Trazabilidad completa de modificaciones manuales realizadas al sistema.</p>
</div>

<div class="card" style="padding: 20px; border-radius: 16px; border: none; box-shadow: var(--shadow-md);">
    <div class="table-responsive">
        <table style="width: 100%; border-collapse: collapse;">
            <thead>
                <tr style="background: #f8f9fa;">
                    <th style="padding: 15px; text-align: left; font-size: 0.7rem; text-transform: uppercase; color: #718096; font-weight: 800; border-bottom: 2px solid #edf2f7;">Fecha de Cambio</th>
                    <th style="padding: 15px; text-align: left; font-size: 0.7rem; text-transform: uppercase; color: #718096; font-weight: 800; border-bottom: 2px solid #edf2f7;">Usuario Autor</th>
                    <th style="padding: 15px; text-align: left; font-size: 0.7rem; text-transform: uppercase; color: #718096; font-weight: 800; border-bottom: 2px solid #edf2f7;">Acción</th>
                    <th style="padding: 15px; text-align: left; font-size: 0.7rem; text-transform: uppercase; color: #718096; font-weight: 800; border-bottom: 2px solid #edf2f7;">Asistencia Afectada</th>
                    <th style="padding: 15px; text-align: left; font-size: 0.7rem; text-transform: uppercase; color: #718096; font-weight: 800; border-bottom: 2px solid #edf2f7;">Detalles</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($logs)): ?>
                    <?php foreach ($logs as $log): ?>
                    <tr style="border-bottom: 1px solid #f1f3f5;">
                        <td style="padding: 15px; font-size: 0.9rem;">
                            <strong><?php echo date('d/m/Y', strtotime($log['fecha_registro'])); ?></strong><br>
                            <small style="color:#888;"><?php echo date('H:i:s', strtotime($log['fecha_registro'])); ?></small>
                        </td>
                        <td style="padding: 15px; font-size: 0.9rem;">
                            <span style="font-weight: 600; color: var(--azul-fundadores);"><?php echo htmlspecialchars($log['usuario_nom'] ?: 'SISTEMA'); ?></span>
                        </td>
                        <td style="padding: 15px;">
                            <span class="badge <?php echo $log['accion'] == 'CREACION' ? 'badge-ok' : 'badge-warning'; ?>" style="font-size: 0.65rem;">
                                <?php echo $log['accion']; ?>
                            </span>
                        </td>
                        <td style="padding: 15px; font-size: 0.9rem;">
                            <strong><?php echo htmlspecialchars($log['empleado_nom'] ?: 'N/A'); ?></strong><br>
                            <small style="color:#666;">Fecha Asist: <?php echo $log['asist_fecha'] ? date('d/m/Y', strtotime($log['asist_fecha'])) : 'N/A'; ?></small>
                        </td>
                        <td style="padding: 15px; font-size: 0.85rem; color: #555;">
                            <?php echo htmlspecialchars($log['detalles']); ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="5" style="text-align:center; padding:40px; color:#999;">No hay registros de auditoría aún.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div style="margin-top: 20px; text-align: center;">
    <a href="index.php" class="btn btn-secondary">Volver al Dashboard</a>
</div>

<?php include 'includes/footer.php'; ?>
<script>
console.log(
  "%c Auditoría SICA - Desarrollado por Keiner Daniel Bautista Angarita 2026", 
  "background: #222; color: #7e01bcff; font-size: 14px; font-weight: bold;"
);
</script>
