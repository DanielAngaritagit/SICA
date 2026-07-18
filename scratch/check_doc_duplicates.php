<?php
require_once __DIR__ . '/../config/db.php';
$stmt = $pdo->query("SELECT documento, COUNT(*) FROM empleados GROUP BY documento HAVING COUNT(*) > 1");
$duplicados = $stmt->fetchAll(PDO::FETCH_ASSOC);
echo "Documentos duplicados encontrados: " . count($duplicados) . "\n";
print_r($duplicados);
