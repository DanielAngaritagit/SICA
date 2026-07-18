<?php
require_once 'lib/SimpleXLSX.php';
$file = 'ARCHIVOS/12-Diciembre/Informe de los registros originales de 18-12-2025 a 09-01-2026.xlsx';
if ($xlsx = \Shuchkin\SimpleXLSX::parse($file)) {
    $rows = $xlsx->rows();
    echo "COLUMNS: " . count($rows[0]) . "\n";
    echo "HEADER: " . implode(' | ', array_slice($rows[0], 0, 10)) . "...\n";
    foreach(array_slice($rows, 0, 10) as $idx => $row) {
        echo "ROW $idx: " . implode(' | ', array_slice($row, 0, 10)) . "...\n";
    }
} else {
    echo "Error: " . \Shuchkin\SimpleXLSX::parseError();
}
