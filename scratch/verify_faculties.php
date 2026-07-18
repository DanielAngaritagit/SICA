<?php
require 'config/db.php';
$stmt = $pdo->query('SELECT * FROM facultades');
while($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo $row['nombre'] . "\n";
}
