<?php
require 'config/db.php';
$stmt = $pdo->query("SELECT a.id_empleado, a.hora_e1, h.entrada_am FROM asistencia a JOIN empleados e ON a.id_empleado = e.id JOIN horarios h ON e.id_horario = h.id WHERE a.hora_e1 > h.entrada_am LIMIT 10");
print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
