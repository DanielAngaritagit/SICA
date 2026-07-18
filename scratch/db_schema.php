<?php
require_once 'config/db.php';

echo "--- Tablas ---\n";
$stmt = $pdo->query("SELECT tablename FROM pg_catalog.pg_tables WHERE schemaname = 'public'");
while ($row = $stmt->fetch()) {
    echo $row['tablename'] . "\n";
    
    // Listar columnas de asistencias si existe
    if ($row['tablename'] == 'asistencias' || $row['tablename'] == 'asistencia') {
        $cols = $pdo->query("SELECT column_name, data_type FROM information_schema.columns WHERE table_name = '{$row['tablename']}'");
        while ($col = $cols->fetch()) {
            echo "  - {$col['column_name']} ({$col['data_type']})\n";
        }
    }
}
