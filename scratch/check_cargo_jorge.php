<?php
require 'lib/SimpleXLSX.php';
$xlsx = \Shuchkin\SimpleXLSX::parse('ARCHIVOS/2610_Formato horarios permanencia_Diigenciado.xlsx');
$rows = $xlsx->rows();
foreach($rows as $idx => $row) {
    if(strpos(implode('|', $row), 'Forero Peralta') !== false) {
        echo "Nombre: " . $row[2] . "\n";
        echo "ID (Col 1): " . $row[1] . "\n";
        echo "Cargo (Col 29): " . ($row[29] ?? 'VACIO') . "\n";
        break;
    }
}
?>
