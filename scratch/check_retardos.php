<?php
require 'config/db.php';
$stmt = $pdo->query("SELECT id_empleado, fecha, hora_e1, hora_s1, hora_e2, hora_s2, es_tarde, es_tarde_pm, t_hora_e1, t_hora_s1, t_hora_e2, t_hora_s2 FROM asistencia WHERE es_tarde = TRUE OR es_tarde_pm = TRUE LIMIT 10");
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

print_r($rows);
