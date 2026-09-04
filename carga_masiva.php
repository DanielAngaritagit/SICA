<?php
require_once 'config/db.php';
global $pdo;
require_once 'includes/attendance_rules.php';
require_once 'includes/helpers.php';
include 'includes/header.php';

// Los errores se registran en el log del servidor, nunca se muestran al usuario en producción.
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

// Restringir acceso
restrictTo(['super_admin', 'admin', 'rrhh']);

// Aumentar límites para archivos grandes (21MB+ Excel)
ini_set('memory_limit', '2048M');
set_time_limit(600);
// auto_detect_line_endings eliminado por obsolescencia en PHP 8.1+

$current_memory = ini_get('memory_limit');
$mensaje = '';
$tipo_mensaje = '';

// Alerta de recursos si la memoria es muy baja
if (preg_match('/^(\d+)(M|G)$/i', $current_memory, $matches)) {
    $val = (int)$matches[1];
    $unit = strtoupper($matches[2]);
    if (($unit == 'M' && $val < 256) && $val != -1) {
        $mensaje = "<strong>Aviso de Sistema:</strong> La memoria disponible ($current_memory) es limitada para archivos grandes. Si el proceso falla, aumente 'memory_limit' en su php.ini.";
        $tipo_mensaje = 'warning';
    }
}
$procesados_total = 0;
$actualizados = 0;
$nuevos = 0;
$nuevos_horarios = 0;
$errores_formato = 0;
$modo_detectado = null; // Se detectará automáticamente
$empleados_creados = []; // Para evitar duplicados en el reporte y la creación
$errores = 0; // Inicializar errores globalmente
$muestreo_filas = []; // Para depuración visual

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['archivo_xlsx'])) {
    validarTokenCsrf();
    $archivo = $_FILES['archivo_xlsx'];

    // Validación de tamaño (50MB)
    if ($archivo['size'] > 50 * 1024 * 1024) {
        $mensaje = "Error: El archivo es demasiado pesado. El límite máximo permitido es de 50 MB.";
        $tipo_mensaje = 'danger';
    }
    elseif ($archivo['error'] == UPLOAD_ERR_OK) {
        $tmp_name = $archivo['tmp_name'];
        $name = $archivo['name'];

        // Validar extensión Y tipo MIME real del contenido (evita subir un
        // ejecutable u otro archivo disfrazado con extensión .xlsx).
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        $mimeReal = (new finfo(FILEINFO_MIME_TYPE))->file($tmp_name);
        $mimesXlsxPermitidos = [
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'application/zip', // el .xlsx es internamente un .zip; algunos sistemas lo detectan así
        ];

        if ($ext !== 'xlsx' || !in_array($mimeReal, $mimesXlsxPermitidos, true)) {
            $mensaje = "Error: El archivo debe ser un Excel (.xlsx) válido.";
            $tipo_mensaje = 'danger';
        }
        else {
            $upload_dir = 'uploads/';
            if (!is_dir($upload_dir)) {
                if (!@mkdir($upload_dir, 0777, true)) {
                    $mensaje = "Error: No se pudo crear la carpeta de destino. Verifique los permisos en: " . realpath('.') . DIRECTORY_SEPARATOR . 'uploads';
                    $tipo_mensaje = 'danger';
                }
            }

            $target_file = $upload_dir . date('Ymd_His_') . preg_replace("/[^a-zA-Z0-9._-]/", "_", basename($name));

            $moved = false;
            if (php_sapi_name() === 'cli' || (isset($GLOBALS['is_cli_simulated']) && $GLOBALS['is_cli_simulated'])) {
                $moved = @copy($tmp_name, $target_file);
            } else {
                $moved = @move_uploaded_file($tmp_name, $target_file);
            }

            if (empty($mensaje) && !$moved) {
                $mensaje = "Error: No se pudo mover el archivo al servidor. Verifique el tamaño máximo de carga y permisos de la carpeta 'uploads/'.";
                $tipo_mensaje = 'danger';
            }

        if (!empty($mensaje)) {
            // mkdir o move fallaron: no intentar procesar un archivo que no llegó a destino.
        }
        else {
            $procesados = 0;
            $errores = 0;

            require_once 'lib/SimpleXLSX.php';
            try {
                if ($xlsx = \Shuchkin\SimpleXLSX::parse($target_file)) {
                    $all_rows = $xlsx->rows();

                    // --- PRE-VALIDACIÓN DE ESTRUCTURA ---
                    $filas_validas = 0;
                    $filas_analizadas = 0;
                    $max_analisis = 50; 
                    $total_filas_leidas = count($all_rows);

                    foreach ($all_rows as $idx => $row) {
                        if ($filas_analizadas >= $max_analisis)
                            break;
                        if (count(array_filter($row)) < 2)
                            continue;

                        $filas_analizadas++;
                        if (count($muestreo_filas) < 3) $muestreo_filas[] = implode(' | ', array_slice($row, 0, 6));

                        if (esFilaReconocida($row)) {
                            $filas_validas++;
                        }
                    }

                    $fila_idx = 0;
                    $eventos_buffer = [];
                    $consecutive_empty_rows = 0;
                    foreach ($all_rows as $data) {
                        $fila_idx++;
                        
                        $is_empty_row = true;
                        foreach ($data as $cell) {
                            if ($cell !== null && trim(strval($cell)) !== '') {
                                $is_empty_row = false;
                                break;
                            }
                        }
                        
                        if ($is_empty_row) {
                            $consecutive_empty_rows++;
                            if ($consecutive_empty_rows >= 10) {
                                break;
                            }
                            continue;
                        }
                        $consecutive_empty_rows = 0;
                        
                        $resultado = procesarFila($data, $fila_idx, $pdo, 'xlsx');

                        if (is_array($resultado) && $resultado['tipo'] === 'evento') {
                            $key = $resultado['fecha'] . '_' . $resultado['documento'];
                            if (!isset($eventos_buffer[$key])) {
                                $eventos_buffer[$key] = [
                                    'documento' => $resultado['documento'],
                                    'nombre' => $resultado['nombre'],
                                    'fecha' => $resultado['fecha'],
                                    'eventos' => []
                                ];
                            }
                            $eventos_buffer[$key]['eventos'][] = [
                                'hora' => $resultado['hora'],
                                'estado' => $resultado['estado']
                            ];
                        }
                        elseif (is_array($resultado) && $resultado['tipo'] === 'ignorado') {
                            // Ignorar filas de dispositivos que no deben contar para asistencias
                        }
                        elseif (is_array($resultado) && ($resultado['tipo'] === 'empleado_actualizado' || $resultado['tipo'] === 'empleado_ignorado')) {
                            // Ya se contaron en $nuevos o $actualizados dentro de la función, no sumamos a $procesados
                        }
                        elseif ($resultado === true || (is_array($resultado) && $resultado['tipo'] === 'creado')) {
                            $procesados++;
                            if (is_array($resultado) && $resultado['tipo'] === 'creado') {
                                $key = $resultado['documento'] . ' - ' . $resultado['nombre'];
                                $empleados_creados[$key] = true;
                            }
                        }
                        elseif (is_array($resultado) && $resultado['tipo'] === 'horario_creado') {
                            $procesados++;
                            $nuevos_horarios++;
                        }
                        else {
                            $errores++;
                            if (is_array($resultado) && $resultado['tipo'] === 'formato_invalido') {
                                $errores_formato++;
                            }
                            if (is_array($resultado) && $resultado['tipo'] === 'error') {
                                $mensaje .= "❌ Error en fila $fila_idx: " . $resultado['msg'] . "<br>";
                            }
                        }
                    }

                    if (!empty($eventos_buffer)) {
                        foreach ($eventos_buffer as $agrupado) {
                            $res_agrupado = guardarAsistenciaAgrupada($agrupado, $pdo);
                            if ($res_agrupado === true || (is_array($res_agrupado) && $res_agrupado['tipo'] === 'creado')) {
                                $procesados += count($agrupado['eventos']);
                            } else {
                                $errores++;
                                if (is_array($res_agrupado) && $res_agrupado['tipo'] === 'error') {
                                    $mensaje .= "❌ Error al guardar grupo " . $agrupado['documento'] . ": " . $res_agrupado['msg'] . "<br>";
                                } elseif (is_array($res_agrupado) && $res_agrupado['tipo'] === 'empleado_no_encontrado') {
                                    $doc_err = $res_agrupado['documento'] ?? $agrupado['documento'];
                                    $empleados_no_encontrados[$doc_err] = true;
                                }
                            }
                        }
                    }
                } else {
                    throw new Exception(\Shuchkin\SimpleXLSX::parseError());
                }
            } catch (Exception $e) {
                $mensaje = "Error crítico al leer el archivo Excel: " . $e->getMessage();
                if (strpos($mensaje, 'zip') !== false) {
                    $mensaje .= ". Asegúrese de que la extensión 'zip' esté activa en el servidor.";
                }
                $tipo_mensaje = 'danger';
            }
        }
        }

        // Construir mensaje final
        if (empty($mensaje)) {
            $mensaje = "<strong>Procesamiento Inteligente completado.</strong><br>";
            if ($nuevos > 0 || ($actualizados > 0 && !$procesados) || $nuevos_horarios > 0) {
                $mensaje .= "✅ Nuevos registros/vínculos creados o actualizados.<br>";
                if ($nuevos > 0)
                    $mensaje .= "🔹 Empleados nuevos: $nuevos<br>";
                if ($nuevos_horarios > 0)
                    $mensaje .= "🔹 Horarios (Plantillas) nuevos/actualizados: $nuevos_horarios<br>";
                if ($actualizados > 0)
                    $mensaje .= "🔹 Actualizaciones/Vínculos: $actualizados<br>";
            }

            if ($procesados > 0) {
                $mensaje .= "✅ Registros de asistencia procesados: $procesados";
            }

            if ($errores_formato > 0 && $procesados == 0 && $nuevos == 0 && $actualizados == 0) {
                $mensaje .= "<br>⚠️ No se reconoció el formato de las filas. Verifique el archivo.";
            }

            if (!empty($empleados_no_encontrados)) {
                $mensaje .= "<br>⚠️ Empleados no encontrados en el maestro para asistencia: " . count($empleados_no_encontrados) . " (" . implode(', ', array_keys($empleados_no_encontrados)) . ")";
            }

            $tipo_mensaje = ($procesados > 0 || $nuevos > 0 || $actualizados > 0) ? 'success' : 'warning';
        }
    }
}

