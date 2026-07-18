<?php
require 'config/db.php';
$stmt = $pdo->query("SELECT COUNT(*) FROM empleados WHERE id_horario IS NULL OR id_horario = 0");
echo "Empleados sin horario: " . $stmt->fetchColumn() . "\n";
