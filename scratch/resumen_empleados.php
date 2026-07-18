<?php
require_once 'config/db.php';
$res = $pdo->query("SELECT cargo, COUNT(*) as total FROM empleados GROUP BY cargo");
echo "Resumen de empleados por cargo:\n";
$total = 0;
while($row = $res->fetch(PDO::FETCH_ASSOC)) {
    echo "- " . $row['cargo'] . ": " . $row['total'] . "\n";
    $total += $row['total'];
}
echo "TOTAL: $total\n";
?>
