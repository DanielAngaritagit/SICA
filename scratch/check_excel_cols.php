<?php
ini_set('memory_limit', '2048M');
require 'config/db.php';
require_once 'lib/SimpleXLSX.php';

$target_file = 'uploads/20260408_153315_2610_Formato horarios permanencia_Diigenciado.xlsx';
echo "Parsing: $target_file\n";

if ($xlsx = \Shuchkin\SimpleXLSX::parse($target_file)) {
    $rows = $xlsx->rows();
    foreach ($rows as $idx => $data) {
        if ($idx > 4) break; 
        
        $clean_data = array_map(function($v) {
            $v = trim(strval($v));
            return (strpos($v, "'") === 0) ? substr($v, 1) : $v;
        }, $data);
        
        print_r($clean_data);
    }
} else {
    echo "Error parsing: " . \Shuchkin\SimpleXLSX::parseError() . "\n";
}
