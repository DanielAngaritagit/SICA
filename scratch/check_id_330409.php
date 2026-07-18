<?php
ini_set('memory_limit', '2048M');
require_once 'c:/Apache24/htdocs/SICA/lib/SimpleXLSX.php';
$file = 'c:/Apache24/htdocs/SICA/ARCHIVOS/HORARIOS PERSONAL ADMINISTRATIVO.xlsx';
if ($xlsx = \Shuchkin\SimpleXLSX::parse($file)) {
    $rows = $xlsx->rows();
    foreach ($rows as $i => $row) {
        if (in_array('330409', $row)) {
            echo "Row $i: " . implode(" | ", $row) . "\n";
        }
    }
}
?>
