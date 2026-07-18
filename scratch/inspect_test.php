<?php
require_once 'config/db.php';
$stmt = $pdo->query("SELECT id, nombre_completo, documento FROM empleados WHERE nombre_completo LIKE '%Dora Milena%'");
print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
