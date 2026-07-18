<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

try {
    // Intentar obtener un documento real
    $stmt = $pdo->query("SELECT documento FROM empleados LIMIT 1");
    $docReal = $stmt->fetchColumn();
    if (!$docReal) {
        $docReal = '1098765432'; // Fallback
    }

    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();

    // Encabezados requeridos por importar_novedades.php
    $sheet->setCellValue('A1', 'Documento');
    $sheet->setCellValue('B1', 'Código Novedad');
    $sheet->setCellValue('C1', 'Fecha Inicio');
    $sheet->setCellValue('D1', 'Fecha Fin');
    $sheet->setCellValue('E1', 'Hora Inicio');
    $sheet->setCellValue('F1', 'Hora Fin');
    $sheet->setCellValue('G1', 'Observación');

    // Fila 1: Novedad de Turno (todo el día)
    $sheet->setCellValue('A2', $docReal);
    $sheet->setCellValue('B2', 'turno_asignado');
    $sheet->setCellValue('C2', date('Y-m-d'));
    $sheet->setCellValue('D2', date('Y-m-d', strtotime('+2 days')));
    $sheet->setCellValue('E2', '');
    $sheet->setCellValue('F2', '');
    $sheet->setCellValue('G2', 'Turno temporal de prueba por 3 días');

    // Fila 2: Permiso por horas
    $sheet->setCellValue('A3', $docReal);
    $sheet->setCellValue('B3', 'permiso');
    $sheet->setCellValue('C3', date('Y-m-d', strtotime('+3 days')));
    $sheet->setCellValue('D3', date('Y-m-d', strtotime('+3 days')));
    $sheet->setCellValue('E3', '08:00:00');
    $sheet->setCellValue('F3', '10:00:00');
    $sheet->setCellValue('G3', 'Cita médica (2 horas)');

    // Fila 3: Recargo nocturno
    $sheet->setCellValue('A4', $docReal);
    $sheet->setCellValue('B4', 'recargo_nocturno');
    $sheet->setCellValue('C4', date('Y-m-d', strtotime('+4 days')));
    $sheet->setCellValue('D4', date('Y-m-d', strtotime('+4 days')));
    $sheet->setCellValue('E4', '20:00:00');
    $sheet->setCellValue('F4', '04:00:00');
    $sheet->setCellValue('G4', 'Cobertura evento nocturno');

    foreach (range('A', 'G') as $col) {
        $sheet->getColumnDimension($col)->setAutoSize(true);
    }

    $filePath = __DIR__ . '/plantilla_prueba_novedades.xlsx';
    $writer = new Xlsx($spreadsheet);
    $writer->save($filePath);

    echo "Excel generado exitosamente en: " . $filePath;

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
