<?php
require_once 'lib/SimpleXLSX.php';

function getIds($file, $name, $idCol, $nameCol) {
    echo "\n--- $name ($file) ---\n";
    if ($xlsx = \Shuchkin\SimpleXLSX::parse($file)) {
        $rows = $xlsx->rows();
        $count = 0;
        foreach ($rows as $idx => $row) {
            if ($idx == 0) continue;
            if ($count >= 5) break;
            $id = isset($row[$idCol]) ? trim($row[$idCol]) : 'N/A';
            $nombre = isset($row[$nameCol]) ? trim($row[$nameCol]) : 'N/A';
            if (!empty($nombre) && $nombre != 'N/A') {
                echo "Nombre: $nombre | ID en Excel: $id\n";
                $count++;
            }
        }
    }
}

getIds('ARCHIVOS/HORARIOS PERSONAL ADMINISTRATIVO.xlsx', 'Admin', 0, 2);
getIds('ARCHIVOS/2610_Formato horarios permanencia_Diigenciado.xlsx', 'Permanencia', 1, 2);
