<?php
/**
 * @project     SICA - Sistema Integrado de Control de Asistencia
 * @author      Keiner Daniel Bautista Angarita
 * @version     1.0.0
 * @description Buscar la cadena '03Drc' en la base de datos
 * @license     UCC - Universidad Cooperativa de Colombia sede Bucaramanga
 * @year        2026
 */
require_once __DIR__ . '/../config/db.php';

echo "Buscando '03Drc' en la tabla empleados...\n";
$stmt = $pdo->prepare("SELECT e.*, COALESCE(c.nombre, '') as cargo FROM empleados e LEFT JOIN cargos c ON e.id_cargo = c.id WHERE e.nombre_completo LIKE ? OR COALESCE(c.nombre, '') LIKE ? OR e.documento LIKE ?");
$stmt->execute(['%03Drc%', '%03Drc%', '%03Drc%']);
$results = $stmt->fetchAll(PDO::FETCH_ASSOC);

if ($results) {
    echo "Encontrado en empleados:\n";
    print_r($results);
} else {
    echo "No se encontró en la tabla empleados.\n";
}

echo "\nBuscando en todas las tablas...\n";
$tables_stmt = $pdo->query("SELECT tablename FROM pg_catalog.pg_tables WHERE schemaname = 'public'");
while ($table = $tables_stmt->fetchColumn()) {
    $cols_stmt = $pdo->prepare("SELECT column_name FROM information_schema.columns WHERE table_name = ? AND data_type IN ('character varying', 'text', 'character')");
    $cols_stmt->execute([$table]);
    $cols = $cols_stmt->fetchAll(PDO::FETCH_COLUMN);
    
    if (empty($cols)) continue;
    
    $where_clauses = [];
    foreach ($cols as $col) {
        $where_clauses[] = "CAST(\"$col\" AS TEXT) LIKE '%03Drc%'";
    }
    
    $sql = "SELECT * FROM \"$table\" WHERE " . implode(" OR ", $where_clauses);
    try {
        $search_stmt = $pdo->query($sql);
        $found = $search_stmt->fetchAll(PDO::FETCH_ASSOC);
        if ($found) {
            echo "Encontrado en tabla '$table':\n";
            print_r($found);
        }
    } catch (Exception $e) {
        // Ignorar errores de columnas inexistentes o tipos incompatibles
    }
}
