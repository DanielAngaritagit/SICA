<?php
require_once __DIR__ . '/../config/db.php';

try {
    $q = $pdo->query("SELECT pg_get_constraintdef(oid) FROM pg_constraint WHERE conname = 'empleados_estado_check'");
    echo "Definición de restricción: " . $q->fetchColumn() . "\n";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
