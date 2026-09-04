<?php
/**
 * @project     SICA - Sistema Integrado de Control de Asistencia
 * @author      Keiner Daniel Bautista Angarita
 * @version     1.0.0
 * @description Módulo del sistema SICA
 * @license     UCC - Universidad Cooperativa de Colombia sede Bucaramanga
 * @year        2026
 */

/**
 * SICA - Procesador CLI Robusto
 * Sincronizado con la lógica de detección dinámica de carga_masiva.php
 */
require_once 'config/db.php';
require_once 'lib/SimpleXLSX.php';
require_once 'includes/attendance_rules.php';
require_once 'includes/helpers.php';

if (php_sapi_name() === 'cli') {
    // Invocado por cron/consola: no hay sesión HTTP que validar, se confía en el acceso al servidor.
    function restrictTo($roles) {}
} else {
    // Si alguien lo visita por navegador (en vez de ejecutarlo por consola), sí exige sesión de super_admin.
    require_once 'includes/auth.php';
    restrictTo('super_admin');
}

// --- Funciones de Utilidad (Sincronizadas con carga_masiva.php) ---

function normalizarFecha($f) {
    if (empty($f)) return null;
    $f = trim($f);
    $f = str_replace(['/', '.'], '-', $f);
    if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $f, $m)) return $f;
    if (preg_match('/^(\d{2})-(\d{2})-(\d{4})$/', $f, $m)) return "{$m[3]}-{$m[2]}-{$m[1]}";
    return null;
}

function cleanTime($t) {
    if (empty($t)) return null;
    $t = trim($t);
    $t = str_replace('1970-01-01 ', '', $t);
    $timestamp = strtotime($t);
    return $timestamp ? date('H:i:s', $timestamp) : null;
}

function isBadName($name) {
    $bad = ['ID de persona', 'Nombre', 'Estado de asistencia', 'Fecha/Hora', 'Departamento'];
    foreach($bad as $b) if (stripos($name, $b) !== false) return true;
    return false;
}

function esFilaReconocida($data) {
    $txt = implode(' ', array_filter($data));
    if (stripos($txt, 'Universidad Cooperativa') !== false) return false;
    // Buscar patrones de fecha y estado
    $tiene_fecha = false;
    $tiene_estado = false;
    foreach($data as $val) {
        if (preg_match('/\d{2}[\/\-]\d{2}[\/\-]\d{4}/', $val)) $tiene_fecha = true;
        if (stripos($val, 'Entrada') !== false || stripos($val, 'Salida') !== false || stripos($val, 'Registro de') !== false) $tiene_estado = true;
    }
    return $tiene_fecha && $tiene_estado;
}

