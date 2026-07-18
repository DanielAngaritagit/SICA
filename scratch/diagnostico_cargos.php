<?php
require_once 'config/db.php';

try {
    echo "--- Revisión de tabla empleados ---\n";
    $stmt = $pdo->query("SELECT * FROM empleados LIMIT 1");
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($row) {
        echo "Columnas encontradas en 'empleados': " . implode(", ", array_keys($row)) . "\n";
    }

    echo "\n--- Revisión de tabla cargos ---\n";
    $stmt = $pdo->query("SELECT COUNT(*) FROM cargos");
    echo "Total registros en 'cargos': " . $stmt->fetchColumn() . "\n";
    
    $stmt = $pdo->query("SELECT * FROM cargos LIMIT 10");
    while ($cargo = $stmt->fetch(PDO::FETCH_ASSOC)) {
        echo "- ID: {$cargo['id']}, Nombre: {$cargo['nombre']}\n";
    }

    echo "\n--- Registros con inconsistencias (cargo vs id_cargo) ---\n";
    $stmt = $pdo->query("SELECT COUNT(*) FROM empleados WHERE id_cargo IS NULL");
    $count = $stmt->fetchColumn();
    echo "Empleados SIN referencia a 'id_cargo': $count\n";

    if ($count > 0) {
        echo "Ejemplos de empleados sin id_cargo:\n";
        $stmt = $pdo->query("SELECT documento, nombre_completo FROM empleados WHERE id_cargo IS NULL LIMIT 10");
        while ($c = $stmt->fetch(PDO::FETCH_ASSOC)) {
            echo "- {$c['documento']} | {$c['nombre_completo']}\n";
        }
    }

} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}
