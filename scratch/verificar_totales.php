<?php
require 'lib/SimpleXLSX.php';

function contarFilasUtiles($path, $startRow = 0, $idCol = 0) {
    if ($xlsx = \Shuchkin\SimpleXLSX::parse($path)) {
        $rows = $xlsx->rows();
        $ids = [];
        foreach ($rows as $idx => $row) {
            if ($idx < $startRow) continue;
            $id = trim(strval($row[$idCol] ?? ''));
            if (!empty($id) && is_numeric($id)) {
                $ids[] = $id;
            }
        }
        return $ids;
    }
    return [];
}

$idsAdmin = contarFilasUtiles('ARCHIVOS/HORARIOS PERSONAL ADMINISTRATIVO.xlsx', 2, 0);
$ids2610 = contarFilasUtiles('ARCHIVOS/2610_Formato horarios permanencia_Diigenciado.xlsx', 2, 1);

$totalAdmin = count(array_unique($idsAdmin));
$total2610 = count(array_unique($ids2610));
$interseccion = array_intersect(array_unique($idsAdmin), array_unique($ids2610));

echo "Análisis de archivos Excel:\n";
echo "- Administrativos (Únicos): $totalAdmin\n";
echo "- Docentes (2610) (Únicos): $total2610\n";
echo "- Empleados en ambos archivos: " . count($interseccion) . "\n";
echo "-----------------------------------\n";
echo "Total teórico esperado (Unificados): " . ($totalAdmin + $total2610 - count($interseccion)) . "\n";

require_once 'config/db.php';
$c = $pdo->query('SELECT COUNT(*) FROM empleados')->fetchColumn();
echo "Total actual en Base de Datos: $c\n";

if ($c == ($totalAdmin + $total2610 - count($interseccion))) {
    echo "\n¡EL TOTAL COINCIDE PERFECTAMENTE!\n";
} else {
    echo "\nHay una diferencia. Revisando...\n";
}
?>
