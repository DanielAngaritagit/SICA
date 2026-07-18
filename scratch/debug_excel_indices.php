<?php
require_once __DIR__ . '/../lib/SimpleXLSX.php';
$path = 'C:/Apache24/htdocs/SICA/ARCHIVOS/Reporte_Novedades_20260427_141355.xlsx';
if ($xlsx = \Shuchkin\SimpleXLSX::parse($path)) {
    $rows = $xlsx->rows();
    echo "Fila 2 (Indices Reales):\n";
    foreach ($rows[1] as $idx => $val) {
        echo "Indice [$idx]: '$val'\n";
    }
} else {
    echo "Error: " . \Shuchkin\SimpleXLSX::parseError();
}