/**
 * Normaliza fechas variadas (DD/MM/AAAA, MM/DD/AAAA, AAAA-MM-DD)
 */
function normalizarFecha($f, $priorizar_mdy = false)
{
    if (empty($f))
        return null;
    $f = trim($f);

    // 1. Intentar formato estándar SQL YYYY-MM-DD
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $f))
        return $f;

    // 2. Limpiar separadores (convertir / o . a -)
    $f = str_replace(['/', '.'], '-', $f);

    // 3. Detectar componentes
    $parts = explode('-', $f);
    if (count($parts) != 3)
        return null;

    $p1 = (int)$parts[0];
    $p2 = (int)$parts[1];
    $p3 = (int)$parts[2];

    // Caso AAAA-MM-DD (pero con separador corregido)
    if ($p1 > 1000) {
        return sprintf("%04d-%02d-%02d", $p1, $p2, $p3);
    }

    // Caso DD-MM-AAAA vs MM-DD-AAAA
    if ($p3 > 1000) {
        // Inambiguo: DD-MM-AAAA (si p1 > 12)
        if ($p1 > 12)
            return sprintf("%04d-%02d-%02d", $p3, $p2, $p1);
        // Inambiguo: MM-DD-AAAA (si p2 > 12)
        if ($p2 > 12)
            return sprintf("%04d-%02d-%02d", $p3, $p1, $p2);

        if ($priorizar_mdy) {
            // Asumimos MM-DD-AAAA (p1 es mes, p2 es día)
            return sprintf("%04d-%02d-%02d", $p3, $p1, $p2);
        } else {
            // AMBIGUO: Por defecto asumimos DD-MM-AAAA (estándar local)
            return sprintf("%04d-%02d-%02d", $p3, $p2, $p1);
        }
    }

    return null;
}

/**
 * Determina si una fila tiene una estructura reconocible por el sistema
 */
function esFilaReconocida($data)
{
    // MODO ULTRA PERMISIVO DANIEL ANGARITA SENIOR
    // Si tiene al menos 2 columnas con contenido, intentamos procesarla.
    $filtered = array_filter($data);
    return count($filtered) >= 2;
}

// Funciones de limpieza
function cleanTime($t)
{
    if (empty($t))
        return null;
    $t = trim(strval($t));
    
    // Quitar fecha de relleno de Excel si existe (ej: 1970-01-01 08:00:00 o 1899-12-30)
    if (strpos($t, '1970-01-01') !== false || strpos($t, '1899-12-30') !== false) {
        $parts = explode(' ', $t);
        $t = end($parts);
    }
    
    // Normalizar "12:00 m" o "12:00 m." a "12:00:00"
    if (preg_match('/12:?00\s*m\.?/i', $t)) {
        return "12:00:00";
    }

    // Normalizar a.m./p.m.
    $t = str_ireplace(['a.m.', 'p.m.', 'a.m', 'p.m'], ['am', 'pm', 'am', 'pm'], $t);
    
    // Si contiene "m" solo (mediodía)
    if (preg_match('/\b12:00\s*m\b/i', $t)) return "12:00:00";

    $timestamp = strtotime(trim($t));
    if (!$timestamp) {
        // Intentar parseo manual para formatos raros como "7:30a.m"
        if (preg_match('/(\d{1,2}):(\d{2})\s*(am|pm)/i', $t, $m)) {
            $h = (int)$m[1];
            if (strtolower($m[3]) == 'pm' && $h < 12) $h += 12;
            if (strtolower($m[3]) == 'am' && $h == 12) $h = 0;
            return sprintf("%02d:%02d:00", $h, $m[2]);
        }
        return null;
    }
    return date('H:i:s', $timestamp);
}

/**
 * Extrae hasta 4 horas (e1, s1, e2, s2) de un bloque de texto libre
 */
function extraerHorasDeTexto($texto) {
    if (empty($texto)) return [null, null, null, null];
    
    $horas = [];
    $regex = '/(\d{1,2}(?::\d{2})?)\s*(am|pm|m|a\.m|p\.m|a\.m\.|p\.m\.)?/i';
    
    if (preg_match_all($regex, $texto, $matches)) {
        foreach ($matches[0] as $h_raw) {
            $h_clean = cleanTime($h_raw);
            if ($h_clean) $horas[] = $h_clean;
        }
    }
    
    $e1 = $horas[0] ?? null;
    $s1 = $horas[1] ?? null;
    $e2 = $horas[2] ?? null;
    $s2 = $horas[3] ?? null;
    
    if (count($horas) == 1 && stripos($texto, 'sale') !== false) {
        return [null, null, null, $horas[0]];
    }

    return [$e1, $s1, $e2, $s2];
}

function guardarHorarioSemanalLocal($pdo, $id_empleado, $dia, $e1, $s1, $e2, $s2) {
    if (!$e1 && !$s1 && !$e2 && !$s2) return;
    try {
        $sql = "INSERT INTO horarios_semanales (id_empleado, dia_semana, entrada_am, salida_am, entrada_pm, salida_pm) 
                VALUES (?, ?, ?, ?, ?, ?)
                ON CONFLICT (id_empleado, dia_semana) DO UPDATE SET 
                entrada_am = EXCLUDED.entrada_am, salida_am = EXCLUDED.salida_am, 
                entrada_pm = EXCLUDED.entrada_pm, salida_pm = EXCLUDED.salida_pm";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$id_empleado, $dia, $e1, $s1, $e2, $s2]);
    } catch (Exception $e) { }
}

/**
 * Obtiene el ID de un catálogo o lo crea si no existe (Normalización 3FN Senior)
 */
function getOrCreateCatalogId(PDO $pdo, string $tabla, ?string $nombre): ?int {
    $nombre = trim(strval($nombre));
    if (empty($nombre) || isBadName($nombre)) return null;
    
    $stmt = $pdo->prepare("SELECT id FROM $tabla WHERE LOWER(nombre) = LOWER(?)");
    $stmt->execute([$nombre]);
    $id = $stmt->fetchColumn();
    
    if ($id) return (int)$id;
    
    try {
        $stmt = $pdo->prepare("INSERT INTO $tabla (nombre) VALUES (?)");
        $stmt->execute([$nombre]);
        return (int)$pdo->lastInsertId();
    } catch (Exception $e) {
        return null;
    }
}

