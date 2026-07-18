<?php
require_once 'config/db.php';

header('Content-Type: text/plain');

try {
    $horarios_count = $pdo->query("SELECT COUNT(*) FROM horarios")->fetchColumn();
    $empleados_total = $pdo->query("SELECT COUNT(*) FROM empleados")->fetchColumn();
    $empleados_con_horario = $pdo->query("SELECT COUNT(*) FROM empleados WHERE id_horario IS NOT NULL")->fetchColumn();
    
    echo "Recuento de Base de Datos:\n";
    echo "--------------------------\n";
    echo "Total Plantillas de Horarios: $horarios_count\n";
    echo "Total Empleados: $empleados_total\n";
    echo "Empleados con Plantilla asignada: $empleados_con_horario\n\n";

    echo "Últimas 5 Plantillas:\n";
    $stmt = $pdo->query("SELECT id, nombre, entrada_am, salida_am FROM horarios ORDER BY id DESC LIMIT 5");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        echo "- ID: {$row['id']} | Nombre: {$row['nombre']} | AM: {$row['entrada_am']} - {$row['salida_am']}\n";
    }

    echo "\nÚltimos 5 Empleados creados:\n";
    $stmt = $pdo->query("SELECT id, nombre_completo, documento, id_horario FROM empleados ORDER BY id DESC LIMIT 5");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        echo "- ID: {$row['id']} | Nombre: {$row['nombre_completo']} | Doc: {$row['documento']} | Horario ID: " . ($row['id_horario'] ?? 'NULL') . "\n";
    }

} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage();
}
