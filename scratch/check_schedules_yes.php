<?php
require 'config/db.php';
$stmt = $pdo->query("SELECT id, nombre_completo, id_horario FROM empleados WHERE id_horario IS NOT NULL AND id_horario != 0 LIMIT 10");
print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
