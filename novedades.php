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
 * @description Gestión de novedades (Permisos, Incapacidades, Turnos Especiales).
 * @license     UCC - Universidad Cooperativa de Colombia sede Bucaramanga
 * @year        2026
 */

require_once 'config/db.php';
require_once 'includes/helpers.php';
include 'includes/header.php';

// Restringir acceso
restrictTo(['super_admin', 'admin', 'rrhh']);
$canManageNovedades = hasRole('rrhh');

$error = '';
$success = '';

if (isset($_GET['msg']) && $_GET['msg'] === 'anulado_ok') {
    $success = 'Novedad anulada correctamente.';
} elseif (isset($_GET['msg']) && $_GET['msg'] === 'aprobado_ok') {
    $success = 'Novedad aprobada y activada correctamente.';
}

/**
 * Valida si un rango horario es apto para recargo nocturno (19:00 - 06:00)
 */
function es_rango_nocturno_valido($horaInicio, $horaFin) {
    if (!$horaInicio || !$horaFin) return false;
    $tIni = strtotime($horaInicio);
    $tFin = strtotime($horaFin);
    
    if ($tIni === false || $tFin === false) return false;

    $mIni = (int)date('H', $tIni) * 60 + (int)date('i', $tIni);
    $mFin = (int)date('H', $tFin) * 60 + (int)date('i', $tFin);

    // Permitimos si el inicio o el fin están en el rango nocturno, o si cruza la medianoche
    $esIniNocturno = ($mIni >= 1140 || $mIni <= 360);
    $esFinNocturno = ($mFin >= 1140 || $mFin <= 360);
    return $esIniNocturno || $esFinNocturno;
}

// Procesar Registro/Edición
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validarTokenCsrf();
    if (!$canManageNovedades) {
        $error = 'Privilegios insuficientes para modificar novedades.';
    } else {
        $idNovedad = clean_int($_POST['id_novedad'] ?? 0);
        $idEmpleado = clean_int($_POST['id_empleado'] ?? 0);
        $idTipo = clean_int($_POST['id_tipo_novedad'] ?? 0);
        $idHorarioAsignado = !empty($_POST['id_horario_asignado']) ? clean_int($_POST['id_horario_asignado']) : null;
        $fechaInicio = clean_input($_POST['fecha_inicio'] ?? '');
        $fechaFin = clean_input($_POST['fecha_fin'] ?? '');
        $horaInicio = !empty($_POST['hora_inicio']) ? clean_input($_POST['hora_inicio']) : null;
        $horaFin = !empty($_POST['hora_fin']) ? clean_input($_POST['hora_fin']) : null;
        $observacion = clean_input($_POST['observacion'] ?? '');

        if (!$idEmpleado || !$idTipo || !$fechaInicio || !$fechaFin || empty($observacion)) {
            $error = 'Empleado, tipo, rango de fechas y justificación son obligatorios.';
        } elseif ($fechaFin < $fechaInicio) {
            $error = 'Rango de fechas inválido.';
        } else {
            // Validaciones de negocio
            $stmtTipo = $pdo->prepare("SELECT codigo FROM tipos_novedad WHERE id = ?");
            $stmtTipo->execute([$idTipo]);
            $codigoTipo = $stmtTipo->fetchColumn();

            if ($codigoTipo === 'recargo_dominical') {
                $cursor = strtotime($fechaInicio);
                $fin = strtotime($fechaFin);
                while ($cursor <= $fin) {
                    if ((int)date('N', $cursor) !== 7) {
                        $error = 'El recargo dominical solo aplica para días domingos.';
                        break;
                    }
                    $cursor = strtotime('+1 day', $cursor);
                }
            } elseif ($codigoTipo === 'recargo_nocturno' && !es_rango_nocturno_valido($horaInicio, $horaFin)) {
                $error = 'Rango nocturno fuera del horario legal (07:00 PM - 06:00 AM).';
            }
        }

        if (!$error) {
            try {
                if ($idNovedad > 0) {
                    $sql = "UPDATE novedades SET id_empleado = ?, id_tipo_novedad = ?, id_horario_asignado = ?, fecha_inicio = ?, fecha_fin = ?, hora_inicio = ?, hora_fin = ?, observacion = ? WHERE id = ?";
                    $pdo->prepare($sql)->execute([$idEmpleado, $idTipo, $idHorarioAsignado, $fechaInicio, $fechaFin, $horaInicio, $horaFin, $observacion, $idNovedad]);
                    $success = 'Novedad actualizada.';
                } else {
                    $sql = "INSERT INTO novedades (id_empleado, id_tipo_novedad, id_horario_asignado, fecha_inicio, fecha_fin, hora_inicio, hora_fin, observacion, estado, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pendiente', ?)";
                    $pdo->prepare($sql)->execute([$idEmpleado, $idTipo, $idHorarioAsignado, $fechaInicio, $fechaFin, $horaInicio, $horaFin, $observacion, $_SESSION['user_id'] ?? null]);
                    $success = 'Novedad registrada en estado pendiente de aprobación.';
                }
            } catch (PDOException $e) {
                $error = 'Error de DB: ' . $e->getMessage();
            }
        }
    }
}

