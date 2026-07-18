<?php
require_once __DIR__ . '/../config/db.php';
$stmt = $pdo->prepare("SELECT e.id, e.documento, e.nombre_completo, c.nombre as cargo, d.nombre as dependencia
						FROM empleados e
						LEFT JOIN cargos c ON e.id_cargo = c.id
						LEFT JOIN dependencias d ON e.id_dependencia = d.id
						WHERE e.nombre_completo ILIKE ? OR e.documento = '91234903'");
$stmt->execute(['%Andrea Cristina Martinez Ardila%']);
print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
