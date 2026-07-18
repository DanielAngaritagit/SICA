<?php
require 'config/db.php';
$stmt = $pdo->query('SELECT nombre_completo, cargo, dependencia, facultad FROM empleados WHERE cargo IS NOT NULL OR dependencia IS NOT NULL OR facultad IS NOT NULL LIMIT 5');
print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
?>
