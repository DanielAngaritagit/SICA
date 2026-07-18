<?php
require 'config/db.php';
$stmt = $pdo->query("SELECT id_empleado, fecha, hora_e1, hora_s1, hora_e2, hora_s2, es_tarde, es_tarde_pm, t_hora_e1, t_hora_s1, t_hora_e2, t_hora_s2 FROM asistencia LIMIT 10");
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($rows as $a) {
    print_r($a);
    echo "NO MARKS? " . (!$a['hora_e1'] && !$a['hora_e2'] && !$a['hora_s1'] && !$a['hora_s2'] ? 'YES' : 'NO') . "\n";
    echo "--------------------------\n";
}
