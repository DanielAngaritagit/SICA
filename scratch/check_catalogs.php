<?php
require_once 'config/db.php';
echo "FACULTADES:\n";
print_r($pdo->query("SELECT * FROM facultades")->fetchAll(PDO::FETCH_ASSOC));
echo "\nDEPENDENCIAS:\n";
print_r($pdo->query("SELECT * FROM dependencias")->fetchAll(PDO::FETCH_ASSOC));
echo "\nCARGOS:\n";
print_r($pdo->query("SELECT * FROM cargos")->fetchAll(PDO::FETCH_ASSOC));
?>
