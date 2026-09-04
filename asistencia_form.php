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
 * @description Registro manual de asistencia con distribución inteligente de marcas.
 * @license     UCC - Universidad Cooperativa de Colombia sede Bucaramanga
 * @year        2026
 */

require_once 'config/db.php';
require_once 'includes/helpers.php';
require_once 'includes/attendance_rules.php';
include 'includes/header.php';

// Restringir acceso
restrictTo(['super_admin', 'admin', 'rrhh']);

$asistencia = null;
$error = '';
$success = '';

// Obtener lista de empleados sanitizada
$stmtEmp = $pdo->query("SELECT id, nombre_completo, documento FROM empleados WHERE estado = 'activo' ORDER BY nombre_completo ASC");
$empleados = $stmtEmp->fetchAll();

if (isset($_GET['id'])) {
    $id_asist = clean_int($_GET['id']);
    $stmt = $pdo->prepare("SELECT * FROM asistencia WHERE id = ?");
    $stmt->execute([$id_asist]);
    $asistencia = $stmt->fetch();
    if (!$asistencia) {
        header('Location: reportes.php');
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validarTokenCsrf();
    // Sanitización
    $id_empleado = clean_int($_POST['id_empleado'] ?? 0);
    $fecha = clean_input($_POST['fecha'] ?? '');
    $ent_input = !empty($_POST['hora_entrada']) ? clean_input($_POST['hora_entrada']) : null;
    $sal_input = !empty($_POST['hora_salida']) ? clean_input($_POST['hora_salida']) : null;
    $observaciones = clean_input($_POST['observaciones'] ?? '');
    $id = clean_int($_POST['id'] ?? 0);

    if (!$id_empleado || !$fecha) {
        $error = "Empleado y fecha son obligatorios.";
    } else {
        try {
            // 1. Obtener horario teórico para el cálculo dinámico
            $dia_semana = date('N', strtotime($fecha));
            $stmtEH = $pdo->prepare("SELECT 
                    COALESCE(eh_h.entrada_am, hs.entrada_am, h.entrada_am) as entrada_am, 
                    COALESCE(eh_h.salida_am, hs.salida_am, h.salida_am) as salida_am, 
                    COALESCE(eh_h.entrada_pm, hs.entrada_pm, h.entrada_pm) as entrada_pm, 
                    COALESCE(eh_h.salida_pm, hs.salida_pm, h.salida_pm) as salida_pm
                    FROM empleados e
                    LEFT JOIN horarios h ON e.id_horario = h.id
                    LEFT JOIN horarios_semanales hs ON e.id = hs.id_empleado AND hs.dia_semana = ?
                    LEFT JOIN empleado_horarios eh ON e.id = eh.id_empleado AND ? BETWEEN eh.fecha_inicio AND eh.fecha_fin
                    LEFT JOIN horarios eh_h ON eh.id_horario = eh_h.id
                    WHERE e.id = ?");
            $stmtEH->execute([$dia_semana, $fecha, $id_empleado]);
            $horario = $stmtEH->fetch();

            $t_e1 = $horario['entrada_am'] ?? null;
            $t_s1 = $horario['salida_am'] ?? null;
            $t_e2 = $horario['entrada_pm'] ?? null;
            $t_s2 = $horario['salida_pm'] ?? null;

            // 2. Lógica de Distribución Dinámica (Smart Distribution V2)
            $hora_e1 = $hora_s1 = $hora_e2 = $hora_s2 = null;

            if ($ent_input) {
                // Mejora Senior: Si no hay horario teórico AM pero la hora es temprano (< 12:00), permitimos E1
                $es_temprano = (date('H', strtotime($ent_input)) < 12);
                if (($t_e1 || $es_temprano) && (!$t_e2 || strtotime($ent_input) < strtotime($t_e2) - 3600)) {
                    $hora_e1 = $ent_input;
                } else {
                    $hora_e2 = $ent_input;
                }
            }

            if ($sal_input) {
                // Si ya asignamos E1, intentamos ver si la salida es del bloque 1 o 2
                if ($hora_e1) {
                    $es_temprano_salida = (date('H', strtotime($sal_input)) < 14);
                    if (($t_s1 && strtotime($sal_input) <= strtotime($t_s1) + 7200) || $es_temprano_salida) {
                        $hora_s1 = $sal_input;
                    } else {
                        $hora_s2 = $sal_input;
                    }
                } else {
                    $hora_s2 = $sal_input;
                }
            }

            // 3. Calcular tardanza con Margen de Gracia Institucional
            $margen = 0; // Cero tolerancia a llegadas tarde
            $lateResult = attendance_late_result($pdo, $id_empleado, $fecha, $hora_e1, $hora_e2, $t_e1, $t_e2, $margen);
            
            $es_tarde = $lateResult['es_tarde'];
            $es_tarde_pm = $lateResult['es_tarde_pm'];
            $min_tarde_am = $lateResult['minutos_tarde_am'];
            $min_tarde_pm = $lateResult['minutos_tarde_pm'];

            if ($id > 0) {
                $sql = "UPDATE asistencia SET id_empleado = ?, fecha = ?, hora_e1 = ?, hora_s1 = ?, hora_e2 = ?, hora_s2 = ?, es_tarde = ?, es_tarde_pm = ?, observaciones = ?, t_hora_e1 = ?, t_hora_s1 = ?, t_hora_e2 = ?, t_hora_s2 = ?, minutos_tarde_am = ?, minutos_tarde_pm = ? WHERE id = ?";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$id_empleado, $fecha, $hora_e1, $hora_s1, $hora_e2, $hora_s2, $es_tarde, $es_tarde_pm, $observaciones, $t_e1, $t_s1, $t_e2, $t_s2, $min_tarde_am, $min_tarde_pm, $id]);
                
                // Registro de Auditoría (Senior Audit Log)
                $stmtAudit = $pdo->prepare("INSERT INTO auditoria_asistencia (id_asistencia, id_usuario, accion, detalles) VALUES (?, ?, ?, ?)");
                $detalles = "Modificación manual: E1=" . ($hora_e1 ?: '--') . " S1=" . ($hora_s1 ?: '--') . " E2=" . ($hora_e2 ?: '--') . " S2=" . ($hora_s2 ?: '--');
                $stmtAudit->execute([$id, $_SESSION['user_id'] ?? null, 'MODIFICACION', $detalles]);
                
                $success = "Registro de asistencia actualizado exitosamente.";
            } else {
                $sql = "INSERT INTO asistencia (id_empleado, fecha, hora_e1, hora_s1, hora_e2, hora_s2, es_tarde, es_tarde_pm, origen_entrada, observaciones, t_hora_e1, t_hora_s1, t_hora_e2, t_hora_s2, minutos_tarde_am, minutos_tarde_pm) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'MANUAL', ?, ?, ?, ?, ?, ?, ?)";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$id_empleado, $fecha, $hora_e1, $hora_s1, $hora_e2, $hora_s2, $es_tarde, $es_tarde_pm, $observaciones, $t_e1, $t_s1, $t_e2, $t_s2, $min_tarde_am, $min_tarde_pm]);
                $new_id = $pdo->lastInsertId();
                
                // Registro de Auditoría (Senior Audit Log)
                $stmtAudit = $pdo->prepare("INSERT INTO auditoria_asistencia (id_asistencia, id_usuario, accion, detalles) VALUES (?, ?, ?, ?)");
                $detalles = "Creación manual: E1=" . ($hora_e1 ?: '--') . " S1=" . ($hora_s1 ?: '--') . " E2=" . ($hora_e2 ?: '--') . " S2=" . ($hora_s2 ?: '--');
                $stmtAudit->execute([$new_id, $_SESSION['user_id'] ?? null, 'CREACION', $detalles]);
                
                $success = "Nuevo registro de asistencia creado exitosamente.";
            }

            // Recargar para mostrar datos actualizados
            $stmt = $pdo->prepare("SELECT * FROM asistencia WHERE id_empleado = ? AND fecha = ?");
            $stmt->execute([$id_empleado, $fecha]);
            $asistencia = $stmt->fetch();

        } catch (PDOException $e) {
            $error = "Error operativo: " . $e->getMessage();
        }
    }
}

