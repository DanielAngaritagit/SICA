<?php
require_once 'config/db.php';

try {
    echo "--- Cargos duplicados o similares ---\n";
    $stmt = $pdo->query("SELECT nombre, COUNT(*) as total FROM cargos GROUP BY nombre HAVING COUNT(*) > 1");
    $dups = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if ($dups) {
        foreach ($dups as $d) {
            echo "- '{$d['nombre']}' aparece {$d['total']} veces\n";
        }
    } else {
        echo "No hay duplicados exactos.\n";
    }

    echo "\n--- Buscando similitudes (posibles errores tipográficos) ---\n";
    $stmt = $pdo->query("SELECT nombre FROM cargos ORDER BY nombre");
    $cargos = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    for ($i = 0; $i < count($cargos); $i++) {
        for ($j = $i + 1; $j < count($cargos); $j++) {
            $sim = similar_text(strtolower($cargos[$i]), strtolower($cargos[$j]), $perc);
            if ($perc > 85 && $perc < 100) {
                echo "- Posible duplicado: '{$cargos[$i]}' VS '{$cargos[$j]}' ({$perc}%)\n";
            }
        }
    }

} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}