function guardarBaseAsistencia($pdo, $documento, $nombre_excel, $cargo_excel, $fecha, $e1, $s1, $e2, $s2) {
    try {
        $empleado = buscarEmpleadoPorIdONombre($pdo, $documento, $nombre_excel);

        if (!$empleado) {
            if (!empty($nombre_excel) && !isBadName($nombre_excel)) {
                    $nombre_fmt = mb_convert_case(trim($nombre_excel), MB_CASE_TITLE, "UTF-8");
                    // Resolver id_cargo a partir del nombre de cargo proporcionado en el Excel
                    $id_cargo = null;
                    if (!empty($cargo_excel)) {
                        $stmtC = $pdo->prepare("SELECT id FROM cargos WHERE nombre = ?");
                        $stmtC->execute([$cargo_excel]);
                        $id_cargo = $stmtC->fetchColumn();
                        if (!$id_cargo) {
                            $stmtInsC = $pdo->prepare("INSERT INTO cargos (nombre) VALUES (?) RETURNING id");
                            $stmtInsC->execute([$cargo_excel]);
                            $id_cargo = $stmtInsC->fetchColumn();
                        }
                    }
                    $stmtIns = $pdo->prepare("INSERT INTO empleados (documento, nombre_completo, id_cargo, estado) VALUES (?, ?, ?, 'activo') ON CONFLICT (documento) DO UPDATE SET nombre_completo = EXCLUDED.nombre_completo RETURNING id");
                    $stmtIns->execute([$documento, $nombre_fmt, $id_cargo]);
                    $id_empleado = $stmtIns->fetchColumn();
                    $stmtRel = $pdo->prepare("INSERT INTO empleado_relojes (id_empleado, id_reloj) SELECT ?, ? WHERE NOT EXISTS (SELECT 1 FROM empleado_relojes WHERE id_reloj = ?)");
                    $stmtRel->execute([$id_empleado, $documento, $documento]);
                } else return false;
        } else $id_empleado = $empleado['id'];

        $stmtEH = $pdo->prepare("SELECT h.nombre, COALESCE(eh_h.entrada_am, h.entrada_am) as entrada_am, COALESCE(eh_h.salida_am, h.salida_am) as salida_am, COALESCE(eh_h.entrada_pm, h.entrada_pm) as entrada_pm, COALESCE(eh_h.salida_pm, h.salida_pm) as salida_pm FROM horarios h JOIN empleados e ON h.id = e.id_horario LEFT JOIN empleado_horarios eh ON e.id = eh.id_empleado AND ? BETWEEN eh.fecha_inicio AND eh.fecha_fin LEFT JOIN horarios eh_h ON eh.id_horario = eh_h.id WHERE e.id = ?");
        $stmtEH->execute([$fecha, $id_empleado]);
        $horario = $stmtEH->fetch();

        $es_tarde_am = 0; $es_tarde_pm = 0;
        $min_tarde_am = 0; $min_tarde_pm = 0;
        $t_hora_e1 = $t_hora_s1 = $t_hora_e2 = $t_hora_s2 = null;

        if ($horario) {
            $t_hora_e1 = $horario['entrada_am']; $t_hora_s1 = $horario['salida_am'];
            $t_hora_e2 = $horario['entrada_pm']; $t_hora_s2 = $horario['salida_pm'];
            
            $lateResult = attendance_late_result($pdo, (int)$id_empleado, $fecha, $e1, $e2, $t_hora_e1, $t_hora_e2);
            $es_tarde_am = $lateResult['es_tarde'];
            $es_tarde_pm = $lateResult['es_tarde_pm'];
            $min_tarde_am = $lateResult['minutos_tarde_am'];
            $min_tarde_pm = $lateResult['minutos_tarde_pm'];
        }

        $sql = "INSERT INTO asistencia (id_empleado, fecha, hora_e1, hora_s1, hora_e2, hora_s2, es_tarde, es_tarde_pm, origen_entrada, t_hora_e1, t_hora_s1, t_hora_e2, t_hora_s2, minutos_tarde_am, minutos_tarde_pm) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'CLI', ?, ?, ?, ?, ?, ?)
                ON CONFLICT (id_empleado, fecha) DO UPDATE SET 
                hora_e1 = COALESCE(EXCLUDED.hora_e1, asistencia.hora_e1), hora_s1 = COALESCE(EXCLUDED.hora_s1, asistencia.hora_s1), 
                hora_e2 = COALESCE(EXCLUDED.hora_e2, asistencia.hora_e2), hora_s2 = COALESCE(EXCLUDED.hora_s2, asistencia.hora_s2),
                es_tarde = EXCLUDED.es_tarde, es_tarde_pm = EXCLUDED.es_tarde_pm,
                minutos_tarde_am = EXCLUDED.minutos_tarde_am, minutos_tarde_pm = EXCLUDED.minutos_tarde_pm,
                t_hora_e1 = EXCLUDED.t_hora_e1, t_hora_s1 = EXCLUDED.t_hora_s1, t_hora_e2 = EXCLUDED.t_hora_e2, t_hora_s2 = EXCLUDED.t_hora_s2";
        $stmtIns = $pdo->prepare($sql);
        return $stmtIns->execute([$id_empleado, $fecha, $e1, $s1, $e2, $s2, $es_tarde_am, $es_tarde_pm, $t_hora_e1, $t_hora_s1, $t_hora_e2, $t_hora_s2, $min_tarde_am, $min_tarde_pm]);
    } catch (Exception $e) { return false; }
}

// --- Procesamiento Principal ---

if ($argc < 2) die("Uso: php process_cli.php <ruta_archivo>\n");
$target_file = $argv[1];

if ($xlsx = \Shuchkin\SimpleXLSX::parse($target_file)) {
    $eventos_buffer = [];
    foreach ($xlsx->rows() as $data) {
        if (!esFilaReconocida($data)) continue;
        
        $documento = trim($data[0] ?? '');
        if (strpos($documento, "'") === 0) $documento = substr($documento, 1);
        
        $nombre = ''; $fecha_raw = ''; $estado = '';
        $skip_row = false;
        foreach($data as $val) {
            if (esDispositivoIgnorado(trim(strval($val)))) {
                $skip_row = true;
                break;
            }
            if (preg_match('/\d{2}[\/\-]\d{2}[\/\-]\d{4}/', $val)) $fecha_raw = $val;
            if (stripos($val, 'Entrada') !== false || stripos($val, 'Salida') !== false || stripos($val, 'Registro de') !== false) $estado = $val;
        }

        if ($skip_row) {
            continue;
        }
        $nombre = trim($data[1] ?? '');

        if ($documento && $fecha_raw) {
            $fecha = normalizarFecha(substr($fecha_raw, 0, 10));
            $hora = cleanTime(substr($fecha_raw, 11));
            $key = "{$fecha}_{$documento}";
            if (!isset($eventos_buffer[$key])) $eventos_buffer[$key] = ['documento' => $documento, 'nombre' => $nombre, 'fecha' => $fecha, 'eventos' => []];
            $eventos_buffer[$key]['eventos'][] = ['hora' => $hora, 'estado' => $estado];
        }
    }

    $procesados = 0;
    foreach ($eventos_buffer as $agrupado) {
        $e1 = $s1 = $e2 = $s2 = null;
        usort($agrupado['eventos'], function($a, $b) { return strcmp($a['hora'], $b['hora']); });
        foreach ($agrupado['eventos'] as $ev) {
            $h = $ev['hora']; $es_e = (stripos($ev['estado'], 'Entrada') !== false);
            if ($es_e) { if (!$e1) $e1 = $h; else $e2 = $h; }
            else { if (!$s1 && $e1 && $h > $e1) $s1 = $h; elseif (!$s2) $s2 = $h; }
        }
        if (guardarBaseAsistencia($pdo, $agrupado['documento'], $agrupado['nombre'], 'Administrativo', $agrupado['fecha'], $e1, $s1, $e2, $s2)) $procesados++;
    }
    echo "Finalizado. Registros procesados: $procesados\n";
} else echo "Error al abrir el archivo.\n";