// Procesar Anulación
if (isset($_POST['anular']) && $canManageNovedades) {
    $id = clean_int($_POST['anular']);
    $razon = clean_input($_POST['razon'] ?? '');
    if ($id > 0 && !empty($razon)) {
        try {
            $fechaAnulacion = date('d/m/Y h:i A');
            $nuevaObs = "ANULADO ($fechaAnulacion): $razon.";
            $stmt = $pdo->prepare("UPDATE novedades SET estado = 'anulado', observacion = ? WHERE id = ? AND estado = 'activo'");
            $stmt->execute([$nuevaObs, $id]);
            if ($stmt->rowCount() > 0) {
                header("Location: novedades.php?msg=anulado_ok");
                exit;
            }
        } catch (PDOException $e) { $error = 'Error al anular.'; }
    }
}

// Procesar Aprobación
if (isset($_POST['aprobar']) && $canManageNovedades) {
    $id = clean_int($_POST['aprobar']);
    if ($id > 0) {
        try {
            $stmt = $pdo->prepare("UPDATE novedades SET estado = 'activo' WHERE id = ? AND estado = 'pendiente'");
            $stmt->execute([$id]);
            if ($stmt->rowCount() > 0) {
                header("Location: novedades.php?msg=aprobado_ok");
                exit;
            }
        } catch (PDOException $e) { $error = 'Error al aprobar.'; }
    }
}

// Cargar Datos
$empleados = $pdo->query("SELECT id, nombre_completo FROM empleados WHERE estado = 'activo' ORDER BY nombre_completo")->fetchAll();
$tipos = $pdo->query("SELECT id, nombre, codigo, categoria FROM tipos_novedad ORDER BY categoria, nombre")->fetchAll();
$horarios = $pdo->query("SELECT id, nombre FROM horarios ORDER BY nombre")->fetchAll();

// Filtro de fechas (opcional)
$fechaInicio = clean_input($_GET['fecha_inicio'] ?? date('Y-m-01'));
$fechaFin = clean_input($_GET['fecha_fin'] ?? date('Y-m-d'));

