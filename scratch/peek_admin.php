<?php
require_once 'lib/SimpleXLSX.php';
$file = 'ARCHIVOS/HORARIOS PERSONAL ADMINISTRATIVO.xlsx';
// SimpleXLSX allows limiting rows during parsing to save memory
if ($xlsx = \Shuchkin\SimpleXLSX::parse($file)) {
    $rows = $xlsx->rows();
    echo "COLUMNS: " . count($rows[0]) . "\n";
    echo "HEADER: " . implode(' | ', array_slice($rows[0], 0, 10)) . "...\n";
    echo "DATA ROW 1: " . implode(' | ', array_slice($rows[1] ?? [], 0, 15)) . "...\n";
} else {
    echo "Error: " . \Shuchkin\SimpleXLSX::parseError();
}
