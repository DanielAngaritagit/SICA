<?php
require_once 'config/db.php';
$q = $pdo->query("SELECT * FROM empleados LIMIT 1");
$row = $q->fetch(PDO::FETCH_ASSOC);
echo "Columnas en empleados:\n";
print_r(array_keys($row));
?>