// Mostrar todas las novedades sin importar estado (activas, pendientes, anuladas)
$stmtNov = $pdo->prepare("
    SELECT n.*, e.nombre_completo, tn.nombre AS tipo_novedad, tn.codigo, h.nombre AS nombre_horario
    FROM novedades n
    JOIN empleados e ON e.id = n.id_empleado
    JOIN tipos_novedad tn ON tn.id = n.id_tipo_novedad
    LEFT JOIN horarios h ON h.id = n.id_horario_asignado
    WHERE n.fecha_inicio <= ?
      AND n.fecha_fin >= ?
    ORDER BY n.estado DESC, n.fecha_inicio DESC, n.created_at DESC LIMIT 500
");
$stmtNov->execute([$fechaFin, $fechaInicio]);
$novedades = $stmtNov->fetchAll();

// Estadísticas del día para el Dashboard
$stats = [
    'total' => 0,
    'activas' => 0,
    'pendientes' => 0,
    'anuladas' => 0,
    'incapacidades' => 0,
    'permisos' => 0,
    'otros' => 0
];

foreach ($novedades as $n) {
    $stats['total']++;
    
    // Conteo por estado
    if ($n['estado'] === 'activo') {
        $stats['activas']++;
    } elseif ($n['estado'] === 'pendiente') {
        $stats['pendientes']++;
    } elseif ($n['estado'] === 'anulado') {
        $stats['anuladas']++;
    }
    
    // Categorización por tipo (solo para las activas)
    if ($n['estado'] === 'activo') {
        $cod = strtolower($n['codigo']);
        
        if (str_contains($cod, 'incapacidad')) {
            $stats['incapacidades']++;
        } elseif (
            str_contains($cod, 'permiso') || 
            str_contains($cod, 'licencia') || 
            str_contains($cod, 'cita') || 
            str_contains($cod, 'calamidad') || 
            str_contains($cod, 'dia_familia') || 
            str_contains($cod, 'bicicleta') || 
            str_contains($cod, 'escolar')
        ) {
            $stats['permisos']++;
        } else {
            $stats['otros']++;
        }
    }
}

/**
 * Retorna el icono FontAwesome según el código de la novedad
 */
function get_novedad_icon($codigo) {
    $codigo = strtolower($codigo);
    // Licencias y Permisos Legales
    if (str_contains($codigo, 'luto')) return 'fa-monument';
    if (str_contains($codigo, 'matrimonio')) return 'fa-ring';
    if (str_contains($codigo, 'familia')) return 'fa-users';
    if (str_contains($codigo, 'votacion')) return 'fa-vote-yea';
    if (str_contains($codigo, 'calamidad')) return 'fa-house-damage';
    
    // Salud
    if (str_contains($codigo, 'cita_medica')) return 'fa-user-md';
    if (str_contains($codigo, 'bicicleta')) return 'fa-bicycle';
    if (str_contains($codigo, 'escolar')) return 'fa-school';
    
    // Protección Social
    if (str_contains($codigo, 'incapacidad')) return 'fa-briefcase-medical';
    if (str_contains($codigo, 'maternidad')) return 'fa-baby';
    if (str_contains($codigo, 'paternidad')) return 'fa-baby-carriage';
    
    // Otros
    if (str_contains($codigo, 'permiso_no_remunerado')) return 'fa-user-clock';
    if (str_contains($codigo, 'vacaciones')) return 'fa-umbrella-beach';
    if (str_contains($codigo, 'turno')) return 'fa-calendar-check';
    if (str_contains($codigo, 'recargo')) return 'fa-moon';
    
    return 'fa-info-circle';
}
?>

<div style="margin-bottom: 30px;">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;">
        <div>
            <h2 style="color: var(--azul-fundadores); margin:0; display:flex; align-items:center; gap:10px;">
                <i class="fas fa-calendar-alt" style="color: var(--azul-diversidad);"></i>
                Gestión de Novedades y Eventos
            </h2>
            <p style="margin:5px 0 0 0; color:var(--gris-institucional); font-size:0.9rem;">
                Seguimiento institucional de ausentismos y cambios de turno.
            </p>
        </div>
        <div style="display:flex; gap:12px;">
            <?php if ($canManageNovedades): ?>
                <button onclick="toggleForm()" class="btn btn-primary" id="btn-toggle-main">
                    <i class="fas fa-plus-circle" style="margin-right:8px;"></i> Nueva Novedad
                </button>
            <?php endif; ?>
            <a href="exportar_novedades.php" class="btn btn-secondary">
                <i class="fas fa-file-excel" style="margin-right:8px;"></i> Exportar
            </a>
        </div>
    </div>

    <!-- Dashboard de Resumen -->
    <div class="summary-cards">
        <div class="summary-card">
            <i class="fas fa-list"></i>
            <div class="summary-card-content">
                <h4>Total Novedades</h4>
                <div class="value"><?php echo $stats['total']; ?></div>
            </div>
        </div>
        <div class="summary-card card-green">
            <i class="fas fa-check-circle"></i>
            <div class="summary-card-content">
                <h4>Activas</h4>
                <div class="value"><?php echo $stats['activas']; ?></div>
            </div>
        </div>
        <div class="summary-card card-yellow">
            <i class="fas fa-clock"></i>
            <div class="summary-card-content">
                <h4>Pendientes</h4>
                <div class="value"><?php echo $stats['pendientes']; ?></div>
            </div>
        </div>
        <div class="summary-card card-blue">
            <i class="fas fa-times-circle"></i>
            <div class="summary-card-content">
                <h4>Anuladas</h4>
                <div class="value"><?php echo $stats['anuladas']; ?></div>
            </div>
        </div>
    </div>

    <?php if ($error): ?><div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?></div><?php endif; ?>
    <?php if ($success): ?><div class="alert alert-success"><i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success); ?></div><?php endif; ?>
