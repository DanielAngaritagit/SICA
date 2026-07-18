<?php
require_once 'config/db.php';

try {
    echo "--- Estado Final del Sistema ---\n";
    
    // 1. Cargos duplicados
    $stmt = $pdo->query("SELECT nombre, COUNT(*) FROM cargos GROUP BY nombre HAVING COUNT(*) > 1");
    echo "Cargos con nombres duplicados: " . count($stmt->fetchAll()) . "\n";
    
    // 2. IDs con prefijo ADM-
    $stmt = $pdo->query("SELECT COUNT(*) FROM empleados WHERE documento ILIKE 'ADM-%'");
    echo "Empleados con prefijo 'ADM-' en documento: " . $stmt->fetchColumn() . "\n";
    
    // 3. Empleados sin ID de cargo
    $stmt = $pdo->query("SELECT COUNT(*) FROM empleados WHERE id_cargo IS NULL");
    echo "Empleados sin id_cargo asignado: " . $stmt->fetchColumn() . "\n";

    // 4. Muestra de IDs limpios
    echo "\nMuestra de 5 empleados aleatorios con sus IDs:\n";
    $stmt = $pdo->query("SELECT nombre_completo, documento FROM empleados ORDER BY RANDOM() LIMIT 5");
    while ($r = $stmt->fetch(PDO::FETCH_ASSOC)) {
        echo "- {$r['nombre_completo']} [ID: {$r['documento']}]\n";
    }

} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}
