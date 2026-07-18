<?php
require 'config/db.php';
$stmt = $pdo->prepare("SELECT documento, id_reloj FROM empleados WHERE nombre_completo ILIKE ?");
$stmt->execute(['%EDINSON ANDRES HERNANDEZ TOSCANO%']);
$row = $stmt->fetch(PDO::FETCH_ASSOC);
echo "Nombre: EDINSON ANDRES HERNANDEZ TOSCANO\n";
echo "Documento en BD: " . ($row['documento'] ?? 'N/A') . "\n";
echo "ID Reloj en BD: " . ($row['id_reloj'] ?? 'N/A') . "\n";
