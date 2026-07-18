<?php
require_once __DIR__ . '/../config/db.php';
$stmt = $pdo->prepare("SELECT id, documento, cargo, dependencias FROM empleados WHERE nombre_completo ILIKE ?");
$stmt->execute(['%Cesar Mauricio Rueda Fuentes%']);
$data = $stmt->fetch(PDO::FETCH_ASSOC);
print_r($data);
