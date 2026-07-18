<?php
require_once __DIR__ . '/../lib/SimpleXLSX.php';
$path = 'C:/Apache24/htdocs/SICA/ARCHIVOS/HORARIOS PERSONAL ADMINISTRATIVO.xlsx';
if ($xlsx = \Shuchkin\SimpleXLSX::parse($path)) {
    $rows = $xlsx->rows();
    echo "Total filas: " . count($rows) . "\n";
    echo "Primeras 10 filas del Excel:\n";
    print_r(array_slice($rows, 0, 10));
} else {
    echo "Error al abrir el archivo: " . \Shuchkin\SimpleXLSX::parseError();
}
