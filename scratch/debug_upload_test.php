<?php
ini_set('memory_limit', '2048M');
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'config/db.php';
require_once 'lib/SimpleXLSX.php';

$files = glob(__DIR__ . '/uploads/*HORARIOS*.xlsx');
if (empty($files)) {
    die("No files found");
}
usort($files, function($a, $b) { return filemtime($b) - filemtime($a); });
$target_file = $files[0];

echo "Testing file: $target_file\n";

if ($xlsx = \Shuchkin\SimpleXLSX::parse($target_file)) {
    $rows = $xlsx->rows();
    echo "Total rows: " . count($rows) . "\n";
    $filas_validas = 0;
    
    // Test the first 3 rows
    for ($i = 0; $i < min(5, count($rows)); $i++) {
        $data = $rows[$i];
        
        while (count($data) > 0 && trim(end($data)) === '') {
            array_pop($data);
        }
        
        $clean_data = array_map(function($v) {
            $v = trim(strval($v));
            return (strpos($v, "'") === 0) ? substr($v, 1) : $v;
        }, $data);
        
        $col_count = count($data);
        echo "Row $i col count: $col_count\n";
        echo "Row $i clean_data[1]: " . ($clean_data[1] ?? 'N/A') . "\n";
        
        if ($col_count >= 5 && strtolower(trim($clean_data[1] ?? '')) === 'administrativo') {
            echo "--> DETECTED AS ADMINISTRATIVO\n";
        } elseif ($col_count >= 10 && !is_numeric($clean_data[2] ?? '') && is_numeric($clean_data[3] ?? '')) {
            echo "--> DETECTED AS DOCENTE\n";
        }
    }
} else {
    echo "Parse error: " . \Shuchkin\SimpleXLSX::parseError();
}
