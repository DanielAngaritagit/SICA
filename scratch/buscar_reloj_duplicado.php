<?php
require_once __DIR__ . '/../config/db.php';

try {
    echo "=== BUSCANDO VÍNCULOS PARA RELOJ '754819' ===\n";
    $stmt = $pdo->prepare("SELECT er.id, er.id_empleado, er.id_reloj, e.nombre_completo, e.documento 
                           FROM empleado_relojes er 
                           LEFT JOIN empleados e ON er.id_empleado = e.id 
                           WHERE er.id_reloj = ?");
    $stmt->execute(['754819']);
    foreach ($stmt->fetchAll() as $row) {
        printf("  RelLink ID: %d | Emp ID: %d | Reloj: %s | Nombre: %s | Doc: %s\n", 
            $row['id'], $row['id_empleado'], $row['id_reloj'], $row['nombre_completo'], $row['documento']);
    }
    
    echo "\n=== BUSCANDO EMPLEADO CON DOCUMENTO '754819' ===\n";
    $stmt2 = $pdo->prepare("SELECT id, nombre_completo, documento, id_reloj FROM empleados WHERE documento = ?");
    $stmt2->execute(['754819']);
    foreach ($stmt2->fetchAll() as $row2) {
        printf("  Emp ID: %d | Doc: %s | Reloj: %s | Nombre: %s\n", 
            $row2['id'], $row2['documento'], $row2['id_reloj'], $row2['nombre_completo']);
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
