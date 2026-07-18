<?php
require_once __DIR__ . '/../config/db.php';

try {
    $stmt = $pdo->query("SELECT * FROM tipos_novedad");
    $tipos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "Tipos encontrados: " . count($tipos) . "\n";
    foreach ($tipos as $t) {
        echo "- ID: {$t['id']}, Nombre: {$t['nombre']}, Código: {$t['codigo']}\n";
    }
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
