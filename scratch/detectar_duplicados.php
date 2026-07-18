<?php
require_once __DIR__ . '/../config/db.php';

try {
    echo "--- Buscando nombres duplicados ---\n";
    $sql = "SELECT nombre_completo, COUNT(*) as cantidad 
            FROM empleados 
            GROUP BY nombre_completo 
            HAVING COUNT(*) > 1";
    $duplicados = $pdo->query($sql)->fetchAll();
    
    foreach ($duplicados as $d) {
        echo "Nombre: {$d['nombre_completo']} | Cantidad: {$d['cantidad']}\n";
        
        // Ver detalles de los IDs
        $stmt = $pdo->prepare("SELECT id, id_reloj, documento, created_at FROM empleados WHERE nombre_completo = ?");
        $stmt->execute([$d['nombre_completo']]);
        $detalles = $stmt->fetchAll();
        foreach ($detalles as $det) {
            echo "  -> ID Sistema: {$det['id']} | ID Reloj: {$det['id_reloj']} | Creado: {$det['created_at']}\n";
        }
    }
    
    echo "\nTotal de nombres con duplicados: " . count($duplicados) . "\n";

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
