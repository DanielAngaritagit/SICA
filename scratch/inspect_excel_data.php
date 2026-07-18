<?php
ini_set('memory_limit', '1024M');
require_once 'lib/SimpleXLSX.php';

$files = [
    'ARCHIVOS/HORARIOS PERSONAL ADMINISTRATIVO.xlsx',
    'ARCHIVOS/2610_Formato horarios permanencia_Diigenciado.xlsx'
];

foreach ($files as $file) {
    echo "--- File: $file ---\n";
    if ($xlsx = \Shuchkin\SimpleXLSX::parse($file)) {
        $rows = $xlsx->rows();
        for ($i=0; $i<5; $i++) {
            if (isset($rows[$i])) {
                // filter empty
                $filtered = array_filter($rows[$i], function($v) { return trim($v) !== ''; });
                print_r($filtered);
            }
        }
    } else {
        echo "Error: ". \Shuchkin\SimpleXLSX::parseError();
    }
}
?>
