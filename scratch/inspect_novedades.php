<?php
require_once __DIR__ . '/../config/db.php';
$stmt = $pdo->query("
    SELECT n.*, e.nombre_completo 
    FROM novedades n 
    JOIN empleados e ON n.id_empleado = e.id 
    ORDER BY n.id DESC 
    LIMIT 10
");
$resultados = $stmt->fetchAll(PDO::FETCH_ASSOC);
echo "Registros encontrados: " . count($resultados) . "\n";
print_r($resultados);
