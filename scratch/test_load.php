<?php
require_once 'vendor/autoload.php';
use PhpOffice\PhpSpreadsheet\IOFactory;

$file1 = 'ARCHIVOS/HORARIOS PERSONAL ADMINISTRATIVO.xlsx';
echo "Probando carga de $file1...\n";

try {
    $reader = IOFactory::createReader('Xlsx');
    $reader->setReadDataOnly(true);
    // Intentar cargar solo una parte si es posible? No, Xlsx necesita cargar la estructura.
    $spreadsheet = $reader->load($file1);
    $worksheet = $spreadsheet->getActiveSheet();
    echo "Cargado correctamente. Filas: " . $worksheet->getHighestRow() . "\n";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
