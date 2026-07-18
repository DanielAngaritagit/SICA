<?php
/**
 * @project     SICA - Sistema Integrado de Control de Asistencia
 * @author      Keiner Daniel Bautista Angarita
 * @version     1.0.0
 * @description API interna para consulta de horarios por empleado y fecha
 * @license     UCC - Universidad Cooperativa de Colombia sede Bucaramanga
 * @year        2026
 */

/**
 *   ____              _      _ 
 *  |  _ \  __ _ _ __ (_) ___| |
 *  | | | |/ _` | '_ \| |/ _ \ |
 *  | |_| | (_| | | | | |  __/ |
 *  |____/ \__,_|_| |_|_|\___|_|
 *  
 *  Desarrollado por Keiner Daniel Bautista Angarita
 */

require_once 'config/db.php';
require_once 'includes/auth.php';
require_once 'includes/helpers.php';

// Solo accesible para roles administrativos
if (!hasRole(['super_admin', 'admin', 'rrhh'])) {
    header('HTTP/1.1 403 Forbidden');
    echo json_encode(['error' => 'Acceso denegado']);
    exit;
}

header('Content-Type: application/json');

if (!isset($_GET['id_empleado']) || !isset($_GET['fecha'])) {
    echo json_encode(['error' => 'Faltan parámetros']);
    exit;
}

$id_empleado = $_GET['id_empleado'];
$fecha = $_GET['fecha'];

try {
    // Determinar día de la semana (1=Lunes, 7=Domingo)
    $dia_semana = date('N', strtotime($fecha));

    // Consulta mejorada: Prioriza Novedad de Turno > Horario Individual > Horario Semanal > Horario General
    $sql = "SELECT COALESCE(hn.nombre, h.nombre, 'Horario Personalizado/Semanal') as nombre, 
            COALESCE(hn.entrada_am, eh.entrada_am, hs.entrada_am, h.entrada_am) as entrada_am, 
            COALESCE(hn.salida_am, eh.salida_am, hs.salida_am, h.salida_am) as salida_am, 
            COALESCE(hn.entrada_pm, eh.entrada_pm, hs.entrada_pm, h.entrada_pm) as entrada_pm, 
            COALESCE(hn.salida_pm, eh.salida_pm, hs.salida_pm, h.salida_pm) as salida_pm 
            FROM empleados e
            LEFT JOIN horarios h ON e.id_horario = h.id
            LEFT JOIN horarios_semanales hs ON e.id = hs.id_empleado AND hs.dia_semana = ?
            LEFT JOIN empleado_horarios eh ON e.id = eh.id_empleado AND ? BETWEEN eh.fecha_inicio AND eh.fecha_fin
            LEFT JOIN novedades n ON n.id_empleado = e.id AND n.estado = 'activo' AND n.id_horario_asignado IS NOT NULL AND ? BETWEEN n.fecha_inicio AND n.fecha_fin
            LEFT JOIN horarios hn ON n.id_horario_asignado = hn.id
            WHERE e.id = ?";
            
    $stmtEH = $pdo->prepare($sql);
    $stmtEH->execute([$dia_semana, $fecha, $fecha, $id_empleado]);
    $horario = $stmtEH->fetch(PDO::FETCH_ASSOC);

    if ($horario) {
        // Formatear tiempos para que no devuelva NULL sino cadenas vacías si no hay
        $response = [
            'nombre' => $horario['nombre'],
            'am' => [
                'entrada' => $horario['entrada_am'] ? format_time_12h($horario['entrada_am']) : null,
                'salida' => $horario['salida_am'] ? format_time_12h($horario['salida_am']) : null
            ],
            'pm' => [
                'entrada' => $horario['entrada_pm'] ? format_time_12h($horario['entrada_pm']) : null,
                'salida' => $horario['salida_pm'] ? format_time_12h($horario['salida_pm']) : null
            ]
        ];
        echo json_encode($response);
    } else {
        echo json_encode(['error' => 'El empleado no tiene un horario asignado para esta fecha.']);
    }
} catch (PDOException $e) {
    echo json_encode(['error' => 'Error de base de datos']);
}
