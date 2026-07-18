<?php
require_once 'config/db.php';
try {
        $sql = "SELECT h.id, h.nombre, 
            COUNT(e.id) as total_empleados,
            STRING_AGG(DISTINCT c.nombre, ', ') as cargos
            FROM horarios h
            LEFT JOIN empleados e ON h.id = e.id_horario
            LEFT JOIN cargos c ON e.id_cargo = c.id
            GROUP BY h.id, h.nombre
            HAVING COUNT(e.id) > 0
            ORDER BY total_empleados DESC
            LIMIT 15";
    $stmt = $pdo->query($sql);
    echo "Resumen de uso de plantillas:\n\n";
    while ($row = $stmt->fetch()) {
        echo "- " . $row['nombre'] . "\n";
        echo "  TOTAL: " . $row['total_empleados'] . " empleados\n";
        echo "  CARGOS: " . ($row['cargos'] ?: 'Ninguno') . "\n\n";
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
