<?php
require_once 'lib/SimpleXLSX.php';
$file1 = 'ARCHIVOS/HORARIOS PERSONAL ADMINISTRATIVO.xlsx';
echo "Probando carga con SimpleXLSX de $file1...\n";
$start = microtime(true);
if ($xlsx = \Shuchkin\SimpleXLSX::parse($file1)) {
    echo "Cargado en " . (microtime(true) - $start) . " segundos.\n";
    echo "Filas: " . count($xlsx->rows()) . "\n";
} else {
    echo "Error: " . \Shuchkin\SimpleXLSX::parseError() . "\n";
}
?>
