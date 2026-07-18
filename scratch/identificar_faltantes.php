<?php
require 'lib/SimpleXLSX.php';
require_once 'config/db.php';

function obtenerIdsExcel($path, $startRow = 0, $idCol = 0) {
    if ($xlsx = \Shuchkin\SimpleXLSX::parse($path)) {
        $rows = $xlsx->rows();
        $ids = [];
        foreach ($rows as $idx => $row) {
            if ($idx < $startRow) continue;
            $id = trim(strval($row[$idCol] ?? ''));
            if (!empty($id)) $ids[] = $id;
        }
        return array_unique($ids);
    }
    return [];
}

$idsExcel = array_unique(array_merge(
    obtenerIdsExcel('ARCHIVOS/HORARIOS PERSONAL ADMINISTRATIVO.xlsx', 2, 0),
    obtenerIdsExcel('ARCHIVOS/2610_Formato horarios permanencia_Diigenciado.xlsx', 2, 1)
));

$stmt = $pdo->query("SELECT documento FROM empleados");
$idsDB = $stmt->fetchAll(PDO::FETCH_COLUMN);

$faltantes = array_diff($idsExcel, $idsDB);

echo "IDs en Excel que NO están en la DB (" . count($faltantes) . "):\n";
print_r($faltantes);

echo "\nIDs en DB que NO están en el Excel (" . count(array_diff($idsDB, $idsExcel)) . "):\n";
print_r(array_diff($idsDB, $idsExcel));
?>