// Formatear horas para los inputs
$h_ent = ''; $h_sal = '';
if ($asistencia) {
    if ($asistencia['hora_e1']) {
        $h_ent = date('H:i', strtotime($asistencia['hora_e1']));
        $h_sal = $asistencia['hora_s1'] ? date('H:i', strtotime($asistencia['hora_s1'])) : ($asistencia['hora_s2'] ? date('H:i', strtotime($asistencia['hora_s2'])) : '');
    } elseif ($asistencia['hora_e2']) {
        $h_ent = date('H:i', strtotime($asistencia['hora_e2']));
        $h_sal = $asistencia['hora_s2'] ? date('H:i', strtotime($asistencia['hora_s2'])) : '';
    }
}
?>

<style>
    .form-container { background: #fff; padding: 30px; border-radius: 12px; box-shadow: 0 4px 20px rgba(0,0,0,0.05); }
    .header-flex { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; border-bottom: 2px solid #eee; padding-bottom: 15px; }
    .adn-label { font-weight: 700; color: var(--azul-fundadores); margin-bottom: 8px; display: block; font-size: 0.9rem; }
    .horario-preview { background: #e0f7fa; padding: 15px; border-radius: 8px; margin-bottom: 25px; border-left: 4px solid var(--azul-diversidad); display: none; }
</style>

<div class="form-container">
    <div class="header-flex">
        <h2 style="color: var(--azul-fundadores); margin:0;"><?php echo $asistencia ? 'Modificar Registro de Asistencia' : 'Registro de Asistencia Manual'; ?></h2>
        <a href="reportes.php" class="btn btn-secondary">Volver al Reporte</a>
    </div>

    <?php if ($error): ?><div class="alert alert-danger"><?php echo $error; ?></div><?php endif; ?>
    <?php if ($success): ?><div class="alert alert-success"><?php echo $success; ?></div><?php endif; ?>

    <form method="POST" action="">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(generarTokenCsrf()); ?>">
        <input type="hidden" name="id" value="<?php echo $asistencia['id'] ?? ''; ?>">

        <div id="horario-info" class="horario-preview">
            <div style="font-weight: bold; color: #006064; margin-bottom: 5px;">Horario Teórico Asignado:</div>
            <div id="horario-detalles" style="font-size: 0.9rem; color: #00838f;"></div>
        </div>

        <div class="grid-2-cols">
            <div class="form-group">
                <label class="adn-label">Colaborador *</label>
                <select name="id_empleado" class="form-control" required onchange="checkHorario()">
                    <option value="">-- Seleccionar Colaborador --</option>
                    <?php foreach ($empleados as $e): ?>
                        <option value="<?php echo $e['id']; ?>" <?php echo ($asistencia && $asistencia['id_empleado'] == $e['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($e['nombre_completo'] . " [ID: " . $e['documento'] . "]"); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label class="adn-label">Fecha *</label>
                <input type="date" name="fecha" class="form-control" required value="<?php echo $asistencia['fecha'] ?? date('Y-m-d'); ?>" onchange="checkHorario()">
            </div>
        </div>

        <div class="grid-2-cols">
            <div class="form-group">
                <label class="adn-label">Hora de Entrada</label>
                <input type="time" name="hora_entrada" class="form-control" value="<?php echo $h_ent; ?>">
                <small style="color: #888;">El sistema asignará automáticamente el bloque (AM/PM).</small>
            </div>
            <div class="form-group">
                <label class="adn-label">Hora de Salida</label>
                <input type="time" name="hora_salida" class="form-control" value="<?php echo $h_sal; ?>">
            </div>
        </div>

        <div class="form-group">
            <label class="adn-label">Justificación / Observaciones</label>
            <textarea name="observaciones" class="form-control" rows="3" placeholder="Indique el motivo del registro manual..."><?php echo htmlspecialchars($asistencia['observaciones'] ?? ''); ?></textarea>
        </div>

        <div style="margin-top: 30px;">
            <button type="submit" class="btn btn-primary" style="padding: 12px 60px; font-weight: bold; background: var(--azul-diversidad);">
                <?php echo $asistencia ? 'Actualizar Registro' : 'Guardar Asistencia'; ?>
            </button>
        </div>
    </form>
</div>

<script>
function checkHorario() {
    const idEmp = document.querySelector('select[name="id_empleado"]').value;
    const fecha = document.querySelector('input[name="fecha"]').value;
    const infoBox = document.getElementById('horario-info');
    const detBox = document.getElementById('horario-detalles');

    if (!idEmp || !fecha) { infoBox.style.display = 'none'; return; }

    fetch(`get_horario_empleado.php?id_empleado=${idEmp}&fecha=${fecha}`)
        .then(res => res.json())
        .then(data => {
            if (data.error) {
                infoBox.style.display = 'none';
            } else {
                infoBox.style.display = 'block';
                let html = `<b>${data.nombre}</b><br>`;
                if (data.am.entrada) html += `AM: ${data.am.entrada} - ${data.am.salida || '--'} | `;
                if (data.pm.entrada) html += `PM: ${data.pm.entrada} - ${data.pm.salida || '--'}`;
                detBox.innerHTML = html;
            }
        });
}
document.addEventListener('DOMContentLoaded', checkHorario);
console.log("%c Desarrollado por Keiner Daniel Bautista Angarita para la Universidad Cooperativa de Colombia sede Bucaramanga 2026", "background: #222; color: #7e01bcff; font-size: 20px; font-weight: bold;");
</script>

<?php include 'includes/footer.php';
