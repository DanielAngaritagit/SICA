<?php
/**
 * @project     SICA - Sistema Integrado de Control de Asistencia
 * @author      Keiner Daniel Bautista Angarita
 * @version     1.0.0
 * @description Script de diagnóstico para leer estructura del Excel de docentes
 * @license     UCC - Universidad Cooperativa de Colombia sede Bucaramanga
 * @year        2026
 */

require_once __DIR__ . '/../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\IOFactory;

$archivo = 'C:/Apache24/htdocs/SICA/ARCHIVOS/2610_Formato horarios permanencia_Diigenciado.xlsx';

try {
    $spreadsheet = IOFactory::load($archivo);
    $sheet = $spreadsheet->getActiveSheet();
    $data = $sheet->toArray(null, true, true, true);
    
    echo "--- Primeras 10 filas del Excel ---\n";
    $count = 0;
    foreach ($data as $rowNum => $row) {
        echo "Fila $rowNum: " . implode(" | ", array_filter($row)) . "\n";
        $count++;
        if ($count >= 10) break;
    }
    
    echo "\n--- Análisis de Columnas (Fila 1 a 3) ---\n";
    for ($i = 1; $i <= 3; $i++) {
        echo "Fila $i: " . json_encode($data[$i]) . "\n";
    }

} catch (Exception $e) {
    echo "Error al leer el Excel: " . $e->getMessage();
}
