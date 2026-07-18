<?php
require_once 'config/db.php';
$res = $pdo->query("SELECT cargo, COUNT(*) as total FROM empleados GROUP BY cargo ORDER BY total DESC");
echo "Lista de cargos en DB:\n";
while($row = $res->fetch(PDO::FETCH_ASSOC)) {
    echo "- [" . $row['cargo'] . "] (" . $row['total'] . ")\n";
}
?>