function obtenerOCrearHorarioBase($pdo, $e1, $s1, $e2, $s2) {
    global $nuevos_horarios;
    if (!$e1 && !$s1 && !$e2 && !$s2) return null;
    
    $q_e1 = $e1 ?: null;
    $q_s1 = $s1 ?: null;
    $q_e2 = $e2 ?: null;
    $q_s2 = $s2 ?: null;

    $sql = "SELECT id FROM horarios WHERE 
            (entrada_am = ? OR (entrada_am IS NULL AND ? IS NULL)) AND 
            (salida_am = ? OR (salida_am IS NULL AND ? IS NULL)) AND 
            (entrada_pm = ? OR (entrada_pm IS NULL AND ? IS NULL)) AND 
            (salida_pm = ? OR (salida_pm IS NULL AND ? IS NULL))
            LIMIT 1";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$q_e1, $q_e1, $q_s1, $q_s1, $q_e2, $q_e2, $q_s2, $q_s2]);
    $id = $stmt->fetchColumn();
    
    if ($id) return $id;
    
    $parts = [];
    if ($q_e1 && $q_s1) $parts[] = format_time_12h($q_e1) . ' - ' . format_time_12h($q_s1);
    if ($q_e2 && $q_s2) $parts[] = format_time_12h($q_e2) . ' - ' . format_time_12h($q_s2);
    if (empty($parts) && $q_e1 && $q_s2) $parts[] = format_time_12h($q_e1) . ' - ' . format_time_12h($q_s2);
    else if (empty($parts)) $parts[] = "Personalizado";
    
    $nombre = "Plantilla " . implode(' / ', $parts);
    
    $stmtCheck = $pdo->prepare("SELECT id FROM horarios WHERE nombre = ?");
    $stmtCheck->execute([$nombre]);
    if ($id = $stmtCheck->fetchColumn()) return $id;
    
    $stmtIns = $pdo->prepare("INSERT INTO horarios (nombre, entrada_am, salida_am, entrada_pm, salida_pm) VALUES (?, ?, ?, ?, ?)");
    $stmtIns->execute([$nombre, $q_e1, $q_s1, $q_e2, $q_s2]);
    $nuevos_horarios++;
    return $pdo->lastInsertId();
}

function isBadName($n)
{
    $n = trim($n);
    if (empty($n)) return true;
    
    // Solo bloqueamos encabezados muy obvios o etiquetas de datos inválidos
    $bad_keywords = ['nombres y apellidos', 'doc identidad', 'tipo de cargo', 'id empleado'];
    foreach ($bad_keywords as $kw) {
        if (strtolower($n) === $kw) return true;
    }

    $bad_exact = ['sin nombre', 'desconocido', 'personal administrativo', 'empleado administrativo', 'no definido', 'sin datos',
                  'administrativo', 'docente', 'profesor', 'aprendiz', 'bienestar', 'personal administrativo', 'administrativo/docente'];
    if (in_array(strtolower($n), $bad_exact, true)) return true;
    
    // Si el nombre es muy corto (menos de 3 letras), es sospechoso
    if (strlen($n) < 3) return true;
    
    return false;
}

function buscarEmpleadoPorIdONombreReadOnly($pdo, $id_val, $nombre_excel = null)
{
    if (empty($id_val) && empty($nombre_excel)) return null;

    $id_clean = trim(strval($id_val));

    if (!empty($id_clean)) {
        $stmt = $pdo->prepare("SELECT e.* FROM empleados e JOIN empleado_relojes er ON e.id = er.id_empleado WHERE er.id_reloj = ? OR LOWER(er.id_reloj) = LOWER(?)");
        $stmt->execute([$id_clean, $id_clean]);
        $empleado = $stmt->fetch();
        if ($empleado) return $empleado;
    }

    if (!empty($id_clean)) {
        static $empleadosTieneIdReloj = null;
        if ($empleadosTieneIdReloj === null) {
            $empleadosTieneIdReloj = false;
            try {
                $check = $pdo->query("SELECT 1 FROM information_schema.columns WHERE table_name='empleados' AND column_name='id_reloj'")->fetch();
                $empleadosTieneIdReloj = (bool)$check;
            } catch (Exception $e) {
                $empleadosTieneIdReloj = false;
            }
        }

        if ($empleadosTieneIdReloj) {
            $stmt = $pdo->prepare("SELECT * FROM empleados WHERE id_reloj = ? OR LOWER(id_reloj) = LOWER(?)");
            $stmt->execute([$id_clean, $id_clean]);
            $empleado = $stmt->fetch();
            if ($empleado) return $empleado;
        }
    }

    // Nunca buscar por documento/identidad para evitar emparejamientos por número de cédula.
    // Solo usamos id_reloj y nombre para el emparejamiento.

    if (!empty($nombre_excel)) {
        $nombre_fmt = mb_convert_case(trim($nombre_excel), MB_CASE_TITLE, "UTF-8");
        $stmt = $pdo->prepare("SELECT * FROM empleados WHERE translate(LOWER(nombre_completo), 'áéíóúüñäëïöü', 'aeiouunaeiou') = translate(LOWER(?), 'áéíóúüñäëïöü', 'aeiouunaeiou')");
        $stmt->execute([$nombre_fmt]);
        $empleado = $stmt->fetch();
        if ($empleado) return $empleado;

        $stmtAll = $pdo->query("SELECT * FROM empleados WHERE estado = 'activo'");
        $empleados = $stmtAll->fetchAll();
        $norm_excel = normalizarNombreSync($nombre_excel);
        $words_excel = array_filter(explode(' ', $norm_excel), function($w) { return strlen($w) > 2; });

        $bestMatch = null;
        $bestScore = 0;

        foreach ($empleados as $emp) {
            $norm_bd = normalizarNombreSync($emp['nombre_completo']);
            $words_bd = array_filter(explode(' ', $norm_bd), function($w) { return strlen($w) > 2; });
            $intersection = array_intersect($words_bd, $words_excel);
            if (count($intersection) >= 2 && (count($intersection) == count($words_excel) || count($intersection) == count($words_bd))) {
                $bestMatch = $emp;
                break;
            }
            similar_text($norm_excel, $norm_bd, $percent);
            if ($percent > $bestScore) {
                $bestScore = $percent;
                $bestMatch = $emp;
            }
        }

        if ($bestMatch && ($bestScore >= 75 || (isset($intersection) && count($intersection) >= 2))) {
            return $bestMatch;
        }
    }

    return null;
}

/**
 * Función auxiliar para procesar cada fila
 */
