<?php
require_once 'lib/SimpleXLSX.php';
$file = 'ARCHIVOS/2610_Formato horarios permanencia_Diigenciado.xlsx';
if ($xlsx = \Shuchkin\SimpleXLSX::parse($file)) {
    $rows = $xlsx->rows();
    echo "COLUMNS: " . count($rows[0]) . "\n";
    echo "HEADER: " . implode(' | ', array_slice($rows[0], 0, 10)) . "...\n";
    echo "DATA ROW 2: " . implode(' | ', array_slice($rows[2] ?? [], 0, 10)) . "...\n";
} else {
    echo "Error: " . \Shuchkin\SimpleXLSX::parseError();
}
