<?php
require 'config/db.php';
$stmt = $pdo->query('SELECT * FROM horarios');
$res = $stmt->fetchAll(PDO::FETCH_ASSOC);
print_r($res);
