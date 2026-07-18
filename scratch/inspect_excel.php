<?php
require_once 'lib/SimpleXLSX.php';

$path = 'ARCHIVOS/abril/Reporte_Novedades_20260427_141355.xlsx';
if ($xlsx = \Shuchkin\SimpleXLSX::parse($path)) {
    $rows = $xlsx->rows();
    echo "Reporte Excel (Novedades):\n";
    foreach (array_slice($rows, 0, 10) as $row) {
        echo implode(" | ", $row) . "\n";
    }
} else {
    echo "Error al leer Excel: " . \Shuchkin\SimpleXLSX::parseError();
}
