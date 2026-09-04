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
 * @description Expediente Digital del Colaborador - Gestión de datos y horarios rotativos.
 * @license     UCC - Universidad Cooperativa de Colombia sede Bucaramanga
 * @year        2026
 */
require_once 'config/db.php';
require_once 'includes/helpers.php';
include 'includes/header.php';

// Restringir acceso
restrictTo(['super_admin', 'admin', 'rrhh']);
$canEdit = hasRole(['super_admin', 'rrhh']);

$empleado = null;
$error = '';
$success = '';
$is_new = !isset($_GET['id']);

// Cargar datos si es edición
if (!$is_new) {
    $id_emp = clean_int($_GET['id']);
    $stmt = $pdo->prepare("SELECT e.*, h.nombre as horario_nombre, c.nombre as cargo_nombre 
                               FROM empleados e 
                               LEFT JOIN horarios h ON e.id_horario = h.id 
                               LEFT JOIN cargos c ON e.id_cargo = c.id
                               WHERE e.id = ?");
    $stmt->execute([$id_emp]);
    $empleado = $stmt->fetch();
    if (!$empleado) {
        header('Location: empleados.php');
        exit;
    }
}

// Cargar catálogos para normalización
$cargos = $pdo->query("SELECT id, nombre FROM cargos ORDER BY nombre ASC")->fetchAll();
$facultades = $pdo->query("SELECT id, nombre FROM facultades ORDER BY nombre ASC")->fetchAll();
$dependencias = $pdo->query("SELECT id, nombre FROM dependencias ORDER BY nombre ASC")->fetchAll();

// Cargar historial de horarios si existe
$historial_horarios = [];
if ($empleado) {
    $stmt_eh = $pdo->prepare("SELECT eh.*, h.nombre as horario_nombre FROM empleado_horarios eh 
                             LEFT JOIN horarios h ON eh.id_horario = h.id 
                             WHERE eh.id_empleado = ? ORDER BY eh.fecha_inicio DESC");
    $stmt_eh->execute([$empleado['id']]);
    $historial_horarios = $stmt_eh->fetchAll();
}

// Procesar formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $canEdit) {
    validarTokenCsrf();
    $id = clean_int($_POST['id'] ?? 0);
    $nombre = clean_input($_POST['nombre'] ?? '');
    $documento = clean_input($_POST['documento'] ?? '');
    $id_cargo = clean_int($_POST['id_cargo'] ?? 0);
    $id_facultad = clean_int($_POST['id_facultad'] ?? 0);
    $id_dependencia = clean_int($_POST['id_dependencia'] ?? 0);
    $estado = clean_input($_POST['estado'] ?? 'activo');

    // Normalización para integridad referencial (IDs opcionales deben ser NULL, no 0)
    $id_facultad = $id_facultad > 0 ? $id_facultad : null;
    $id_dependencia = $id_dependencia > 0 ? $id_dependencia : null;

    // Obtener nombres de catálogos para redundancia controlada (Compatibilidad Legacy)
    $cargo_txt = '';
    foreach($cargos as $c) if($c['id'] == $id_cargo) $cargo_txt = $c['nombre'];
    $facultad_txt = '';
    if ($id_facultad) {
        foreach($facultades as $f) if($f['id'] == $id_facultad) $facultad_txt = $f['nombre'];
    }
    $dependencia_txt = '';
    if ($id_dependencia) {
        foreach($dependencias as $d) if($d['id'] == $id_dependencia) $dependencia_txt = $d['nombre'];
    }

    if (empty($nombre) || empty($documento) || empty($id_cargo)) {
        $error = "Por favor complete todos los campos obligatorios (*).";
    } else {
        try {
            $pdo->beginTransaction();

            if ($id > 0) {
                // UPDATE (usar solo columnas normalizadas)
                $sql = "UPDATE empleados SET 
                        nombre_completo = ?, documento = ?, 
                        id_cargo = ?, id_facultad = ?, id_dependencia = ?,
                        estado = ? 
                        WHERE id = ?";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    $nombre, $documento, $id_cargo, $id_facultad, $id_dependencia,
                    $estado, $id
                ]);
                $id_empleado = $id;
            } else {
                // INSERT (columnas normalizadas)
                $sql = "INSERT INTO empleados (nombre_completo, documento, id_cargo, id_facultad, id_dependencia, estado) 
                        VALUES (?, ?, ?, ?, ?, ?)";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    $nombre, $documento, $id_cargo, $id_facultad, $id_dependencia, $estado
                ]);
                $id_empleado = $pdo->lastInsertId();
            }

            // Sincronizar Biométrico (ID Reloj = Documento según lógica de negocio)
            $pdo->prepare("DELETE FROM empleado_relojes WHERE id_empleado = ?")->execute([$id_empleado]);
            $pdo->prepare("INSERT INTO empleado_relojes (id_empleado, id_reloj) VALUES (?, ?)")->execute([$id_empleado, $documento]);

            // Actualizar Turnos Rotativos / Excepciones
            $pdo->prepare("DELETE FROM empleado_horarios WHERE id_empleado = ?")->execute([$id_empleado]);
            if (isset($_POST['rotativo_inicio'])) {
                $stmt_ins_eh = $pdo->prepare("INSERT INTO empleado_horarios (id_empleado, fecha_inicio, fecha_fin, entrada_am, salida_am, entrada_pm, salida_pm) VALUES (?, ?, ?, ?, ?, ?, ?)");
                foreach ($_POST['rotativo_inicio'] as $idx => $f_ini) {
                    $f_fin = $_POST['rotativo_fin'][$idx] ?? '';
                    if (!empty($f_ini) && !empty($f_fin)) {
                        $ent = !empty($_POST['rotativo_entrada'][$idx]) ? $_POST['rotativo_entrada'][$idx] : null;
                        $sal = !empty($_POST['rotativo_salida'][$idx]) ? $_POST['rotativo_salida'][$idx] : null;
                        
                        // Lógica de bloques AM/PM simplificada para persistencia
                        $e_am = $s_am = $e_pm = $s_pm = null;
                        if ($ent) {
                            $hora = (int)explode(':', $ent)[0];
                            if ($hora < 12) { $e_am = $ent; $s_am = $sal; } else { $e_pm = $ent; $s_pm = $sal; }
                        }
                        $stmt_ins_eh->execute([$id_empleado, $f_ini, $f_fin, $e_am, $s_am, $e_pm, $s_pm]);
                    }
                }
            }

            $pdo->commit();
            
            if ($is_new) {
                echo "<script>window.location.href='empleado_form.php?id=$id_empleado&success=1';</script>";
                exit;
            } else {
                $success = "El expediente ha sido actualizado correctamente.";
                // Recargar datos
                $stmt = $pdo->prepare("SELECT e.*, h.nombre as horario_nombre FROM empleados e LEFT JOIN horarios h ON e.id_horario = h.id WHERE e.id = ?");
                $stmt->execute([$id_empleado]);
                $empleado = $stmt->fetch();
            }
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = "Error al guardar: " . $e->getMessage();
        }
    }
}

