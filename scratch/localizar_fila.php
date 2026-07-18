<?php
require 'lib/SimpleXLSX.php';
$xlsx = \Shuchkin\SimpleXLSX::parse('ARCHIVOS/HORARIOS PERSONAL ADMINISTRATIVO.xlsx');
foreach($xlsx->rows() as $idx => $row) {
    if(strpos(implode('|', $row), '263986') !== false) {
        echo "German Orlando Ortega Jaime encontrado en fila $idx\n";
        print_r($row);
        break;
    }
}
?>
