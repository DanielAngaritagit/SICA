<?php
require_once 'lib/SimpleXLSX.php';

ini_set('memory_limit', '2048M');
set_time_limit(600);


$archivos = [
    'ADMIN' => 'ARCHIVOS/HORARIOS PERSONAL ADMINISTRATIVO.xlsx',
    '2610'  => 'ARCHIVOS/2610_Formato horarios permanencia_Diigenciado.xlsx',
];

foreach ($archivos as $key => $ruta) {
    echo "\n=== ARCHIVO: $ruta ===\n";
    if (!file_exists($ruta)) {
        echo "ERROR: No existe el archivo.\n";
        continue;
    }

    if ($xlsx = \Shuchkin\SimpleXLSX::parse($ruta)) {
        $rows = $xlsx->rows();
        echo "Total filas: " . count($rows) . "\n";
        echo "Columnas detectadas (fila 1): " . count($rows[0] ?? []) . "\n";
        
        echo "Contenido de las primeras 5 filas:\n";
        for ($i = 0; $i < min(10, count($rows)); $i++) {
            echo "Fila [$i]: " . implode(' | ', array_map(function($v) { 
                return (string)$v === '' ? '[VACIO]' : $v; 
            }, $rows[$i])) . "\n";
        }
    } else {
        echo "ERROR SimpleXLSX: " . \Shuchkin\SimpleXLSX::parseError() . "\n";
    }
}
