<?php
require_once __DIR__ . '/../config/db.php';

try {
    echo "--- Datos del primer docente importado ---\n";
    $emp = $pdo->query("SELECT e.*, c.nombre as cargo_nombre 
                       FROM empleados e 
                       JOIN cargos c ON e.id_cargo = c.id 
                       ORDER BY e.id LIMIT 1")->fetch();
    print_r($emp);
    
    echo "\n--- Horarios semanales del docente ---\n";
    $horarios = $pdo->query("SELECT * FROM horarios_semanales WHERE id_empleado = {$emp['id']} ORDER BY dia_semana")->fetchAll();
    foreach ($horarios as $h) {
        printf("Día %d: %s - %s | %s - %s\n", 
               $h['dia_semana'], $h['entrada_am'], $h['salida_am'], $h['entrada_pm'], $h['salida_pm']);
    }

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
