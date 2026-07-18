<?php
require_once 'config/db.php';
$stmt = $pdo->query("SELECT COUNT(*) FROM empleados WHERE documento LIKE '%ADM%'");
echo "Restantes con ADM: " . $stmt->fetchColumn() . "\n";

$stmt = $pdo->query("SELECT documento, nombre_completo FROM empleados LIMIT 10");
echo "\nMuestra de IDs actuales:\n";
while ($r = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo "- {$r['documento']} | {$r['nombre_completo']}\n";
}
