<?php
require_once 'lib/SimpleXLSX.php';

$archivos = [
    'Docentes (2610)' => 'C:\Apache24\htdocs\SICA\ARCHIVOS\2610_Formato horarios permanencia_Diigenciado.xlsx',
    'Administrativos' => 'C:\Apache24\htdocs\SICA\ARCHIVOS\HORARIOS PERSONAL ADMINISTRATIVO.xlsx'
];

$total_general = 0;
echo "📊 Análisis de Plantilla SICA (Daniel Angarita)\n";
echo "--------------------------------------------------\n";

foreach ($archivos as $tipo => $ruta) {
    if (!file_exists($ruta)) {
        echo "❌ No se encontró el archivo: $ruta\n";
        continue;
    }

    if ($xlsx = \Shuchkin\SimpleXLSX::parse($ruta)) {
        $filas = $xlsx->rows();
        $conteo = 0;
        
        foreach ($filas as $idx => $row) {
            // Limpiar datos
            $row = array_map('trim', $row);
            
            // Lógica de conteo según el tipo de archivo
            if ($tipo === 'Docentes (2610)') {
                // El 2610 suele tener datos reales desde la fila con ID/Doc en col 3
                if (isset($row[3]) && is_numeric($row[3]) && strlen($row[3]) >= 5) {
                    $conteo++;
                }
            } else {
                // Administrativos: Nombre en col 2 o ID en col 0
                if ((isset($row[0]) && is_numeric($row[0])) || (isset($row[2]) && strlen($row[2]) > 5)) {
                    // Evitar contar encabezados comunes
                    if (stripos($row[2] ?? '', 'Nombre') === false && stripos($row[0] ?? '', 'ID') === false) {
                        $conteo++;
                    }
                }
            }
        }
        
        echo "🔹 $tipo: $conteo empleados encontrados.\n";
        $total_general += $conteo;
    } else {
        echo "❌ Error al leer $tipo: " . \Shuchkin\SimpleXLSX::parseError() . "\n";
    }
}

echo "--------------------------------------------------\n";
echo "✅ TOTAL PERSONAL CONSOLIDADO: $total_general\n";