function procesarFila($data, $fila_num, $pdo, $tipo)
{
    // Limpiar celdas vacías al final (comunes en Excel)
    while (count($data) > 0 && trim(end($data)) === '') {
        array_pop($data);
    }

    if (count($data) < 2)
        return ['tipo' => 'formato_invalido'];

    // Saneamiento UTF-8 para datos de Excel
    foreach ($data as $key => $value) {
        if (is_string($value) && $value !== '' && function_exists('mb_check_encoding')) {
            if (!mb_check_encoding($value, 'UTF-8')) {
                $data[$key] = mb_convert_encoding($value, 'UTF-8', 'ISO-8859-1');
            }
        }
    }

    // AUTO-DETECCIÓN DINÁMICA DE FORMATO
    $col_count = count($data);
    global $nuevos, $actualizados, $errores, $empleados_creados, $nuevos_horarios;

    // Limpiar todos los datos de la fila de prefijos de Excel (') y espacios invisibles
    $clean_data = array_map(function($v) {
        $v = trim(strval($v));
        $v = str_replace("\xc2\xa0", ' ', $v); // Quitar espacios de no ruptura (&nbsp;)
        return (strpos($v, "'") === 0) ? substr($v, 1) : $v;
    }, $data);

    // Si la fila proviene de un dispositivo que no debe contar para asistencia, la ignoramos
    foreach ($clean_data as $celda) {
        if (esDispositivoIgnorado($celda)) {
            return ['tipo' => 'ignorado', 'razon' => 'dispositivo_ignorado', 'dispositivo' => $celda];
        }
    }

    // Identificar ID (Documento o Reloj)
    // Conservamos el valor tal cual viene en el archivo para que IDs alfanuméricos
    // (ej. '03DRC' o con letra 'O') no sean modificados. Para detección numérica
    // usamos una versión limpia, pero el valor final (`$id_val`) será la cadena
    // original cuando exista.
    $id_0_raw = trim(strval($clean_data[0] ?? ''));
    $id_1_raw = trim(strval($clean_data[1] ?? ''));

    // Versión sólo-numérica para comprobaciones (no para guardado)
    $id_0_num = preg_replace('/[^0-9]/', '', $id_0_raw);
    $id_1_num = preg_replace('/[^0-9]/', '', $id_1_raw);

    // Priorizar columna 0 si tiene números; pero devolver el valor original (raw)
    $id_val = null;
    if (!empty($id_0_num) && is_numeric($id_0_num)) {
        $id_val = $id_0_raw;
    } elseif (!empty($id_1_num) && is_numeric($id_1_num)) {
        $id_val = $id_1_raw;
    } else {
        // Si no hay números en ninguna de las dos, también permitimos IDs alfanuméricos
        // devolviendo la columna 0 si existe, de lo contrario la 1.
        if ($id_0_raw !== '') $id_val = $id_0_raw;
        elseif ($id_1_raw !== '') $id_val = $id_1_raw;
    }
    
    // --- DETECCIÓN UNIVERSAL DE ASISTENCIA (SOPORTA COLUMNAS INTACTAS O ROTAS POR ESPACIOS) ---
    // Convertir fechas y horas seriales de Excel antes de unificar
    foreach ($data as &$cell) {
        if (is_numeric($cell)) {
            $num = (float)$cell;
            // Fecha Excel (entre año 2009 y 2036 aprox)
            if ($num >= 40000 && $num <= 60000) {
                // Hay celdas que traen fecha y hora en el mismo decimal
                $unix = ($num - 25569) * 86400;
                $cell = gmdate("Y-m-d" . (floor($num) != $num ? " H:i:s" : ""), (int)$unix);
            } 
            // Hora Excel (fracción de día, entre 0 y 1)
            elseif ($num > 0 && $num < 1) {
                $unix_time = $num * 86400;
                $cell = gmdate("H:i:s", (int)$unix_time);
            }
        }
    }
    unset($cell);

    $row_str = implode(" | ", $data);
    
    // Limpiar artefactos comunes de exportación de Excel
    $row_str = str_replace([' 00:00:00', '1970-01-01 ', '1899-12-30 '], '', $row_str);
    
    // Extraer Fecha (Soporta guiones, barras y puntos)
    $fecha_raw = null;
    if (preg_match('/(\d{1,4}[-\/\.]\d{1,2}[-\/\.]\d{1,4})/', $row_str, $matches_d)) {
        $fecha_raw = $matches_d[1];
    }
    
    // Extraer Hora
    $hora_raw = null;
    if (preg_match('/(\d{1,2}:\d{2}(?::\d{2})?(?:\s*[aApP]\.?\s*[mM]\.?)?)/', $row_str, $matches_t)) {
        $hora_raw = $matches_t[1];
    }
    
    // Extraer Estado (Más flexible)
    $estado = "Registro";
    $estado_raw = "";
    if (preg_match('/\b(Registro\s*de\s*entrada|Registro\s*de\s*salida|Entrada|Salida|Registro|Check-in|Check-out|C\/In|C\/Out|Ingreso|Egreso)\b/i', $row_str, $matches_estado)) {
        $estado_raw = $matches_estado[1];
        if (preg_match('/(salida|out|egreso)/i', $estado_raw)) $estado = "Salida";
        else $estado = "Entrada";
    }
    
    // Si encontramos fecha y hora, ES un registro de asistencia (el estado es opcional)
    if ($fecha_raw && $hora_raw) {
        // Extraer ID (usualmente al inicio o usar el detectado previamente)
        $id_persona = null;
        $id_match_str = "";
        if (preg_match('/^(\'?\d*[a-zA-Z0-9]*\d+)/', $row_str, $matches_id)) {
            $id_persona = str_replace("'", "", $matches_id[1]);
            $id_match_str = $matches_id[0];
        } else {
            $id_persona = $id_val;
            $id_match_str = $id_val;
        }
        
        // Lo que queda es el Nombre, Departamento y Dispositivo
        $replace_arr = [$id_match_str, $fecha_raw, $hora_raw];
        if ($estado_raw) $replace_arr[] = $estado_raw;
        
        $resto = str_replace($replace_arr, '', $row_str);
        // Limpiar espacios dobles
        $resto = trim(preg_replace('/\s+/', ' ', $resto));
        
        // Eliminar nombres de departamentos comunes al final o inicio
        $resto = preg_replace('/\b(UCC|Organización nueva|Organizacion nueva|Ucc|ENTRADA|SALIDA|-)\b/i', '', $resto);
        $resto = trim(preg_replace('/\s+/', ' ', $resto));
        
        // Asumiremos que el resto es el nombre (y posiblemente el dispositivo al final)
        $nombre_completo = $resto;
        if (empty($nombre_completo)) $nombre_completo = "Desconocido";
        
        $fecha = normalizarFecha($fecha_raw, false); // FALSE para priorizar estándar colombiano DD/MM/AAAA
        $hora = cleanTime($hora_raw);
        
        return [
            'tipo' => 'evento',
            // El ID es el identificador principal; si no hay, usamos el nombre
            'documento' => $id_persona ? $id_persona : $nombre_completo,
            'nombre' => $nombre_completo,
            'fecha' => $fecha,
            'hora' => $hora,
            'estado' => $estado,
            'dispositivo' => "Detectado Automáticamente",
            'id_persona' => $id_persona
        ];
    }

    // --- DETECCIÓN ARCHIVO DOCENTES (2610) ---
    // Estructura: Col 0: Facultad, Col 1: ID Reloj, Col 2: Nombre, Col 3: Documento, Col 4...: Horarios
    $es_docente_row = false;
    $facultad_mapping = [
        '03ADC' => 'Facultad Administración de empresas',
        '03ISC' => 'Facultad Ing. Sistemas',
        '03PSC' => 'Facultad de Psicología',
        '03LEI' => 'Facultad de educación Lengua castellana ingles',
        '03MVC' => 'Facultad de Medicina Veterinaria',
        '03DER' => 'Facultad de Derecho',
        '03DRC' => 'Facultad de Derecho',
        '03LFR' => 'Facultad de Educación Física y recreación',
        '03ENC' => 'Facultad de Enfermería'
    ];

    if ($col_count >= 10 && !is_numeric($clean_data[2] ?? '')) {
        $c0 = strtoupper($clean_data[0] ?? '');
        if (preg_match('/^0[0-9][A-Z]{2,3}$/', $c0) || isset($facultad_mapping[$c0])) {
            $es_docente_row = true;
        }
    }

    if ($es_docente_row) {
        try {
            $id_reloj_val = !empty($clean_data[1]) ? trim($clean_data[1]) : null;
            if (!$id_reloj_val) return ['tipo' => 'empleado_ignorado']; // Si no hay ID, saltamos

            // No guardamos la cédula/documento de la fila de docentes.
            // Usamos el ID de reloj como identificador principal para este tipo de importación.
            $documento = $id_reloj_val;
            
            $nombre = mb_convert_case(trim($clean_data[2]), MB_CASE_TITLE, "UTF-8");
            
            // Todos los empleados importados desde este archivo de permanencia son docentes tiempo completo por requerimiento de Daniel
            $cargo = "Docente Tiempo Completo";

            if (empty($nombre)) return ['tipo' => 'empleado_ignorado'];

            $empleado = buscarEmpleadoPorIdONombre($pdo, $documento, $nombre);
            $emp_id = $empleado ? $empleado['id'] : null;

            $id_cargo = getOrCreateCatalogId($pdo, 'cargos', $cargo);
            
            $facultad_raw = $clean_data[0] ?? '';
            $facultad = mb_convert_case($facultad_raw, MB_CASE_TITLE, "UTF-8");
            
            if (isset($facultad_mapping[strtoupper($facultad_raw)])) {
                $facultad = $facultad_mapping[strtoupper($facultad_raw)];
            }

            $id_facultad = getOrCreateCatalogId($pdo, 'facultades', $facultad);

            if ($emp_id) {
                // Actualizar info y asegurar estado ACTIVO, asociando también id_reloj
                // NOTA: Se remueve la actualización obligatoria de id_cargo para evitar
                // que todos los empleados existentes se vuelvan "Docente Tiempo Completo"
                $stmtUp = $pdo->prepare("UPDATE empleados SET nombre_completo = ?, id_facultad = COALESCE(?, id_facultad), id_reloj = COALESCE(?, id_reloj), estado = 'activo' WHERE id = ?");
                $stmtUp->execute([$nombre, $id_facultad, $id_reloj_val, $emp_id]);
                $actualizados++;
            } else {
                $stmtIns = $pdo->prepare("INSERT INTO empleados (documento, nombre_completo, id_cargo, id_facultad, id_reloj, estado) VALUES (?, ?, ?, ?, ?, 'activo')");
                $stmtIns->execute([$documento, $nombre, $id_cargo, $id_facultad, $id_reloj_val]);
                $emp_id = $pdo->lastInsertId();
                $nuevos++;
            }

            if ($id_reloj_val) {
                $stmtRel = $pdo->prepare("INSERT INTO empleado_relojes (id_empleado, id_reloj) 
                                       SELECT ?, ? WHERE NOT EXISTS (SELECT 1 FROM empleado_relojes WHERE id_reloj = ?)");
                $stmtRel->execute([$emp_id, $id_reloj_val, $id_reloj_val]);
            }

            // Extracción de Horarios Base (Para el Horario Maestro)
            $e1_base = null; $s1_base = null; $e2_base = null; $s2_base = null;
            for ($d = 1; $d <= 5; $d++) { // Buscamos el primer día con horario para usarlo de base
                $b_idx = 4 + (($d - 1) * 4);
                $te1 = cleanTime($clean_data[$b_idx] ?? '');
                $ts1 = cleanTime($clean_data[$b_idx+1] ?? '');
                $te2 = cleanTime($clean_data[$b_idx+2] ?? '');
                $ts2 = cleanTime($clean_data[$b_idx+3] ?? '');
                if ($te1 || $ts1) {
                    $e1_base = $te1; $s1_base = $ts1; $e2_base = $te2; $s2_base = $ts2;
                    break;
                }
            }

            // HORARIO BASE (Sincronizado) - Regla Daniel Angarita
            $id_horario = getOrCreateCatalogId($pdo, 'horarios', 'Docente');
            if ($id_horario) {
                $pdo->prepare("UPDATE empleados SET id_horario = ? WHERE id = ?")->execute([$id_horario, $emp_id]);
            }

            // Guardar detalle diario (Lunes a Sábado)
            for ($d = 1; $d <= 6; $d++) {
                $base_idx = ($d == 6) ? 24 : 4 + (($d - 1) * 4);
                $h_e1 = cleanTime($clean_data[$base_idx] ?? '');
                $h_s1 = cleanTime($clean_data[$base_idx+1] ?? '');
                $h_e2 = ($d == 6) ? null : cleanTime($clean_data[$base_idx+2] ?? '');
                $h_s2 = ($d == 6) ? null : cleanTime($clean_data[$base_idx+3] ?? '');
                
                if ($h_e1 || $h_s1 || $h_e2 || $h_s2) {
                    guardarHorarioSemanalLocal($pdo, $emp_id, $d, $h_e1, $h_s1, $h_e2, $h_s2);
                }
            }
        } catch (Exception $e) { $errores++; }
        return ['tipo' => 'empleado_actualizado'];
    }

    // --- DETECCIÓN ARCHIVO ADMINISTRATIVOS ---
    // Estructura: Col 0: ID Reloj, Col 1: Tipo de Cargo, Col 2: Nombre, Col 3: Cargo real, Col 4: Dependencia
    // El primer campo es el tipo de cargo general, mientras que el campo real del puesto puede variar.
    // Optimizamos para que capture a todos sin excepción
    if ($col_count >= 3 && (!empty($clean_data[0]) || !empty($clean_data[1]) || !empty($clean_data[2]))) {
        $id_reloj_val = $clean_data[0] ?: null;
        
        // Evitar encabezados por contenido exacto o parcial (Daniel Angarita Senior Flexibility)
        $c0_lower = strtolower($clean_data[0] ?? '');
        $c1_lower = strtolower($clean_data[1] ?? '');
        $c2_lower = strtolower($clean_data[2] ?? '');
        
        $nombres_id = ['id', 'id empleado', '*id empleado', 'reloj', 'codigo'];
        $nombres_nom = ['nombre', 'nombres', 'empleado', 'nombre completo', 'nombres y apellidos'];

        $es_encabezado = false;
        foreach ($nombres_id as $nid) if (stripos($c0_lower, $nid) !== false) $es_encabezado = true;
        foreach ($nombres_nom as $nno) {
            if (stripos($c1_lower, $nno) !== false) $es_encabezado = true;
            if (stripos($c2_lower, $nno) !== false) $es_encabezado = true;
        }

        // Evitar confundir filas de asistencia con personal administrativo
        if (normalizarFecha($clean_data[2] ?? '') !== null || preg_match('/^\d{1,2}:\d{2}/', trim($clean_data[2] ?? '')) || preg_match('/^\d{1,2}:\d{2}/', trim($clean_data[3] ?? '')) || preg_match('/^\d{1,2}:\d{2}/', trim($clean_data[4] ?? ''))) {
            return false;
        }

        if ($es_encabezado) return true;

        $es_potencial_admin = true;
        if (normalizarFecha($clean_data[2] ?? '') !== null || preg_match('/^\d{1,2}:\d{2}/', trim($clean_data[2] ?? '')) || preg_match('/^\d{1,2}:\d{2}/', trim($clean_data[3] ?? '')) || preg_match('/^\d{1,2}:\d{2}/', trim($clean_data[4] ?? ''))) {
            $es_potencial_admin = false;
        }

        if ($es_potencial_admin) {
            // Auto-detección dinámica de columnas de Nombre y Tipo de Cargo
            $col_tipo_idx = 1;
            $col_nombre_idx = 2;
            
            $cargos_tipos_palabras = ['administrativo', 'aprendiz', 'aprendíz', 'docente', 'bienestar', 'profesor', 'etapa practica', 'etapa práctica'];
            
            foreach ($cargos_tipos_palabras as $word) {
                if (stripos($c2_lower, $word) !== false) {
                    $col_tipo_idx = 2;
                    $col_nombre_idx = 1;
                    break;
                }
            }

            $nombre = mb_convert_case(trim($clean_data[$col_nombre_idx] ?? ''), MB_CASE_TITLE, "UTF-8");
            $tipo_cargo = mb_convert_case(trim($clean_data[$col_tipo_idx] ?? ''), MB_CASE_TITLE, "UTF-8");
            $cargo = mb_convert_case(trim($clean_data[3] ?? ''), MB_CASE_TITLE, "UTF-8");
            $dependencia = mb_convert_case(trim($clean_data[4] ?? ''), MB_CASE_TITLE, "UTF-8");

            if (empty($nombre) || isBadName($nombre)) return true;

            if (empty($cargo) || str_ireplace(['administrativo', 'docente'], '', strtolower($cargo)) === '') {
                $cargo = 'Administrativo';
            }
            
            try {
                $empleado = buscarEmpleadoPorIdONombre($pdo, $id_reloj_val, $nombre);
                $emp_id = $empleado ? $empleado['id'] : null;

                $id_cargo = getOrCreateCatalogId($pdo, 'cargos', $cargo);
                $id_dependencia = getOrCreateCatalogId($pdo, 'dependencias', $dependencia);

                if ($emp_id) {
                    // Lógica de Doble Rol UCC
                    $stmtCheckCargo = $pdo->prepare("SELECT c.nombre FROM cargos c JOIN empleados e ON e.id_cargo = c.id WHERE e.id = ?");
                    $stmtCheckCargo->execute([$emp_id]);
                    $cargo_actual = $stmtCheckCargo->fetchColumn();

                    $nuevo_cargo_id = $id_cargo;
                    if ($cargo_actual && stripos($cargo_actual, 'Docente') !== false && stripos($cargo, 'Administrativo') !== false) {
                        $nuevo_cargo_id = getOrCreateCatalogId($pdo, 'cargos', 'Administrativo/Docente');
                    }

                    $stmtUp = $pdo->prepare("UPDATE empleados SET id_cargo = COALESCE(?, id_cargo), id_dependencia = COALESCE(?, id_dependencia), estado = 'activo' WHERE id = ?");
                    $stmtUp->execute([$nuevo_cargo_id, $id_dependencia, $emp_id]);
                    $actualizados++;
                } else {
                    // Para administrativos sin documento UCC explícito, usamos el ID de Reloj directamente o un hash limpio
                    $doc_tmp = $id_reloj_val ? $id_reloj_val : substr(md5($nombre), 0, 8);
                    $stmtIns = $pdo->prepare("INSERT INTO empleados (documento, nombre_completo, id_cargo, id_dependencia, estado) VALUES (?, ?, ?, ?, 'activo')");
                    $stmtIns->execute([$doc_tmp, $nombre, $id_cargo, $id_dependencia]);
                    $emp_id = $pdo->lastInsertId();
                    $nuevos++;
                }

                if ($id_reloj_val) {
                    $pdo->prepare("INSERT INTO empleado_relojes (id_empleado, id_reloj) 
                                 SELECT ?, ? WHERE NOT EXISTS (SELECT 1 FROM empleado_relojes WHERE id_reloj = ?)")
                        ->execute([$emp_id, $id_reloj_val, $id_reloj_val]);
                }

                // Horarios Lun-Jue (Columnas 7 a 10)
                $e1 = cleanTime($clean_data[7] ?? '');
                $s1 = cleanTime($clean_data[8] ?? '');
                $e2 = cleanTime($clean_data[9] ?? '');
                $s2 = cleanTime($clean_data[10] ?? '');
                
                // Texto especial Viernes/Sábados (Col 11)
                $texto_v_s = $clean_data[11] ?? '';
                list($e1_v, $s1_v, $e2_v, $s2_v) = extraerHorasDeTexto($texto_v_s);
                
                if (!$e1_v && !$s1_v) {
                    $e1_v = $e1; $s1_v = $s1; $e2_v = $e2; $s2_v = $s2;
                }

                // Asignar Horario Maestro (Legacy)
                // HORARIO BASE (Sincronizado) - Regla Daniel Angarita
                $id_horario = getOrCreateCatalogId($pdo, 'horarios', $cargo);
                if ($id_horario) {
                    $pdo->prepare("UPDATE empleados SET id_horario = ? WHERE id = ?")->execute([$id_horario, $emp_id]);
                }
                
                // Guardar detalle diario en la nueva tabla horarios_semanales
                for ($d = 1; $d <= 4; $d++) guardarHorarioSemanalLocal($pdo, $emp_id, $d, $e1, $s1, $e2, $s2);
                guardarHorarioSemanalLocal($pdo, $emp_id, 5, $e1_v, $s1_v, $e2_v, $s2_v);
                
                if (stripos($texto_v_s, 'sabado') !== false || stripos($texto_v_s, 'sábado') !== false) {
                    guardarHorarioSemanalLocal($pdo, $emp_id, 6, $e1_v, $s1_v, null, null);
                }
            } catch (Exception $e) { $errores++; }
            return ['tipo' => 'empleado_actualizado'];
        }
    }

    // --- DETECCIÓN DE MAESTRO (PERSONAL) ---
    // [ID/Doc, Documento/Nombre, Tipo/Cargo, ...]
    $doc_c0 = preg_replace('/[^0-9]/', '', $clean_data[0]);
    $doc_c1 = isset($clean_data[1]) ? preg_replace('/[^0-9]/', '', $clean_data[1]) : '';
    
    if ($col_count >= 3 && ((strlen($doc_c0) >= 5 && !is_numeric($clean_data[1])) || (strlen($doc_c1) >= 5 && !is_numeric($clean_data[2] ?? '')))) {
        if (strlen($doc_c1) >= 5) {
            $documento = $doc_c1;
            $nombre = mb_convert_case($clean_data[2] ?? $clean_data[3] ?? '', MB_CASE_TITLE, "UTF-8");
            $cargo = mb_convert_case($clean_data[3] ?? $clean_data[4] ?? 'Asociado', MB_CASE_TITLE, "UTF-8");
            $id_reloj_val = is_numeric($clean_data[0]) ? $clean_data[0] : null;
        } else {
            $documento = $doc_c0;
            $nombre = mb_convert_case($clean_data[1] ?? '', MB_CASE_TITLE, "UTF-8");
            $cargo = mb_convert_case($clean_data[2] ?? 'Asociado', MB_CASE_TITLE, "UTF-8");
            $id_reloj_val = null;
        }

        if (empty(trim($nombre)) || isBadName($nombre)) return true;

        $dependencia = isset($clean_data[4]) ? mb_convert_case($clean_data[4], MB_CASE_TITLE, "UTF-8") : '';
        $facultad = isset($clean_data[5]) ? mb_convert_case($clean_data[5], MB_CASE_TITLE, "UTF-8") : '';

        try {
            // Validar existencia primero por DOCUMENTO
            // Validar existencia
            $empleado = buscarEmpleadoPorIdONombre($pdo, $documento, $nombre);
            $emp_id = $empleado ? $empleado['id'] : null;

            $id_cargo = getOrCreateCatalogId($pdo, 'cargos', $cargo);
            $id_dependencia = getOrCreateCatalogId($pdo, 'dependencias', $dependencia);
            $id_facultad = getOrCreateCatalogId($pdo, 'facultades', $facultad);

            if ($emp_id) {
                $stmtUp = $pdo->prepare("UPDATE empleados SET nombre_completo = ?, id_cargo = ?, id_dependencia = CASE WHEN ? IS NOT NULL THEN ? ELSE id_dependencia END, id_facultad = CASE WHEN ? IS NOT NULL THEN ? ELSE id_facultad END, estado = 'activo' WHERE id = ?");
                $stmtUp->execute([$nombre, $id_cargo, $id_dependencia, $id_dependencia, $id_facultad, $id_facultad, $emp_id]);
                $actualizados++;
            } else {
                $stmtIns = $pdo->prepare("INSERT INTO empleados (documento, nombre_completo, id_cargo, id_dependencia, id_facultad, estado) VALUES (?, ?, ?, ?, ?, 'activo')");
                $stmtIns->execute([$documento, $nombre, $id_cargo, $id_dependencia, $id_facultad]);
                $emp_id = $pdo->lastInsertId();
                $nuevos++;
            }

            // Vincular reloj si viene en el archivo
            if ($id_reloj_val) {
                $stmtRel = $pdo->prepare("INSERT INTO empleado_relojes (id_empleado, id_reloj) SELECT ?, ? WHERE NOT EXISTS (SELECT 1 FROM empleado_relojes WHERE id_reloj = ?)");
                $stmtRel->execute([$emp_id, $id_reloj_val, $id_reloj_val]);
            }
        } catch (PDOException $e) {
            $errores++;
            error_log("Error Maestro: " . $e->getMessage());
        }
        return ['tipo' => 'empleado_actualizado'];
    }

    // --- DETECCIÓN DE PLANTILLA DE HORARIO ---
    // Detectamos si es una lista de horarios
    $es_plantilla_horario = false;
    $idx_n = -1;
    $idx_e = -1;
    
    if ($col_count >= 3 && !is_numeric($clean_data[0]) && normalizarFecha($clean_data[1] ?? '') === null && preg_match('/^\d{1,2}:\d{2}/', trim($clean_data[1] ?? ''))) {
         $es_plantilla_horario = true;
         $idx_n = 0; $idx_e = 1;
    } elseif ($col_count >= 4 && is_numeric($clean_data[0]) && !is_numeric($clean_data[1]) && normalizarFecha($clean_data[2] ?? '') === null && preg_match('/^\d{1,2}:\d{2}/', trim($clean_data[2] ?? ''))) {
         $es_plantilla_horario = true;
         $idx_n = 1; $idx_e = 2;
    }

    if ($es_plantilla_horario) {
         $nombre_h = mb_convert_case($clean_data[$idx_n], MB_CASE_TITLE, "UTF-8");
         $e1 = cleanTime($clean_data[$idx_e] ?? '');
         $s1 = cleanTime($clean_data[$idx_e+1] ?? '');
         $e2 = cleanTime($clean_data[$idx_e+2] ?? '');
         $s2 = cleanTime($clean_data[$idx_e+3] ?? '');
         
         if (strtolower(trim($nombre_h)) === 'nombre' || strtolower(trim($nombre_h)) === 'horario' || stripos($nombre_h, 'entrada') !== false) {
             return true;
         }
         
         if (!empty(trim($nombre_h)) && !isBadName($nombre_h)) {
             try {
                 $stmt = $pdo->prepare("SELECT id FROM horarios WHERE LOWER(nombre) = LOWER(?)");
                 $stmt->execute([trim($nombre_h)]);
                 $horario_id = $stmt->fetchColumn();

                 $p_e1 = $e1 ?: null;
                 $p_s1 = $s1 ?: null;
                 $p_e2 = $e2 ?: null;
                 $p_s2 = $s2 ?: null;

                 if ($horario_id) {
                     $stmtUp = $pdo->prepare("UPDATE horarios SET entrada_am = CASE WHEN ? IS NOT NULL THEN ? ELSE entrada_am END, salida_am = CASE WHEN ? IS NOT NULL THEN ? ELSE salida_am END, entrada_pm = CASE WHEN ? IS NOT NULL THEN ? ELSE entrada_pm END, salida_pm = CASE WHEN ? IS NOT NULL THEN ? ELSE salida_pm END WHERE id = ?");
                     $stmtUp->execute([$p_e1, $p_e1, $p_s1, $p_s1, $p_e2, $p_e2, $p_s2, $p_s2, $horario_id]);
                     $actualizados++;
                 } else {
                     $stmtIns = $pdo->prepare("INSERT INTO horarios (nombre, entrada_am, salida_am, entrada_pm, salida_pm) VALUES (?, ?, ?, ?, ?)");
                     $stmtIns->execute([$nombre_h, $p_e1, $p_s1, $p_e2, $p_s2]);
                 }
                 return ['tipo' => 'horario_creado'];
             } catch (PDOException $e) {
                 return ['tipo' => 'error', 'msg' => $e->getMessage()];
             }
         }
    }

    // --- DETECCIÓN DE ASISTENCIA LEGACY (Detallado o Estándar) ---
    $es_detallado = ($col_count > 15 && is_numeric($clean_data[1]));
    $es_estandar = ($col_count >= 5 && is_numeric($clean_data[0]) && !is_numeric($clean_data[1]));

    if ($es_detallado) {
        $documento = $clean_data[1];
        $nombre_excel = $clean_data[3];
        $cargo_excel = $clean_data[4] ?? 'Administrativo';
        $fecha = normalizarFecha($clean_data[7]);
        $e1 = cleanTime($clean_data[8]);
        $s1 = cleanTime($clean_data[9]);
        $e2 = cleanTime($clean_data[10]);
        $s2 = cleanTime($clean_data[11]);
        return guardarBaseAsistencia($pdo, $documento, $nombre_excel, $cargo_excel, $fecha, $e1, $s1, $e2, $s2);
    }
    elseif ($es_estandar) {
        $documento = $clean_data[0];
        $nombre_excel = $clean_data[1] ?? "Desconocido";
        $fecha = normalizarFecha($clean_data[2]);
        $entradas_raw = $clean_data[3] ?? '';
        $salidas_raw = $clean_data[4] ?? '';
        $entradas = preg_split('/[,\s]+/', $entradas_raw, -1, PREG_SPLIT_NO_EMPTY);
    $salidas = preg_split('/[,\s]+/', $salidas_raw, -1, PREG_SPLIT_NO_EMPTY);
        $e1 = isset($entradas[0]) ? cleanTime($entradas[0]) : null;
        $e2 = isset($entradas[1]) ? cleanTime($entradas[1]) : null;
        $s1 = isset($salidas[0]) ? cleanTime($salidas[0]) : null;
        $s2 = isset($salidas[1]) ? cleanTime($salidas[1]) : null;
        return guardarBaseAsistencia($pdo, $documento, $nombre_excel, 'Administrativo', $fecha, $e1, $s1, $e2, $s2);
    }

    // --- MODO RESCATE DANIEL ANGARITA (Último Recurso) ---
    // Si llegamos aquí, no intentamos modificar el maestro de empleados.
    if ($col_count >= 2) {
        $doc_r = preg_replace('/[^0-9]/', '', $clean_data[0]);
        $nom_r = $clean_data[1];
        
        if (strlen($doc_r) >= 5 && !empty($nom_r) && !isBadName($nom_r)) {
            return ['tipo' => 'empleado_no_encontrado', 'documento' => $doc_r, 'nombre' => $nom_r];
        }
    }

    return ['tipo' => 'formato_invalido'];
}

/**
 * Función para guardar en base de datos (extraída para reutilizar)
 */
function guardarBaseAsistencia($pdo, $documento, $nombre_excel, $cargo_excel, $fecha, $e1, $s1, $e2, $s2)
{
    global $nuevos, $actualizados, $empleados_creados;

    try {
        $fue_creado = false;
        // Evitar crear empleados con nombres genéricos/placeholder
        if (isBadName($nombre_excel)) {
            return ['tipo' => 'nombre_invalido'];
        }

        // Buscar empleado por ID (reloj/documento) o nombre de forma flexible para evitar duplicados
        $empleado = buscarEmpleadoPorIdONombreReadOnly($pdo, $documento, $nombre_excel);

        if (!$empleado) {
            return ['tipo' => 'empleado_no_encontrado', 'documento' => $documento, 'nombre' => $nombre_excel];
        }

        $id_empleado = $empleado['id'];

        // Buscar Horario Específico del día (Lunes a Sábado) - UCC Master Sync
        // ISO DOW: 1=Lunes, 7=Domingo. En nuestra tabla 1=Lunes, 6=Sábado.
        $dia_semana = date('N', strtotime($fecha)); 
        
        $sqlH = "SELECT 
                    entrada_am, salida_am, entrada_pm, salida_pm
                 FROM horarios_semanales 
                 WHERE id_empleado = ? AND dia_semana = ? 
                 LIMIT 1";
        $stmtH = $pdo->prepare($sqlH);
        $stmtH->execute([$id_empleado, $dia_semana]);
        $horario = $stmtH->fetch();

        // Si no tiene horario específico ese día, buscamos en el Horario Maestro (Legacy)
        if (!$horario) {
            $stmtEH = $pdo->prepare("SELECT 
                    COALESCE(eh_h.entrada_am, h.entrada_am) as entrada_am, 
                    COALESCE(eh_h.salida_am, h.salida_am) as salida_am, 
                    COALESCE(eh_h.entrada_pm, h.entrada_pm) as entrada_pm, 
                    COALESCE(eh_h.salida_pm, h.salida_pm) as salida_pm
                    FROM horarios h 
                    JOIN empleados e ON h.id = e.id_horario 
                    LEFT JOIN empleado_horarios eh ON e.id = eh.id_empleado AND ? BETWEEN eh.fecha_inicio AND eh.fecha_fin
                    LEFT JOIN horarios eh_h ON eh.id_horario = eh_h.id
                    WHERE e.id = ?");
            $stmtEH->execute([$fecha, $id_empleado]);
            $horario = $stmtEH->fetch();
        }

        $es_tarde_am = 0;
        $es_tarde_pm = 0;
        $min_tarde_am = 0;
        $min_tarde_pm = 0;
        $t_hora_e1 = $t_hora_s1 = $t_hora_e2 = $t_hora_s2 = null;

        if ($horario) {
            $t_hora_e1 = $horario['entrada_am']; $t_hora_s1 = $horario['salida_am'];
            $t_hora_e2 = $horario['entrada_pm']; $t_hora_s2 = $horario['salida_pm'];
            $margen = 0; // Cero tolerancia a llegadas tarde
            $lateResult = attendance_late_result(
                $pdo,
                (int) $id_empleado,
                $fecha,
                $e1,
                $e2,
                $t_hora_e1,
                $t_hora_e2,
                $margen
            );
            $es_tarde_am = $lateResult['es_tarde'];
            $es_tarde_pm = $lateResult['es_tarde_pm'];
            $min_tarde_am = $lateResult['minutos_tarde_am'];
            $min_tarde_pm = $lateResult['minutos_tarde_pm'];
        }

        $sql = "INSERT INTO asistencia (id_empleado, fecha, hora_e1, hora_s1, hora_e2, hora_s2, es_tarde, es_tarde_pm, origen_entrada, t_hora_e1, t_hora_s1, t_hora_e2, t_hora_s2, minutos_tarde_am, minutos_tarde_pm, dispositivo_entrada, dispositivo_salida)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'IMPORT_FILE', ?, ?, ?, ?, ?, ?, ?, ?)
                ON CONFLICT (id_empleado, fecha) DO UPDATE SET 
                hora_e1 = COALESCE(EXCLUDED.hora_e1, asistencia.hora_e1), 
                hora_s1 = COALESCE(EXCLUDED.hora_s1, asistencia.hora_s1), 
                hora_e2 = COALESCE(EXCLUDED.hora_e2, asistencia.hora_e2), 
                hora_s2 = COALESCE(EXCLUDED.hora_s2, asistencia.hora_s2),
                es_tarde = EXCLUDED.es_tarde, es_tarde_pm = EXCLUDED.es_tarde_pm,
                t_hora_e1 = EXCLUDED.t_hora_e1, t_hora_s1 = EXCLUDED.t_hora_s1, t_hora_e2 = EXCLUDED.t_hora_e2, t_hora_s2 = EXCLUDED.t_hora_s2,
                minutos_tarde_am = EXCLUDED.minutos_tarde_am, minutos_tarde_pm = EXCLUDED.minutos_tarde_pm,
                dispositivo_entrada = COALESCE(EXCLUDED.dispositivo_entrada, asistencia.dispositivo_entrada),
                dispositivo_salida = COALESCE(EXCLUDED.dispositivo_salida, asistencia.dispositivo_salida)";

        $stmtIns = $pdo->prepare($sql);
        $stmtIns->execute([$id_empleado, $fecha, $e1, $s1, $e2, $s2, $es_tarde_am, $es_tarde_pm, $t_hora_e1, $t_hora_s1, $t_hora_e2, $t_hora_s2, $min_tarde_am, $min_tarde_pm, null, null]);
        
        $actualizados++;
        return $fue_creado ? ['tipo' => 'creado', 'documento' => $documento, 'nombre' => $nombre_excel] : true;
    } catch (PDOException $e) {
        return ['tipo' => 'error', 'msg' => $e->getMessage()];
    }
}

/**
 * Procesa un grupo de eventos para convertirlos en un registro de asistencia
 */
function guardarAsistenciaAgrupada($agrupado, $pdo)
{
    $e1 = $s1 = $e2 = $s2 = null;
    $dispEntrada = null;
    $dispSalida = null;
    $eventos = $agrupado['eventos'];

    // Ordenar eventos por hora por si acaso
    usort($eventos, function ($a, $b) {
        return strcmp($a['hora'], $b['hora']);
    });

    foreach ($eventos as $ev) {
        $hora = $ev['hora'];
        $es_entrada = (stripos($ev['estado'], 'Entrada') !== false);
        $es_tarde_hora = (strtotime($hora) >= strtotime('13:00:00')); // Después de la 1 PM

        if ($es_entrada) {
            if (!$e1) {
                $e1 = $hora;
                $dispEntrada = $ev['dispositivo'] ?? null;
            } else {
                $e2 = $hora;
            }
        }
        else {
            // Si es la primera salida detectada
            if (!$s1 && !$s2) {
                // Si la salida es después de la 1 PM, probablemente sea la salida final (Turno Continuo)
                if ($es_tarde_hora) {
                    $s2 = $hora;
                    $dispSalida = $ev['dispositivo'] ?? null;
                } else {
                    $s1 = $hora;
                }
            } 
            // Si ya hay una s1, la siguiente es s2
            elseif ($s1 && !$s2) {
                $s2 = $hora;
                $dispSalida = $ev['dispositivo'] ?? null;
            }
        }
    }

    $resultado = guardarBaseAsistencia($pdo, $agrupado['documento'], $agrupado['nombre'], 'Administrativo', $agrupado['fecha'], $e1, $s1, $e2, $s2);
    if ($resultado === true || (is_array($resultado) && ($resultado['tipo'] ?? '') === 'creado')) {
        $stmtEmp = $pdo->prepare("SELECT e.id FROM empleados e JOIN empleado_relojes h ON e.id = h.id_empleado WHERE h.id_reloj = ?");
        $stmtEmp->execute([$agrupado['documento']]);
        $idEmpleado = $stmtEmp->fetchColumn();
        if ($idEmpleado) {
            $stmtUp = $pdo->prepare("UPDATE asistencia SET dispositivo_entrada = COALESCE(?, dispositivo_entrada), dispositivo_salida = COALESCE(?, dispositivo_salida) WHERE id_empleado = ? AND fecha = ?");
            $stmtUp->execute([$dispEntrada, $dispSalida, $idEmpleado, $agrupado['fecha']]);
        }
    }
    return $resultado;
}
?>

<div class="card">
    <div class="dashboard-header" style="margin-bottom: 20px;">
        <h2 style="margin:0;">Carga Masiva e Inscripción de Personal</h2>
    </div>
    
    <?php if ($mensaje): ?>
        <div class="alert alert-<?php echo $tipo_mensaje; ?>">
            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
            <div><?php echo $mensaje; ?></div>
        </div>
    <?php endif; ?>

    <!-- Alerta de Sincronización Premium UCC Corporate Identity (Simplified) -->
    <div class="alert-premium-sica" style="background: linear-gradient(135deg, #f0fbfc 0%, #ffffff 100%); border: 1px solid #cceef4; border-left: 6px solid var(--verde-solidario); border-radius: 16px; padding: 25px; margin-bottom: 30px; box-shadow: 0 10px 25px rgba(0,172,201,0.08); display: flex; align-items: center; gap: 25px; position: relative; overflow: hidden;">
        <div style="flex-grow: 1;">
            <h4 style="margin: 0 0 5px 0; color: var(--azul-fundadores); font-size: 1.3rem; font-weight: 800; letter-spacing: -0.5px;">
                Sincronización Maestra Requerida
            </h4>
            <p style="margin: 0; color: var(--gris-equidad); line-height: 1.5; font-size: 1.05rem;">
                Para garantizar la precisión de cargos y horarios, cargue primero los archivos maestros antes de procesar la asistencia diaria:
            </p>
            <div style="display: flex; flex-wrap: wrap; gap: 12px; margin-top: 15px;">
                <span style="background: rgba(0, 172, 201, 0.05); border: 1.5px solid var(--azul-diversidad); padding: 8px 18px; border-radius: 30px; font-size: 0.95rem; font-weight: 700; color: var(--azul-diversidad); display: flex; align-items: center; gap: 10px;">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg>
                    Personal Administrativo
                </span>
                <span style="background: rgba(0, 172, 201, 0.05); border: 1.5px solid var(--azul-diversidad); padding: 8px 18px; border-radius: 30px; font-size: 0.95rem; font-weight: 700; color: var(--azul-diversidad); display: flex; align-items: center; gap: 10px;">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"></path><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"></path></svg>
                    Docentes
                </span>
            </div>
        </div>
        <div class="hide-mobile" style="border-left: 1px dashed var(--gris-institucional); padding-left: 25px; max-width: 260px;">
            <p style="margin: 0; font-size: 0.9rem; color: var(--gris-equidad); font-style: italic; line-height: 1.4;">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="var(--verde-solidario)" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="display: inline; vertical-align: middle; margin-right: 5px;"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>
                Realice este proceso siempre que existan cambios en la planta de personal institucional.
            </p>
        </div>
    </div>
    <style>
        .spin-svg:hover { animation: spin 2s infinite linear; }
        @keyframes spin { from { transform: rotate(0deg); } to { transform: rotate(360deg); } }
        @media (max-width: 768px) {
            .alert-premium-sica { flex-direction: column; align-items: flex-start; text-align: left; }
            .hide-mobile { display: none; }
        }
    </style>

    <div style="background: #f8f9fa; padding: 25px; border-radius: 12px; margin-bottom: 25px; border: 1px solid #dee2e6; color: #495057;">
        <h4 style="margin-top:0; color: #212529; display: flex; align-items: center; gap: 10px;">
            <i class="fas fa-file-upload"></i> Especificaciones del Archivo
        </h4>
        <div class="flex-responsive" style="margin-top: 15px;">
            <div>
                <strong style="color: var(--ucc-blue);">Formatos Admitidos:</strong><br>
                <span>Excel (<code>.xlsx</code>)</span>
            </div>
            <div>
                <strong style="color: var(--ucc-blue);">Límite de Peso:</strong><br>
                <span>Máximo <strong>50 MB</strong> por archivo</span>
            </div>
            <div>
                <strong style="color: var(--ucc-blue);">Formatos de Fecha:</strong><br>
                <span><code>DD/MM/AAAA</code> o <code>MM/DD/AAAA</code></span>
            </div>
        </div>
    </div>

    <form method="POST" enctype="multipart/form-data" style="border: 2px dashed #ccc; padding: 50px; text-align: center; border-radius: 12px; background: #fff; transition: all 0.3s;" onmouseover="this.style.borderColor='var(--ucc-blue)'" onmouseout="this.style.borderColor='#ccc'">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(generarTokenCsrf()); ?>">
        <div style="text-align: center;">
            <i class="fas fa-magic" style="font-size: 48px; color: var(--ucc-blue); margin-bottom: 15px;"></i><br>
            <label for="archivo_xlsx" style="font-weight: bold; display: block; margin-bottom: 15px; font-size: 1.2rem;">Sube tu archivo Excel (.xlsx) para procesar</label>
            <input type="file" id="archivo_xlsx" name="archivo_xlsx" accept=".xlsx" required style="font-size: 16px; margin: 0 auto; display: block; padding: 15px; border: 1px solid #ddd; border-radius: 6px; width: 100%; max-width: 450px; background: #fafafa;">
            <br>
            <button type="submit" class="btn btn-primary btn-lg" style="padding: 15px 80px; font-weight: bold; margin-top: 10px; box-shadow: 0 4px 6px rgba(0,0,0,0.1);">
                Procesar Ahora
            </button>
        </div>
    </form>
</div>

<?php include 'includes/footer.php';
