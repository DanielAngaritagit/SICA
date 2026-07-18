<?php
require_once 'config/db.php';
$stmt = $pdo->query("SELECT COUNT(*) FROM empleados");
echo "Total empleados en BD: " . $stmt->fetchColumn() . "\n";
?>
