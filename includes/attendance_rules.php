<?php
/**
 * Reglas centralizadas de asistencia y tardanza.
 */

function minutes_late(?string $realTime, ?string $expectedTime, int $margenGracia = 0): int
{
    if (empty($realTime) || empty($expectedTime)) {
        return 0;
    }

    $realTs = strtotime($realTime);
    $expectedTs = strtotime($expectedTime);
    if ($realTs === false || $expectedTs === false) {
        return 0;
    }

    $diff = (int) floor(($realTs - $expectedTs) / 60);
    
    // Si la diferencia supera el margen de gracia, se retornan los minutos totales
    // Si está dentro del margen, se retorna 0 (A Tiempo)
    return $diff > $margenGracia ? $diff : 0;
}

function has_excusing_novedad_for_datetime(PDO $pdo, int $idEmpleado, string $fecha, ?string $hora): bool
{
    if (empty($hora)) {
        return false;
    }

    $ts = strtotime($hora);
    if ($ts === false) {
        return false;
    }
    $hora = date('H:i:s', $ts);

    $sql = "SELECT 1
            FROM novedades n
            INNER JOIN tipos_novedad tn ON tn.id = n.id_tipo_novedad
            WHERE n.id_empleado = ?
              AND n.estado = 'activo'
              AND tn.afecta_tardanza = TRUE
              AND ? BETWEEN n.fecha_inicio AND n.fecha_fin
              AND (
                    (n.hora_inicio IS NULL AND n.hora_fin IS NULL)
                    OR (? BETWEEN n.hora_inicio AND n.hora_fin)
                  )
            LIMIT 1";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$idEmpleado, $fecha, $hora]);
    return (bool) $stmt->fetchColumn();
}

function attendance_late_result(
    PDO $pdo,
    int $idEmpleado,
    string $fecha,
    ?string $horaEntradaAm,
    ?string $horaEntradaPm,
    ?string $teoricaAm,
    ?string $teoricaPm,
    int $margenGracia = 0
): array {
    $minAm = minutes_late($horaEntradaAm, $teoricaAm, $margenGracia);
    $minPm = minutes_late($horaEntradaPm, $teoricaPm, $margenGracia);

    if ($minAm > 0 && has_excusing_novedad_for_datetime($pdo, $idEmpleado, $fecha, $horaEntradaAm)) {
        $minAm = 0;
    }
    if ($minPm > 0 && has_excusing_novedad_for_datetime($pdo, $idEmpleado, $fecha, $horaEntradaPm)) {
        $minPm = 0;
    }

    return [
        'minutos_tarde_am' => $minAm,
        'minutos_tarde_pm' => $minPm,
        'es_tarde' => $minAm > 0 ? 1 : 0,
        'es_tarde_pm' => $minPm > 0 ? 1 : 0,
    ];
}
