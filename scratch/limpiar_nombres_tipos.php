<?php
require_once __DIR__ . '/../config/db.php';
try {
    // Limpiar nombres que tengan (ID) al final
    $pdo->exec("UPDATE tipos_novedad SET nombre = 'Recargo dominical' WHERE nombre ILIKE '%Recargo dominical%'");
    $pdo->exec("UPDATE tipos_novedad SET nombre = 'Incapacidad/Permiso Externo' WHERE nombre ILIKE '%Incapacidad/Permiso Externo%'");
    
    // Unificar nombres genéricos creados durante pruebas
    $pdo->exec("UPDATE tipos_novedad SET nombre = regexp_replace(nombre, '^Novedad (.*) \(.*\)$', '\1') WHERE nombre LIKE 'Novedad %'");
    
    echo "Nombres de tipos de novedad limpiados con éxito.\n";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
