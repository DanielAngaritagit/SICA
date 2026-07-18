<?php
require_once 'config/db.php';

echo "--- DIAGNÓSTICO DE DATOS DE ASISTENCIA ---\n";

// 1. Conteo total
$total = $pdo->query("SELECT COUNT(*) FROM asistencia")->fetchColumn();
echo "Total registros en asistencia: $total\n";

// 2. Rango de fechas
$rango = $pdo->query("SELECT MIN(fecha) as min, MAX(fecha) as max FROM asistencia")->fetch();
echo "Rango de fechas en BD: " . ($rango['min'] ?? 'N/A') . " hasta " . ($rango['max'] ?? 'N/A') . "\n";

// 3. Registros por empleado (Top 5)
echo "\nTop 5 empleados con más registros:\n";
$stmt = $pdo->query("SELECT e.nombre_completo, COUNT(*) as cant 
                    FROM asistencia a 
                    JOIN empleados e ON a.id_empleado = e.id 
                    GROUP BY e.id 
                    ORDER BY cant DESC LIMIT 5");
foreach($stmt->fetchAll() as $row) {
    echo "- " . $row['nombre_completo'] . ": " . $row['cant'] . " registros\n";
}

// 4. Conteo por facultad
echo "\nRegistros por Facultad:\n";
$stmt = $pdo->query("SELECT f.nombre, COUNT(a.id) as cant 
                    FROM asistencia a 
                    JOIN empleados e ON a.id_empleado = e.id 
                    LEFT JOIN facultades f ON e.id_facultad = f.id 
                    GROUP BY f.id");
foreach($stmt->fetchAll() as $row) {
    echo "- " . ($row['nombre'] ?? 'Sin Facultad') . ": " . $row['cant'] . "\n";
}

echo "\n--- FIN DIAGNÓSTICO ---\n";
?>
