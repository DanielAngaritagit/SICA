<?php
/**
 * @project     SICA - Sistema Integrado de Control de Asistencia
 * @author      Keiner Daniel Bautista Angarita
 * @version     1.0.0
 * @description Verificar el contenido de la tabla horarios
 * @license     UCC - Universidad Cooperativa de Colombia sede Bucaramanga
 * @year        2026
 */
require_once __DIR__ . '/../config/db.php';

echo "Contenido de la tabla 'horarios':\n";
$stmt = $pdo->query("SELECT id, nombre FROM horarios ORDER BY id");
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (empty($rows)) {
    echo "La tabla está VACÍA.\n";
} else {
    foreach ($rows as $row) {
        echo "[{$row['id']}] {$row['nombre']}\n";
    }
}

echo "\nÚltimos empleados actualizados (id_horario):\n";
 $stmt = $pdo->query("SELECT e.id, e.nombre_completo, c.nombre as cargo, e.id_horario FROM empleados e LEFT JOIN cargos c ON e.id_cargo = c.id ORDER BY e.id DESC LIMIT 5");
 $emps = $stmt->fetchAll(PDO::FETCH_ASSOC);
foreach ($emps as $e) {
    echo "[{$e['id']}] {$e['nombre_completo']} | Cargo: {$e['cargo']} | ID Horario: " . ($e['id_horario'] ?? 'NULL') . "\n";
}
