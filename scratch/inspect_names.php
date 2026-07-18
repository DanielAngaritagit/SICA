<?php
require_once 'config/db.php';
$stmt = $pdo->query("SELECT id, nombre_completo, documento, cargo FROM empleados ORDER BY id ASC");
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
foreach($rows as $row) {
    if (strlen(trim($row['nombre_completo'])) < 5 || strpos(strtolower($row['nombre_completo']), 'horario') !== false) {
        echo "WEIRD: " . $row['nombre_completo'] . "\n";
    }
}
echo "Number of employees: " . count($rows) . "\n";
$counter = 0;
foreach($rows as $row) {
    echo $row['nombre_completo'] . "\n";
    if (++$counter > 300) break;
}
