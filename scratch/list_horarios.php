<?php
require_once __DIR__ . '/../config/db.php';
$stmt = $pdo->query("SELECT id, nombre, entrada_am, salida_am FROM horarios LIMIT 20");
print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
