<?php
/**
 * @project     SICA - Sistema Integrado de Control de Asistencia
 * @author      Keiner Daniel Bautista Angarita
 * @version     1.0.0
 * @description Script optimizado para leer Excel pesado de Administrativos
 * @license     UCC - Universidad Cooperativa de Colombia sede Bucaramanga
 * @year        2026
 */

require_once __DIR__ . '/../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;

ini_set('memory_limit', '1024M');

$archivo = 'C:/Apache24/htdocs/SICA/ARCHIVOS/HORARIOS PERSONAL ADMINISTRATIVO.xlsx';

try {
    $reader = new Xlsx();
    $reader->setReadDataOnly(true); // Muy importante para archivos grandes
    $spreadsheet = $reader->load($archivo);
    $sheet = $spreadsheet->getActiveSheet();
    
    // Solo leer las primeras 20 filas para diagnóstico
    $rows = [];
    $iter = 0;
    foreach ($sheet->getRowIterator() as $row) {
        $cellIterator = $row->getCellIterator();
        $cellIterator->setIterateOnlyExistingCells(false);
        $rowData = [];
        foreach ($cellIterator as $cell) {
            $rowData[] = $cell->getValue();
        }
        $rows[] = $rowData;
        $iter++;
        if ($iter >= 20) break;
    }

    echo json_encode($rows, JSON_PRETTY_PRINT);

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
