<?php
require 'lib/SimpleXLSX.php';
$path = 'ARCHIVOS/HORARIOS PERSONAL ADMINISTRATIVO.xlsx';
if ($xlsx = \Shuchkin\SimpleXLSX::parse($path)) {
    $rows = $xlsx->rows();
    echo "Primeras 3 filas de ADMIN:\n";
    print_r(array_slice($rows, 0, 3));
} else {
    echo "Error: " . \Shuchkin\SimpleXLSX::parseError();
}

$path2 = 'ARCHIVOS/2610_Formato horarios permanencia_Diigenciado.xlsx';
if ($xlsx2 = \Shuchkin\SimpleXLSX::parse($path2)) {
    $rows2 = $xlsx2->rows();
    echo "\nPrimeras 5 filas de 2610:\n";
    print_r(array_slice($rows2, 0, 5));
}
?>
