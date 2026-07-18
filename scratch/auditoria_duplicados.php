<?php
require_once 'lib/SimpleXLSX.php';

$archivos = [
    'Docentes' => 'C:\Apache24\htdocs\SICA\ARCHIVOS\2610_Formato horarios permanencia_Diigenciado.xlsx',
    'Administrativos' => 'C:\Apache24\htdocs\SICA\ARCHIVOS\HORARIOS PERSONAL ADMINISTRATIVO.xlsx'
];

$ids_docentes = [];
$ids_admin = [];

// Analizar Docentes
if ($xlsx = \Shuchkin\SimpleXLSX::parse($archivos['Docentes'])) {
    foreach ($xlsx->rows() as $row) {
        $id = trim($row[3] ?? '');
        if (is_numeric($id) && strlen($id) >= 5) $ids_docentes[$id] = trim($row[2] ?? 'Sin Nombre');
    }
}

// Analizar Administrativos
if ($xlsx = \Shuchkin\SimpleXLSX::parse($archivos['Administrativos'])) {
    foreach ($xlsx->rows() as $row) {
        $id = trim($row[0] ?? ''); // ID de Reloj
        if (is_numeric($id) && $id > 0) $ids_admin[$id] = trim($row[2] ?? 'Sin Nombre');
    }
}

$duplicados = array_intersect_key($ids_docentes, $ids_admin);
$total_unicos = count($ids_docentes) + count($ids_admin) - count($duplicados);

echo "🔍 Auditoría de Discrepancia SICA\n";
echo "--------------------------------------------------\n";
echo "🔹 Empleados Unicos Docentes: " . count($ids_docentes) . "\n";
echo "🔹 Empleados Unicos Administrativos: " . count($ids_admin) . "\n";
echo "🔹 Coincidencias (IDs duplicados entre archivos): " . count($duplicados) . "\n";
echo "🔹 TOTAL TEÓRICO SIN DUPLICADOS: $total_unicos\n";
echo "--------------------------------------------------\n";

if (count($duplicados) > 0) {
    echo "⚠️ Se detectaron IDs que aparecen en ambos archivos. El sistema unifica estos registros.\n";
}
