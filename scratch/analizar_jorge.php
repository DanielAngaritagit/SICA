<?php
require 'lib/SimpleXLSX.php';
$xlsx = \Shuchkin\SimpleXLSX::parse('ARCHIVOS/2610_Formato horarios permanencia_Diigenciado.xlsx');
foreach($xlsx->rows() as $idx => $row) {
    if(strpos(implode('|', $row), 'Forero Peralta') !== false) {
        echo "Fila $idx:\n";
        print_r($row);
    }
}
?>
