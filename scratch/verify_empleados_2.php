<?php
require 'config/db.php';
$stmt = $pdo->query("SELECT nombre_completo, cargo, dependencia, facultad FROM empleados WHERE dependencia IS NOT NULL OR facultad IS NOT NULL LIMIT 5");
$res = $stmt->fetchAll(PDO::FETCH_ASSOC);
if(count($res) == 0) echo "None found with Dependencia or Facultad!\n";
else print_r($res);

$stmt2 = $pdo->query("SELECT count(*) FROM empleados WHERE dependencia IS NOT NULL OR facultad IS NOT NULL");
echo "Total with Dep or Fac: " . $stmt2->fetchColumn() . "\n";
?>
