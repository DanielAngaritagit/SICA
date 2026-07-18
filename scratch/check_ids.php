<?php
require_once 'config/db.php';

echo "--- Muestra de Asistencia ---\n";
try {
    $stmt = $pdo->query("SELECT * FROM asistencia LIMIT 5");
    while ($row = $stmt->fetch()) {
        print_r($row);
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}

echo "\n--- Muestra de Empleados ---\n";
$stmt = $pdo->query("SELECT id, documento, nombre_completo FROM empleados LIMIT 5");
while ($row = $stmt->fetch()) {
    print_r($row);
}
