<?php
require_once 'config/db.php';
$res = $pdo->query("SELECT character_maximum_length FROM information_schema.columns WHERE table_name = 'empleados' AND column_name = 'cargo'")->fetchColumn();
echo "Longitud columna cargo: " . ($res ?: 'Ilimitado/No encontrado') . "\n";
?>
