<?php
require_once __DIR__ . '/../config/db.php';

try {
    $stmt = $pdo->query("SELECT id, nombre_completo, documento, id_reloj, created_at 
                         FROM empleados 
                         WHERE nombre_completo ILIKE '%Administrativo%' 
                         ORDER BY id DESC");
    echo "EMPLEADOS CON NOMBRE 'Administrativo':\n";
    foreach ($stmt->fetchAll() as $row) {
        printf("  ID: %d | Doc: %s | Reloj: %s | Nombre: %s | Creado: %s\n", 
            $row['id'], $row['documento'], $row['id_reloj'], $row['nombre_completo'], $row['created_at']);
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
