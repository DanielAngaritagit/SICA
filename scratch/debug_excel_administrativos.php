<?php
/**
 * @project     SICA - Sistema Integrado de Control de Asistencia
 * @author      Keiner Daniel Bautista Angarita
 * @version     1.0.0
 * @description Script de diagnóstico para el Excel de Administrativos
 * @license     UCC - Universidad Cooperativa de Colombia sede Bucaramanga
 * @year        2026
 */

require_once __DIR__ . '/../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\IOFactory;

$archivo = 'C:/Apache24/htdocs/SICA/ARCHIVOS/HORARIOS PERSONAL ADMINISTRATIVO.xlsx';

try {
    $spreadsheet = IOFactory::load($archivo);
    $sheet = $spreadsheet->getActiveSheet();
    $data = $sheet->toArray(null, true, true, true);
    
    echo "--- Estructura del Excel Administrativo (Primeras 10 filas) ---\n";
    $count = 0;
    foreach ($data as $rowNum => $row) {
        echo "Fila $rowNum: " . json_encode($row) . "\n";
        $count++;
        if ($count >= 10) break;
    }

} catch (Exception $e) {
    echo "Error al leer el Excel: " . $e->getMessage();
}