if (isset($_GET['success'])) $success = "Colaborador registrado exitosamente.";
?>

<style>
    .profile-card { background: #fff; border-radius: 15px; box-shadow: var(--shadow-lg); overflow: hidden; margin-bottom: 30px; }
    .profile-header { background: var(--azul-fundadores); padding: 40px; color: #fff; display: flex; align-items: center; gap: 30px; position: relative; }
    .profile-avatar { width: 100px; height: 100px; border-radius: 20px; background: rgba(255,255,255,0.1); display: flex; align-items: center; justify-content: center; font-size: 2.5rem; font-weight: 800; border: 3px solid rgba(255,255,255,0.2); }
    .profile-info h2 { margin: 0; font-size: 1.8rem; letter-spacing: -0.5px; }
    .profile-info p { margin: 5px 0 0; opacity: 0.8; font-size: 1rem; }
    
    .form-body { padding: 40px; }
    .section-title { font-size: 1.1rem; color: var(--azul-diversidad); font-weight: 700; border-bottom: 2px solid #f0f2f5; padding-bottom: 10px; margin-bottom: 25px; display: flex; align-items: center; gap: 10px; }
    
    .exception-card { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 20px; margin-bottom: 15px; position: relative; transition: all 0.3s; }
    .exception-card:hover { border-color: var(--azul-diversidad); background: #fff; box-shadow: var(--shadow-sm); }
    .btn-remove { position: absolute; top: -10px; right: -10px; background: #ef4444; color: #fff; border: none; width: 24px; height: 24px; border-radius: 50%; cursor: pointer; display: flex; align-items: center; justify-content: center; box-shadow: 0 2px 5px rgba(0,0,0,0.2); }
</style>

<div class="profile-card">
    <div class="profile-header">
        <div class="profile-avatar" style="background: <?php echo $empleado ? get_avatar_color($empleado['nombre_completo']) : 'rgba(255,255,255,0.1)'; ?>">
            <?php echo $empleado ? get_initials($empleado['nombre_completo']) : '<i class="fas fa-user-plus"></i>'; ?>
        </div>
        <div class="profile-info">
            <h2><?php echo $empleado ? htmlspecialchars($empleado['nombre_completo']) : 'Nuevo Colaborador'; ?></h2>
            <p><?php echo $empleado ? 'Expediente Digital #' . $empleado['documento'] : 'Registro de nuevo ingreso al sistema'; ?></p>
        </div>
        <div style="margin-left: auto;">
            <a href="empleados.php" class="btn" style="background: rgba(255,255,255,0.1); color: #fff; border: 1px solid rgba(255,255,255,0.3);"><i class="fas fa-arrow-left"></i> Volver</a>
        </div>
    </div>

    <div class="form-body">
        <?php if ($error): ?><div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?php echo $error; ?></div><?php endif; ?>
        <?php if ($success): ?><div class="alert alert-success"><i class="fas fa-check-circle"></i> <?php echo $success; ?></div><?php endif; ?>

        <form method="POST" action="">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(generarTokenCsrf()); ?>">
            <input type="hidden" name="id" value="<?php echo $empleado['id'] ?? 0; ?>">

            <div class="section-title"><i class="fas fa-id-card"></i> Información Básica e Institucional</div>
            <div class="grid-2-cols">
                <div class="form-group">
                    <label>Nombre Completo *</label>
                    <input type="text" name="nombre" class="form-control" required value="<?php echo htmlspecialchars($empleado['nombre_completo'] ?? ''); ?>" <?php echo (!$is_new && !hasRole('super_admin')) ? 'readonly style="background:#f8f9fa;"' : ''; ?>>
                </div>
                <div class="form-group">
                    <label>ID Personal / Documento *</label>
                    <input type="text" name="documento" class="form-control" required value="<?php echo htmlspecialchars($empleado['documento'] ?? ''); ?>" <?php echo (!$is_new && !hasRole('super_admin')) ? 'readonly style="background:#f8f9fa;"' : ''; ?>>
                </div>
            </div>

            <div class="grid-3-cols">
                <div class="form-group">
                    <label>Cargo *</label>
                    <select name="id_cargo" class="form-control" required <?php echo $canEdit ? '' : 'disabled'; ?>>
                        <option value="">-- Seleccionar --</option>
                        <?php foreach ($cargos as $c): ?>
                            <option value="<?php echo $c['id']; ?>" <?php echo (($empleado['id_cargo'] ?? 0) == $c['id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($c['nombre']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Facultad</label>
                    <select name="id_facultad" class="form-control" <?php echo $canEdit ? '' : 'disabled'; ?>>
                        <option value="">-- No aplica --</option>
                        <?php foreach ($facultades as $f): ?>
                            <option value="<?php echo $f['id']; ?>" <?php echo (($empleado['id_facultad'] ?? 0) == $f['id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($f['nombre']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Dependencia</label>
                    <select name="id_dependencia" class="form-control" <?php echo $canEdit ? '' : 'disabled'; ?>>
                        <option value="">-- No aplica --</option>
                        <?php foreach ($dependencias as $d): ?>
                            <option value="<?php echo $d['id']; ?>" <?php echo (($empleado['id_dependencia'] ?? 0) == $d['id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($d['nombre']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="grid-2-cols" style="margin-top: 10px;">
                <div class="form-group">
                    <label>Estado del Colaborador</label>
                    <select name="estado" class="form-control" <?php echo $canEdit ? '' : 'disabled'; ?>>
                        <option value="activo" <?php echo (($empleado['estado'] ?? 'activo') == 'activo') ? 'selected' : ''; ?>>ACTIVO - Vigente en Nómina</option>
                        <option value="inactivo" <?php echo (($empleado['estado'] ?? '') == 'inactivo') ? 'selected' : ''; ?>>INACTIVO - Retirado / Suspendido</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Horario Base (Sincronizado)</label>
                    <div style="padding: 10px; background: #eef2f7; border-radius: 8px; font-weight: 700; color: var(--azul-fundadores);">
                        <i class="fas fa-clock"></i> <?php echo htmlspecialchars($empleado['horario_nombre'] ?? 'Sin asignar por sistema'); ?>
                    </div>
                </div>
            </div>

            <div class="section-title" style="margin-top: 30px;"><i class="fas fa-calendar-alt"></i> Excepciones de Turno y Horarios Rotativos</div>
            <p style="font-size: 0.85rem; color: #666; margin-bottom: 20px;">Utilice esta sección para definir horarios específicos que prevalecen sobre el horario base durante un rango de fechas.</p>
            
            <div id="rotativos-container">
                <?php if (!empty($historial_horarios)): ?>
                    <?php foreach ($historial_horarios as $eh): ?>
                        <div class="exception-card">
                            <?php if ($canEdit): ?><button type="button" class="btn-remove" onclick="this.parentElement.remove()"><i class="fas fa-times"></i></button><?php endif; ?>
                            <div class="grid-4-cols">
                                <div class="form-group" style="margin:0;"><label style="font-size: 0.75rem;">Desde</label><input type="date" name="rotativo_inicio[]" class="form-control" value="<?php echo $eh['fecha_inicio']; ?>" <?php echo $canEdit ? '' : 'readonly'; ?>></div>
                                <div class="form-group" style="margin:0;"><label style="font-size: 0.75rem;">Hasta</label><input type="date" name="rotativo_fin[]" class="form-control" value="<?php echo $eh['fecha_fin']; ?>" <?php echo $canEdit ? '' : 'readonly'; ?>></div>
                                <div class="form-group" style="margin:0;"><label style="font-size: 0.75rem;">Entrada</label><input type="time" name="rotativo_entrada[]" class="form-control" value="<?php echo !empty($eh['entrada_am']) ? substr($eh['entrada_am'], 0, 5) : substr($eh['entrada_pm'] ?? '00:00', 0, 5); ?>" <?php echo $canEdit ? '' : 'readonly'; ?>></div>
                                <div class="form-group" style="margin:0;"><label style="font-size: 0.75rem;">Salida</label><input type="time" name="rotativo_salida[]" class="form-control" value="<?php echo !empty($eh['salida_am']) ? substr($eh['salida_am'], 0, 5) : substr($eh['salida_pm'] ?? '00:00', 0, 5); ?>" <?php echo $canEdit ? '' : 'readonly'; ?>></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <?php if ($canEdit): ?>
                <button type="button" class="btn" onclick="addRotativoRow()" style="background: #e2e8f0; color: var(--azul-fundadores); font-weight: 700; margin-bottom: 30px;">
                    <i class="fas fa-plus"></i> Añadir Excepción de Horario
                </button>
            <?php endif; ?>

            <?php if ($canEdit): ?>
                <div style="border-top: 1px solid #eee; padding-top: 30px; text-align: right;">
                    <button type="submit" class="btn btn-primary" style="padding: 12px 40px; border-radius: 50px; box-shadow: 0 4px 15px rgba(0, 172, 201, 0.3);">
                        <i class="fas fa-save"></i> Guardar Cambios en Expediente
                    </button>
                </div>
            <?php endif; ?>
        </form>
    </div>
</div>

<script>
function addRotativoRow() {
    const container = document.getElementById('rotativos-container');
    const div = document.createElement('div');
    div.className = 'exception-card';
    div.innerHTML = `
        <button type="button" class="btn-remove" onclick="this.parentElement.remove()"><i class="fas fa-times"></i></button>
        <div class="grid-4-cols">
            <div class="form-group" style="margin:0;"><label style="font-size: 0.75rem;">Desde</label><input type="date" name="rotativo_inicio[]" class="form-control" required></div>
            <div class="form-group" style="margin:0;"><label style="font-size: 0.75rem;">Hasta</label><input type="date" name="rotativo_fin[]" class="form-control" required></div>
            <div class="form-group" style="margin:0;"><label style="font-size: 0.75rem;">Entrada</label><input type="time" name="rotativo_entrada[]" class="form-control" required></div>
            <div class="form-group" style="margin:0;"><label style="font-size: 0.75rem;">Salida</label><input type="time" name="rotativo_salida[]" class="form-control" required></div>
        </div>
    `;
    container.appendChild(div);
}

console.log("%c Desarrollado por Keiner Daniel Bautista Angarita para la Universidad Cooperativa de Colombia sede Bucaramanga 2026", "background: #222; color: #7e01bcff; font-size: 20px; font-weight: bold;");
</script>

<?php include 'includes/footer.php';
