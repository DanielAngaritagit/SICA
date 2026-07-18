<?php
require 'config/db.php';
require 'includes/attendance_rules.php';

echo "Recalculando tardanzas...\n";

$stmt = $pdo->query("SELECT a.id, a.id_empleado, a.fecha, a.hora_e1, a.hora_e2, 
                            COALESCE(a.t_hora_e1, h.entrada_am) as e_am,
                            COALESCE(a.t_hora_e2, h.entrada_pm) as e_pm
                     FROM asistencia a
                     JOIN empleados e ON a.id_empleado = e.id
                     LEFT JOIN horarios h ON e.id_horario = h.id");

$count = 0;
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $res = attendance_late_result(
        $pdo, 
        $row['id_empleado'], 
        $row['fecha'], 
        $row['hora_e1'], 
        $row['hora_e2'], 
        $row['e_am'], 
        $row['e_pm']
    );
    
    // Solo actualizar si hay cambios reales en tardanza
    $updateStmt = $pdo->prepare("UPDATE asistencia SET 
        es_tarde = ?, es_tarde_pm = ?, 
        minutos_tarde_am = ?, minutos_tarde_pm = ? 
        WHERE id = ?");
    $updateStmt->execute([
        $res['es_tarde'], $res['es_tarde_pm'],
        $res['minutos_tarde_am'], $res['minutos_tarde_pm'],
        $row['id']
    ]);
    if ($res['es_tarde'] || $res['es_tarde_pm']) {
        $count++;
    }
}

echo "Proceso terminado. Registros con tardanza encontrados y actualizados: $count\n";
