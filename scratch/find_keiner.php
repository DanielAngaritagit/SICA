<?php
require_once __DIR__ . '/../config/db.php';
$stmt = $pdo->prepare("SELECT e.id, e.documento, c.nombre as cargo FROM empleados e LEFT JOIN cargos c ON e.id_cargo = c.id WHERE e.nombre_completo ILIKE ?");
$stmt->execute(['%Keiner Daniel Bautista Angarita%']);
$data = $stmt->fetch(PDO::FETCH_ASSOC);
print_r($data);