</div>

    <?php if ($canManageNovedades): ?>
        <div id="form-novedad" style="display: <?php echo ($error || $success) ? 'block' : 'none'; ?>; background: #fff; border: 1px solid #e0e0e0; padding: 30px; border-radius: var(--radius-md); margin-bottom: 35px; box-shadow: var(--shadow-md);">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:25px; border-bottom: 2px solid #f0f0f0; padding-bottom:15px;">
                <h3 id="form-title" style="margin: 0; color: var(--azul-fundadores); display:flex; align-items:center; gap:10px;">
                    <i class="fas fa-edit" style="color: var(--azul-diversidad);"></i>
                    Registrar Evento / Novedad
                </h3>
                <button type="button" onclick="resetForm()" style="background:none; border:none; cursor:pointer; color:var(--gris-institucional); font-size:1.2rem;"><i class="fas fa-times"></i></button>
            </div>
            
            <form method="POST" id="main-form">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(generarTokenCsrf()); ?>">
                <input type="hidden" name="id_novedad" id="id_novedad" value="0">
                
                <div class="grid-2-cols">
                    <div class="form-group">
                        <label><i class="fas fa-user-tie"></i> Colaborador *</label>
                        <input list="empleados_list" name="id_empleado_search" id="id_empleado_search" class="form-control" placeholder="Buscar por nombre..." onchange="syncEmpleadoId()">
                        <input type="hidden" name="id_empleado" id="id_empleado_hidden" required>
                        <datalist id="empleados_list">
                            <?php foreach ($empleados as $emp): ?>
                                <option value="<?php echo htmlspecialchars($emp['nombre_completo']); ?>" data-id="<?php echo $emp['id']; ?>">
                            <?php endforeach; ?>
                        </datalist>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-tag"></i> Tipo de Novedad *</label>
                        <select name="id_tipo_novedad" id="id_tipo_novedad" class="form-control" required onchange="toggleHorarioField()">
                            <option value="">-- Seleccionar --</option>
                            <?php 
                            $currentCat = '';
                            foreach ($tipos as $tipo): 
                                if ($currentCat !== $tipo['categoria']):
                                    if ($currentCat !== '') echo '</optgroup>';
                                    $currentCat = $tipo['categoria'];
                                    echo '<optgroup label="' . htmlspecialchars($currentCat ?: 'Sin Categoría') . '">';
                                endif;
                            ?>
                                <option value="<?php echo $tipo['id']; ?>" data-codigo="<?php echo $tipo['codigo']; ?>"><?php echo htmlspecialchars($tipo['nombre']); ?></option>
                            <?php endforeach; ?>
                            <?php if ($currentCat !== '') echo '</optgroup>'; ?>
                        </select>
                    </div>
                </div>

                <div class="form-group" id="row_horario" style="display:none; background: rgba(0, 172, 201, 0.05); padding: 20px; border-radius: var(--radius-sm); border: 1px dashed var(--azul-diversidad);">
                    <label style="color:var(--azul-fundadores);"><i class="fas fa-clock"></i> Nuevo Turno a Asignar *</label>
                    <select name="id_horario_asignado" id="id_horario_asignado" class="form-control">
                        <option value="">-- Seleccionar Turno --</option>
                        <?php foreach ($horarios as $h): ?>
                            <option value="<?php echo $h['id']; ?>"><?php echo htmlspecialchars($h['nombre']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="grid-2-cols" style="margin-top: 15px;">
                    <div class="form-group">
                        <label><i class="fas fa-calendar-day"></i> Fecha Inicio *</label>
                        <input type="date" name="fecha_inicio" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-calendar-check"></i> Fecha Fin *</label>
                        <input type="date" name="fecha_fin" class="form-control" required>
                    </div>
                </div>

                <div class="grid-2-cols">
                    <div class="form-group">
                        <label><i class="fas fa-hourglass-start"></i> Hora Inicio (Opcional)</label>
                        <input type="time" name="hora_inicio" class="form-control">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-hourglass-end"></i> Hora Fin (Opcional)</label>
                        <input type="time" name="hora_fin" class="form-control">
                    </div>
                </div>

                <div class="form-group">
                    <label><i class="fas fa-comment-alt"></i> Justificación / Observaciones</label>
                    <textarea name="observacion" class="form-control" rows="3" placeholder="Detalle el motivo o información relevante..." required></textarea>
                </div>

                <div style="display:flex; gap:12px; justify-content: flex-end; margin-top: 10px;">
                    <button type="button" class="btn btn-secondary" onclick="resetForm()" id="btn-cancel">
                        Cancelar
                    </button>
                    <button type="submit" class="btn btn-primary" id="btn-submit" style="min-width: 150px;">
                        <i class="fas fa-save" style="margin-right:8px;"></i> Guardar
                    </button>
                </div>
            </form>
        </div>
    <?php endif; ?>

    <div style="margin-bottom: 25px; padding: 15px; background: #f5f5f5; border-radius: 10px;">
        <form method="GET" style="display:flex; gap: 15px; align-items: flex-end; flex-wrap: wrap;">
            <div class="form-group" style="margin:0;">
                <label style="font-weight: bold; color: var(--azul-fundadores);">Desde:</label>
                <input type="date" name="fecha_inicio" class="form-control" value="<?php echo htmlspecialchars($fechaInicio); ?>" required>
            </div>
            <div class="form-group" style="margin:0;">
                <label style="font-weight: bold; color: var(--azul-fundadores);">Hasta:</label>
                <input type="date" name="fecha_fin" class="form-control" value="<?php echo htmlspecialchars($fechaFin); ?>" required>
            </div>
            <button type="submit" class="btn btn-primary">Filtrar</button>
            <a href="novedades.php" class="btn btn-secondary">Limpiar</a>
        </form>
    </div>

    <div class="table-responsive" style="border: 1px solid #eee; box-shadow: var(--shadow-sm); border-radius: var(--radius-md);">
        <table style="border-collapse: separate; border-spacing: 0;">
            <thead>
                <tr>
                    <th style="background: #f8fbff; border-bottom: 2px solid var(--azul-diversidad);">Colaborador</th>
                    <th style="background: #f8fbff; border-bottom: 2px solid var(--azul-diversidad);">Tipo Evento</th>
                    <th style="background: #f8fbff; border-bottom: 2px solid var(--azul-diversidad);">Periodo / Turno</th>
                    <th style="background: #f8fbff; border-bottom: 2px solid var(--azul-diversidad);">Estado</th>
                    <th style="background: #f8fbff; border-bottom: 2px solid var(--azul-diversidad);">Observación</th>
                    <th style="background: #f8fbff; border-bottom: 2px solid var(--azul-diversidad); text-align: center;">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($novedades)): ?>
                    <tr><td colspan="6" style="text-align:center; padding: 40px; color: var(--gris-institucional);"><i class="fas fa-folder-open" style="font-size: 2rem; display:block; margin-bottom:10px;"></i> No se encontraron novedades para esta fecha.</td></tr>
                <?php endif; ?>
                <?php foreach ($novedades as $n): ?>
                    <tr style="transition: background 0.2s;">
                        <td>
                            <div style="display:flex; align-items:center; gap:12px;">
                                <div style="width:35px; height:35px; background:rgba(0,172,201,0.1); border-radius:50%; display:flex; align-items:center; justify-content:center; color:var(--azul-diversidad); font-weight:bold;">
                                    <?php echo substr($n['nombre_completo'], 0, 1); ?>
                                </div>
                                <strong><?php echo htmlspecialchars($n['nombre_completo']); ?></strong>
                            </div>
                        </td>
                        <td>
                            <div style="display:flex; align-items:center; gap:8px;">
                                <i class="fas <?php echo get_novedad_icon($n['codigo']); ?>" style="color:var(--gris-institucional); width:20px; text-align:center;"></i>
                                <span class="badge" style="background:#f8f9fa; color:#444; border:1px solid #ddd; font-weight:500;"><?php echo htmlspecialchars($n['tipo_novedad']); ?></span>
                            </div>
                        </td>
                        <td>
                            <div style="font-size:0.9rem;">
                                <i class="far fa-calendar-alt" style="color:var(--azul-diversidad);"></i> 
                                <?php echo date('d M, y', strtotime($n['fecha_inicio'])); ?> 
                                <?php if ($n['fecha_inicio'] !== $n['fecha_fin']): ?>
                                    - <?php echo date('d M, y', strtotime($n['fecha_fin'])); ?>
                                <?php endif; ?>
                            </div>
                            <?php if ($n['nombre_horario']): ?>
                                <div style="margin-top:4px; color:var(--verde-solidario); font-size:0.8rem; font-weight:600;">
                                    <i class="fas fa-clock"></i> <?php echo htmlspecialchars($n['nombre_horario']); ?>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge" style="padding: 6px 12px; font-weight:600; 
                                <?php 
                                    if ($n['estado'] === 'activo') echo 'background:#d4edda; color:#155724; border:1px solid #c3e6cb;';
                                    elseif ($n['estado'] === 'pendiente') echo 'background:#fff3cd; color:#856404; border:1px solid #ffeeba;';
                                    elseif ($n['estado'] === 'anulado') echo 'background:#f8d7da; color:#721c24; border:1px solid #f5c6cb;';
                                ?>">
                                <i class="fas <?php 
                                    if ($n['estado'] === 'activo') echo 'fa-check-circle';
                                    elseif ($n['estado'] === 'pendiente') echo 'fa-hourglass-half';
                                    elseif ($n['estado'] === 'anulado') echo 'fa-times-circle';
                                ?>" style="margin-right:6px;"></i>
                                <?php echo strtoupper($n['estado']); ?>
                            </span>
                        </td>
                        <td>
                            <div style="max-width:350px; white-space:normal; word-wrap:break-word; font-size:0.85rem; color:#666; line-height:1.3;" title="<?php echo htmlspecialchars($n['observacion'] ?? ''); ?>">
                                <?php echo htmlspecialchars($n['observacion'] ?? 'Sin observaciones'); ?>
                            </div>
                        </td>
                        <td style="text-align: center;">
                            <?php if (($n['estado'] === 'activo' || $n['estado'] === 'pendiente') && $canManageNovedades): ?>
                                <div style="display:flex; gap:5px; justify-content: center;">
                                    <button class="btn btn-secondary" style="padding:6px 10px;" onclick='editNovedad(<?php echo json_encode($n); ?>)' data-tooltip="Editar">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <?php if ($n['estado'] === 'pendiente'): ?>
                                        <button class="btn btn-primary" style="padding:6px 10px;" onclick='aprobarNovedad(<?php echo $n['id']; ?>)' data-tooltip="Aprobar">
                                            <i class="fas fa-check"></i>
                                        </button>
                                    <?php endif; ?>
                                    <button class="btn btn-danger" style="padding:6px 10px;" onclick="anularNovedad(<?php echo $n['id']; ?>)" data-tooltip="Anular">
                                        <i class="fas fa-ban"></i>
                                    </button>
                                </div>
                            <?php else: ?>
                                <span style="color:var(--gris-institucional); font-size:0.8rem;">---</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
    function toggleForm() {
        var form = document.getElementById('form-novedad');
        var btnToggle = document.getElementById('btn-toggle-main');
        if (form.style.display === 'none' || form.style.display === '') {
            resetForm();
            form.style.display = 'block';
            form.scrollIntoView({ behavior: 'smooth' });
            if(btnToggle) btnToggle.style.display = 'none';
        } else {
            form.style.display = 'none';
            if(btnToggle) btnToggle.style.display = 'flex';
        }
    }

    function toggleHorarioField() {
        var select = document.getElementById('id_tipo_novedad');
        var selectedOption = select.options[select.selectedIndex];
        var codigo = selectedOption ? selectedOption.getAttribute('data-codigo') : null;
        var rowHorario = document.getElementById('row_horario');
        var selectHorario = document.getElementById('id_horario_asignado');

        if (codigo === 'turno_asignado') {
            rowHorario.style.display = 'block';
            selectHorario.required = true;
        } else {
            rowHorario.style.display = 'none';
            selectHorario.required = false;
        }
    }

    function syncEmpleadoId() {
        const inputSearch = document.getElementById('id_empleado_search');
        const hiddenInput = document.getElementById('id_empleado_hidden');
        const datalist = document.getElementById('empleados_list');
        const option = Array.from(datalist.options).find(opt => opt.value === inputSearch.value);
        
        if (option) {
            hiddenInput.value = option.getAttribute('data-id');
            inputSearch.style.borderColor = 'var(--verde-solidario)';
        } else {
            hiddenInput.value = '';
            inputSearch.style.borderColor = inputSearch.value ? '#dc3545' : '#e0e0e0';
        }
    }

    function editNovedad(data) {
        document.getElementById('form-novedad').style.display = 'block';
        document.getElementById('form-title').innerHTML = '<i class="fas fa-edit" style="color: var(--azul-diversidad);"></i> Editar Novedad';
        document.getElementById('btn-submit').innerHTML = '<i class="fas fa-save"></i> Actualizar';
        document.getElementById('btn-toggle-main').style.display = 'none';
        
        document.getElementById('id_novedad').value = data.id;
        document.getElementById('id_empleado_hidden').value = data.id_empleado;
        document.getElementById('id_empleado_search').value = data.nombre_completo;
        document.getElementById('id_tipo_novedad').value = data.id_tipo_novedad;
        document.querySelector('[name="fecha_inicio"]').value = data.fecha_inicio;
        document.querySelector('[name="fecha_fin"]').value = data.fecha_fin;
        document.querySelector('[name="hora_inicio"]').value = data.hora_inicio || '';
        document.querySelector('[name="hora_fin"]').value = data.hora_fin || '';
        document.querySelector('[name="observacion"]').value = data.observacion || '';
        
        toggleHorarioField();
        if (data.id_horario_asignado) {
            document.getElementById('id_horario_asignado').value = data.id_horario_asignado;
        }
        
        document.getElementById('form-novedad').scrollIntoView({ behavior: 'smooth' });
    }

    function resetForm() {
        document.getElementById('form-title').innerHTML = '<i class="fas fa-edit" style="color: var(--azul-diversidad);"></i> Registrar Evento / Novedad';
        document.getElementById('btn-submit').innerHTML = '<i class="fas fa-save"></i> Guardar';
        document.getElementById('id_novedad').value = '0';
        document.getElementById('id_empleado_hidden').value = '';
        document.getElementById('id_empleado_search').value = '';
        document.getElementById('id_empleado_search').style.borderColor = '#e0e0e0';
        document.getElementById('main-form').reset();
        toggleHorarioField();
        document.getElementById('form-novedad').style.display = 'none';
        document.getElementById('btn-toggle-main').style.display = 'flex';
    }

    let isProcessing = false;
    async function anularNovedad(id) {
        if (isProcessing) return;

        const razon = await SicaModal.prompt("Anular Novedad", "Indique el motivo institucional de la anulación:", "Escriba aquí el motivo...");
        
        if (razon === null) return; 

        const razonLimpia = razon.trim();
        if (razonLimpia === "") {
            await SicaModal.alert("Error", "Debe proporcionar un motivo para anular la novedad.");
            return;
        }

        const confirmacion = await SicaModal.confirm("Confirmar", "¿Está seguro de anular esta novedad?");

        if (confirmacion) {
            isProcessing = true;
            document.body.style.cursor = 'wait';
            
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = 'novedades.php';
            
            const inputId = document.createElement('input');
            inputId.type = 'hidden';
            inputId.name = 'anular';
            inputId.value = id;
            
            const inputRazon = document.createElement('input');
            inputRazon.type = 'hidden';
            inputRazon.name = 'razon';
            inputRazon.value = razonLimpia;
            
            form.appendChild(inputId);
            form.appendChild(inputRazon);
            document.body.appendChild(form);
            form.submit();
        }
    }

    async function aprobarNovedad(id) {
        if (isProcessing) return;

        const confirmacion = await SicaModal.confirm("Aprobar Novedad", "¿Está seguro de aprobar y activar esta novedad?");

        if (confirmacion) {
            isProcessing = true;
            document.body.style.cursor = 'wait';
            
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = 'novedades.php';
            
            const inputId = document.createElement('input');
            inputId.type = 'hidden';
            inputId.name = 'aprobar';
            inputId.value = id;
            
            form.appendChild(inputId);
            document.body.appendChild(form);
            form.submit();
        }
    }
</script>

<?php include 'includes/footer.php'; ?>