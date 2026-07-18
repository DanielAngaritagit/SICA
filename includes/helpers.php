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
 * @description Funciones auxiliares y de seguridad del sistema SICA
 * @license     UCC - Universidad Cooperativa de Colombia sede Bucaramanga
 * @year        2026
 */

/**
 * Sanitiza una entrada de texto o arreglo para evitar XSS y limpiar espacios.
 * @param mixed $data
 * @return mixed
 */
function clean_input($data) {
    if (is_array($data)) {
        return array_map('clean_input', $data);
    }
    if ($data === null) return '';
    $data = trim($data);
    $data = stripslashes($data);
    // ENT_QUOTES para manejar comillas simples y dobles, UTF-8 para compatibilidad universal
    return htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
}

/**
 * Sanitiza y valida un email.
 * @param string $email
 * @return string|false
 */
function clean_email($email) {
    $email = filter_var(trim($email), FILTER_SANITIZE_EMAIL);
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

/**
 * Sanitiza un entero.
 * @param mixed $int
 * @return int
 */
function clean_int($int) {
    return (int) filter_var($int, FILTER_SANITIZE_NUMBER_INT);
}

/**
 * Convierte una hora en formato de 24 horas (HH:MM:SS o HH:MM) a formato de 12 horas (hh:mm AM/PM).
 * Devuelve '--:--' si la cadena está vacía o es nula.
 *
 * @param string|null $time Hora en formato de 24 horas.
 * @return string Hora formateada.
 */
function format_time_12h($time)
{
    if (empty($time) || $time === '00:00:00' || $time === '00:00') {
        return '--:--';
    }

    // Convertir a timestamp y luego a formato
    $timestamp = strtotime($time);
    if ($timestamp === false) {
        return '--:--';
    }

    $formatted = date('g:i A', $timestamp);
    return str_replace(['AM', 'PM'], ['A.M.', 'P.M.'], $formatted);
}

require_once __DIR__ . '/attendance_rules.php';

/**
 * Calcula el estado detallado de una asistencia basado en los horarios programados.
 * Permite múltiples estados simultáneos (ej. RETRASO e INCOMPLETA).
 * 
 * @param array $asistencia Fila de la tabla asistencia con horas marcadas.
 * @param array $horario Horarios programados (entrada_am, salida_am, etc).
 * @param PDO|null $pdo Objeto de conexión para verificar novedades (opcional).
 * @return array [estados, clases, minutos_am, minutos_pm, incompleta, es_retraso, estado_principal, clase_principal]
 */
function calcular_estado_asistencia($asistencia, $horario, ?PDO $pdo = null) {
    $e_am = $horario['entrada_am'] ?? null;
    $s_am = $horario['salida_am'] ?? null;
    $e_pm = $horario['entrada_pm'] ?? null;
    $s_pm = $horario['salida_pm'] ?? null;

    $has_e1 = !empty($asistencia['hora_e1']) && $asistencia['hora_e1'] !== '00:00:00';
    $has_s1 = !empty($asistencia['hora_s1']) && $asistencia['hora_s1'] !== '00:00:00';
    $has_e2 = !empty($asistencia['hora_e2']) && $asistencia['hora_e2'] !== '00:00:00';
    $has_s2 = !empty($asistencia['hora_s2']) && $asistencia['hora_s2'] !== '00:00:00';

    $estados = [];
    $clases = [];
    $incompleta = false;
    $minutos_tarde_am = 0;
    $minutos_tarde_pm = 0;
    $es_retraso = false;

    // 1. Detección de Ausencia Total
    if (!$has_e1 && !$has_s1 && !$has_e2 && !$has_s2) {
        return [
            'estados' => ['AUSENCIA'],
            'clases' => ['badge-absent'],
            'estado' => 'AUSENCIA',
            'clase' => 'badge-absent',
            'minutos_am' => 0,
            'minutos_pm' => 0,
            'incompleta' => false,
            'es_retraso' => false
        ];
    }

    // 2. Detección de Turnos Incompletos (Pares rotos o bloques faltantes)
    // Regla: Si hay horario programado en un bloque, DEBE haber marca de entrada y salida.
    
    // Bloque AM
    if ($e_am) {
        if (!$has_e1 || !$has_s1) {
            // Si tiene salida pero no entrada, o viceversa, o nada (pero hay actividad en otros bloques)
            $incompleta = true;
        }
    }

    // Bloque PM
    if ($e_pm) {
        if (!$has_e2 || !$has_s2) {
            $incompleta = true;
        }
    }

    // Doble validación: Si marcó algo pero le falta su contraparte
    if (($has_e1 xor $has_s1) || ($has_e2 xor $has_s2)) {
        $incompleta = true;
    }

    // 3. Cálculo de Retrasos
    $margen = 0; // Cero tolerancia
    
    if ($pdo) {
        $res = attendance_late_result($pdo, (int)$asistencia['id_empleado'], $asistencia['fecha'], $asistencia['hora_e1'], $asistencia['hora_e2'], $e_am, $e_pm, $margen);
        $minutos_tarde_am = $res['minutos_tarde_am'];
        $minutos_tarde_pm = $res['minutos_tarde_pm'];
        $es_retraso = ($res['es_tarde'] || $res['es_tarde_pm']);
    } else {
        $minutos_tarde_am = minutes_late($asistencia['hora_e1'], $e_am, $margen);
        $minutos_tarde_pm = minutes_late($asistencia['hora_e2'], $e_pm, $margen);
        $es_retraso = ($minutos_tarde_am > 0 || $minutos_tarde_pm > 0);
    }

    if ($es_retraso) {
        $estados[] = 'RETRASO';
        $clases[] = 'badge-late';
    } else {
        $estados[] = 'A TIEMPO';
        $clases[] = 'badge-ok';
    }

    // 2. Detección de Turnos Incompletos
    if ($incompleta) {
        $estados[] = 'INCOMPLETA';
        $clases[] = 'badge-warning';
    }

    return [
        'estados' => $estados,
        'clases' => $clases,
        'estado' => implode(' / ', $estados),
        'clase' => $clases[0],
        'minutos_am' => $minutos_tarde_am,
        'minutos_pm' => $minutos_tarde_pm,
        'incompleta' => $incompleta,
        'es_retraso' => $es_retraso
    ];
}

/**
 * Valida si un texto es apto para ser un nombre de catálogo (Cargo, Dependencia, Facultad).
 * Filtra basura como números puros, horas, fechas o cadenas demasiado cortas.
 * 
 * @param string|null $texto
 * @return bool
 */
function es_dato_valido_catalogo($texto) {
    if (empty($texto)) return false;
    $texto = trim($texto);
    
    // 1. No permitir solo números (documentos)
    if (preg_match('/^[0-9]+$/', $texto)) return false;
    
    // 2. No permitir formatos de hora (9.00 Am, 12:00, etc)
    if (preg_match('/^[0-9]{1,2}[:\.][0-9]{2}/i', $texto)) return false;
    
    // 3. No permitir formatos de fecha (1970-01-01, etc)
    if (preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}/', $texto)) return false;
    
    // 4. No permitir nombres absurdamente cortos (ej. "-", ".", "A")
    if (strlen($texto) < 2) return false;
    
    // 5. No permitir palabras clave de encabezados de Excel conocidos
    $blackList = ['ingreso', 'salida', 'entrada', 'hora', 'fecha', 'id', 'documento'];
    foreach ($blackList as $word) {
        if (strtolower($texto) === $word) return false;
    }
    
    return true;
}

/**
 * Obtiene las iniciales de un nombre completo.
 * @param string $name
 * @return string
 */
function get_initials($name) {
    $words = explode(' ', trim($name));
    $initials = '';
    $count = 0;
    foreach ($words as $w) {
        if ($count >= 2) break;
        if (!empty($w)) {
            $initials .= strtoupper($w[0]);
            $count++;
        }
    }
    return $initials ?: '??';
}

/**
 * Genera un color hexadecimal consistente basado en un string (nombre).
 * @param string $str
 * @return string
 */
function get_avatar_color($str) {
    $hash = md5($str);
    // Usar los primeros 6 caracteres del hash para un color, 
    // pero asegurarnos de que no sea demasiado claro para que el texto blanco resalte.
    // O mejor, usar una paleta predefinida de la UCC para consistencia.
    $palette = [
        '#00acc9', // Azul Diversidad
        '#80ba27', // Verde Solidario
        '#132740', // Azul Fundadores
        '#5f5e5e', // Gris Equidad
        '#008fa6', // Azul oscuro
        '#6a9c1d', // Verde oscuro
    ];
    
    $index = hexdec(substr($hash, 0, 2)) % count($palette);
    return $palette[$index];
}

/**
 * Indica si un dispositivo debe ser ignorado para los reportes de asistencia.
 *
 * @param string|null $dispositivo
 * @return bool
 */
function esDispositivoIgnorado($dispositivo)
{
    if (empty($dispositivo)) {
        return false;
    }

    $dispositivo = trim($dispositivo);
    $patronesIgnorados = [
        'SALA RIMEL_Puerta1_Lector de tarjetas de entrada1',
        'SALA RIMEL',
        'SALA RYMEL'
    ];

    foreach ($patronesIgnorados as $patron) {
        if (stripos($dispositivo, $patron) !== false) {
            return true;
        }
    }

    return false;
}

/**
 * Normaliza un nombre para comparación ultra-flexible.
 *
 * @project     SICA - Sistema Integrado de Control de Asistencia
 * @author      Keiner Daniel Bautista Angarita
 * @version     1.0.0
 * @year        2026
 */
if (!function_exists('normalizarNombreSync')) {
    function normalizarNombreSync($nombre) {
        if (!$nombre) return '';
        $nombre = mb_convert_encoding($nombre, 'UTF-8', 'auto');
        $nombre = strtr($nombre, [
            'á'=>'a','é'=>'e','í'=>'i','ó'=>'o','ú'=>'u','ñ'=>'n',
            'Á'=>'A','É'=>'E','Í'=>'I','Ó'=>'O','Ú'=>'U','Ñ'=>'N','ü'=>'u','Ü'=>'U'
        ]);
        $nombre = preg_replace('/[^A-Za-z0-9 ]/', ' ', $nombre);
        $nombre = preg_replace('/\s+/', ' ', $nombre);
        return strtoupper(trim($nombre));
    }
}

/**
 * Busca un empleado en la base de datos a partir de su ID de reloj
 * o de manera flexible por su nombre para evitar duplicaciones.
 * Nunca utiliza el número de documento/cédula para el emparejamiento.
 *
 * @project     SICA - Sistema Integrado de Control de Asistencia
 * @author      Keiner Daniel Bautista Angarita
 * @version     1.0.0
 * @year        2026
 */
if (!function_exists('buscarEmpleadoPorIdONombre')) {
    function buscarEmpleadoPorIdONombre($pdo, $id_val, $nombre_excel = null) {
        if (empty($id_val) && empty($nombre_excel)) return null;

        $id_clean = trim(strval($id_val));

        // 1. Buscar por ID de Reloj en la tabla de vínculos relacionales empleado_relojes
        if (!empty($id_clean)) {
            $stmt = $pdo->prepare("SELECT e.* FROM empleados e JOIN empleado_relojes er ON e.id = er.id_empleado WHERE er.id_reloj = ? OR LOWER(er.id_reloj) = LOWER(?)");
            $stmt->execute([$id_clean, $id_clean]);
            $empleado = $stmt->fetch();
            if ($empleado) return $empleado;
        }

        // 2. Buscar por columna id_reloj directo en la tabla empleados (solo si existe la columna)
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

        // 3. Nunca buscar por documento/identidad para evitar emparejamientos por número de cédula.
        //    Sólo usamos ID de reloj y nombre para identificar al empleado.

        // 4. Si no se encuentra por ID, buscar de manera flexible por nombre (último recurso)
        if (!empty($nombre_excel)) {
            $nombre_fmt = mb_convert_case(trim($nombre_excel), MB_CASE_TITLE, "UTF-8");
            
            // 4.1 Coincidencia exacta normalizada (sin tildes ni mayúsculas/minúsculas)
            $stmt = $pdo->prepare("SELECT * FROM empleados WHERE translate(LOWER(nombre_completo), 'áéíóúüñäëïöü', 'aeiouunaeiou') = translate(LOWER(?), 'áéíóúüñäëïöü', 'aeiouunaeiou')");
            $stmt->execute([$nombre_fmt]);
            $empleado = $stmt->fetch();

            // 4.2 Coincidencia flexible de palabras en base de datos
            if (!$empleado) {
                $stmtAll = $pdo->query("SELECT * FROM empleados WHERE estado = 'activo'");
                $empleados = $stmtAll->fetchAll();

                $norm_excel = normalizarNombreSync($nombre_excel);
                $words_excel = array_filter(explode(' ', $norm_excel), function($w) { return strlen($w) > 2; });

                $bestMatch = null;
                $bestScore = 0;

                foreach ($empleados as $emp) {
                    $norm_bd = normalizarNombreSync($emp['nombre_completo']);
                    $words_bd = array_filter(explode(' ', $norm_bd), function($w) { return strlen($w) > 2; });

                    // Intersección de palabras: ver si al menos 2 palabras coinciden y representan la mayoría del nombre
                    $intersection = array_intersect($words_bd, $words_excel);
                    if (count($intersection) >= 2 && (count($intersection) == count($words_excel) || count($intersection) == count($words_bd))) {
                        $bestMatch = $emp;
                        break;
                    }

                    // Porcentaje de similitud
                    similar_text($norm_excel, $norm_bd, $percent);
                    if ($percent > $bestScore) {
                        $bestScore = $percent;
                        $bestMatch = $emp;
                    }
                }

                if ($bestMatch && ($bestScore >= 75 || (isset($intersection) && count($intersection) >= 2))) {
                    $empleado = $bestMatch;
                }
            }

            // Si se encontró por nombre, vincular el ID de reloj para futuras búsquedas directas
            if ($empleado && !empty($id_clean)) {
                try {
                    // Vincular en empleado_relojes
                    $stmtLink = $pdo->prepare("INSERT INTO empleado_relojes (id_empleado, id_reloj) 
                                               SELECT ?, ? WHERE NOT EXISTS (SELECT 1 FROM empleado_relojes WHERE id_reloj = ?)");
                    $stmtLink->execute([$empleado['id'], $id_clean, $id_clean]);

                    // Actualizar columna id_reloj si está vacía
                    if (empty($empleado['id_reloj'])) {
                        $stmtUp = $pdo->prepare("UPDATE empleados SET id_reloj = ? WHERE id = ?");
                        $stmtUp->execute([$id_clean, $empleado['id']]);
                        $empleado['id_reloj'] = $id_clean;
                    }
                } catch (Exception $e) {
                    // Ignorar errores menores en vinculación (ej: clave única duplicada de reloj)
                }
            }
        }

        return $empleado ?: null;
    }
}

/**
 * ====================================================================
 * FUNCIONES DE CÁLCULO DE MÉTRICAS DE ASISTENCIA (v2.0)
 * ====================================================================
 * Dos enfoques disponibles:
 * - calcular_metricas_por_registros: Basado en eventos/registros
 * - calcular_metricas_por_empleados: Basado en empleados únicos
 */

/**
 * OPCIÓN A: Calcular métricas basadas en REGISTROS/EVENTOS
 * 
 * Útil cuando: El período tiene múltiples días y quieres analizar tendencias
 * Base de Porcentajes: Total de registros de asistencia
 * 
 * @param array $stats Array con conteos: ['tardes', 'sin_marca', 'a_tiempo', 'ausencias']
 * @param array $options Opciones: ['decimales' => 2]
 * @return array Métricas calculadas
 */
function calcular_metricas_por_registros(array $stats, array $options = []): array {
    $decimales = $options['decimales'] ?? 2;
    
    // Base: suma de todos los eventos
    $total_registros = $stats['tardes'] + $stats['sin_marca'] + $stats['a_tiempo'] + $stats['ausencias'];
    
    if ($total_registros === 0) {
        return [
            'total' => 0,
            'tipo_calculo' => 'por_registros',
            'base_descriptiva' => 'Total de Registros',
            'pct_tardes' => 0,
            'pct_incompletas' => 0,
            'pct_a_tiempo' => 0,
            'pct_ausencias' => 0,
            'tasa_impuntualidad' => 0,
            'formula_impuntualidad' => 'Llegadas Tarde / Total Registros'
        ];
    }
    
    return [
        'total' => $total_registros,
        'tipo_calculo' => 'por_registros',
        'base_descriptiva' => 'Total de Registros',
        'pct_tardes' => round(($stats['tardes'] / $total_registros) * 100, $decimales),
        'pct_incompletas' => round(($stats['sin_marca'] / $total_registros) * 100, $decimales),
        'pct_a_tiempo' => round(($stats['a_tiempo'] / $total_registros) * 100, $decimales),
        'pct_ausencias' => round(($stats['ausencias'] / $total_registros) * 100, $decimales),
        'tasa_impuntualidad' => round(($stats['tardes'] / $total_registros) * 100, $decimales),
        'formula_impuntualidad' => 'Llegadas Tarde / Total Registros = ' . 
                                   $stats['tardes'] . ' / ' . $total_registros
    ];
}

/**
 * OPCIÓN B: Calcular métricas basadas en EMPLEADOS ÚNICOS
 * 
 * Útil cuando: Necesitas KPIs de RR.HH. (cuántos empleados tuvieron problemas)
 * Base de Porcentajes: Empleados únicos en la plantilla activa
 * 
 * @param PDO $pdo Conexión a base de datos
 * @param array $empleados_con_tardanza Array de IDs de empleados con tardanza
 * @param array $empleados_con_incompletas Array de IDs de empleados con incompletas
 * @param array $empleados_con_ausencias Array de IDs de empleados con ausencias
 * @param array $opciones ['decimales' => 2, 'excluir_ausencias' => false]
 * @return array Métricas calculadas
 */
function calcular_metricas_por_empleados(
    PDO $pdo,
    array $empleados_con_tardanza,
    array $empleados_con_incompletas,
    array $empleados_con_ausencias,
    array $opciones = []
): array {
    $decimales = $opciones['decimales'] ?? 2;
    $excluir_ausencias = $opciones['excluir_ausencias'] ?? false;
    
    // Total de empleados activos
    $stmt = $pdo->query("SELECT COUNT(*) FROM empleados WHERE estado = 'activo'");
    $total_empleados = (int) $stmt->fetchColumn();
    
    if ($total_empleados === 0) {
        return [
            'total' => 0,
            'tipo_calculo' => 'por_empleados',
            'base_descriptiva' => 'Total de Empleados Activos',
            'empleados_con_tardanza' => 0,
            'empleados_con_incompletas' => 0,
            'empleados_con_ausencias' => 0,
            'pct_tardes' => 0,
            'pct_incompletas' => 0,
            'pct_ausencias' => 0,
            'tasa_impuntualidad' => 0,
            'formula_impuntualidad' => 'Empleados con Tardanza / Total Empleados'
        ];
    }
    
    $emp_tardes = count(array_unique($empleados_con_tardanza));
    $emp_incompletas = count(array_unique($empleados_con_incompletas));
    $emp_ausencias = count(array_unique($empleados_con_ausencias));
    
    // Base de cálculo (con opción de excluir ausentes)
    $base_calculo = $excluir_ausencias 
        ? $total_empleados - $emp_ausencias 
        : $total_empleados;
    
    if ($base_calculo <= 0) {
        $base_calculo = 1; // Evitar división por cero
    }
    
    return [
        'total' => $total_empleados,
        'tipo_calculo' => 'por_empleados',
        'base_descriptiva' => 'Total de Empleados Activos',
        'empleados_con_tardanza' => $emp_tardes,
        'empleados_con_incompletas' => $emp_incompletas,
        'empleados_con_ausencias' => $emp_ausencias,
        'pct_tardes' => round(($emp_tardes / $base_calculo) * 100, $decimales),
        'pct_incompletas' => round(($emp_incompletas / $base_calculo) * 100, $decimales),
        'pct_ausencias' => round(($emp_ausencias / $total_empleados) * 100, $decimales),
        'tasa_impuntualidad' => round(($emp_tardes / $base_calculo) * 100, $decimales),
        'formula_impuntualidad' => 'Empleados con Tardanza / (' . 
                                   $base_calculo . ' = Total ' . 
                                   ($excluir_ausencias ? '- Ausentes' : '') . ')'
    ];
}

/**
 * Calcular tasa de impuntualidad avanzada
 * 
 * Soporta múltiples fórmulas según contexto empresarial
 * 
 * @param int $registros_tardes Cantidad de registros con tardanza
 * @param int $total_registros Total de registros en el período
 * @param int $total_empleados Total de empleados activos (opcional)
 * @param int $ausencias Cantidad de ausencias (opcional)
 * @param string $formula 'basico', 'sobre_asistencias', 'sobre_empleados'
 * @return array Tasa y fórmula utilizada
 */
function calcular_tasa_impuntualidad(
    int $registros_tardes,
    int $total_registros,
    int $total_empleados = 0,
    int $ausencias = 0,
    string $formula = 'basico'
): array {
    $resultado = [
        'tasa' => 0,
        'formula' => '',
        'descripcion' => ''
    ];
    
    if ($total_registros === 0 && $total_empleados === 0) {
        return $resultado;
    }
    
    switch ($formula) {
        case 'basico':
            // Impuntualidad = Llegadas Tarde / Total Registros
            $base = $total_registros ?: 1;
            $resultado['tasa'] = round(($registros_tardes / $base) * 100, 2);
            $resultado['formula'] = 'Registros_Tarde / Total_Registros';
            $resultado['descripcion'] = 'Porcentaje de eventos de tardanza sobre total de registros';
            break;
            
        case 'sobre_asistencias':
            // Impuntualidad = Llegadas Tarde / (Total - Ausencias)
            // Mide tardanza solo entre quienes asistieron
            $asistencias = ($total_registros - $ausencias) ?: 1;
            $resultado['tasa'] = round(($registros_tardes / $asistencias) * 100, 2);
            $resultado['formula'] = 'Registros_Tarde / (Total_Registros - Ausencias)';
            $resultado['descripcion'] = 'Porcentaje de tardanzas sobre empleados que asistieron';
            break;
            
        case 'sobre_empleados':
            // Impuntualidad = Empleados_con_Tardanza / Total_Empleados
            // Requiere conteo de empleados únicos con tardanza
            $base = $total_empleados ?: 1;
            $resultado['tasa'] = round(($registros_tardes / $base) * 100, 2);
            $resultado['formula'] = 'Empleados_con_Tardanza / Total_Empleados';
            $resultado['descripcion'] = 'Porcentaje de empleados que tuvieron al menos una tardanza';
            break;
            
        default:
            return $resultado;
    }
    
    return $resultado;
}
?>

