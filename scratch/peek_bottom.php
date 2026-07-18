<?php
ini_set('memory_limit', '2048M');
require_once 'c:/Apache24/htdocs/SICA/lib/SimpleXLSX.php';
$file = 'c:/Apache24/htdocs/SICA/ARCHIVOS/HORARIOS PERSONAL ADMINISTRATIVO.xlsx';
if ($xlsx = \Shuchkin\SimpleXLSX::parse($file)) {
    $rows = $xlsx->rows();
    $count = count($rows);
    for($i=$count-20; $i<$count; $i++) {
        if(isset($rows[$i])) {
            echo "Row $i: " . implode(" | ", $rows[$i]) . "\n";
        }
    }
}
?>
