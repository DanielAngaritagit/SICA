<?php
require_once __DIR__ . '/../config/db.php';
$stmt = $pdo->query("SELECT e.id, e.documento, e.nombre_completo, c.nombre as cargo, d.nombre as dependencia
					  FROM empleados e
					  LEFT JOIN cargos c ON e.id_cargo = c.id
					  LEFT JOIN dependencias d ON e.id_dependencia = d.id
					  WHERE COALESCE(c.nombre, '') ~ '^[0-9]+$' OR COALESCE(d.nombre, '') ~ ':[0-9]+'");
$afectados = $stmt->fetchAll(PDO::FETCH_ASSOC);
echo "Total afectados: " . count($afectados) . "\n";
print_r(array_slice($afectados, 0, 10));
