<?php
require 'lib/SimpleXLSX.php';

function buscarDatosPorId($path, $idBusca, $startRow, $idCol) {
    if ($xlsx = \Shuchkin\SimpleXLSX::parse($path)) {
        foreach ($xlsx->rows() as $idx => $row) {
            if ($idx < $startRow) continue;
            if (trim(strval($row[$idCol] ?? '')) === $idBusca) {
                return $row;
            }
        }
    }
    return null;
}

$ids = ['263986', '330383', '330409', '023281', '754819', '023120', 'o25294', 'o21766', 'O24845', 'O25790', 'O21870', 'O23120'];

echo "Buscando datos de IDs faltantes:\n";
foreach ($ids as $id) {
    $r = buscarDatosPorId('ARCHIVOS/HORARIOS PERSONAL ADMINISTRATIVO.xlsx', $id, 2, 0);
    if (!$r) $r = buscarDatosPorId('ARCHIVOS/2610_Formato horarios permanencia_Diigenciado.xlsx', $id, 2, 1);
    
    if ($r) {
        echo "- ID: $id | Nombre: " . ($r[2] ?? 'N/A') . " | Cargo: " . ($r[3] ?? $r[29] ?? 'N/A') . "\n";
    } else {
        echo "- ID: $id | NO ENCONTRADO EN EXCEL\n";
    }
}
?>
