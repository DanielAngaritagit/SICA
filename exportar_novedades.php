<?php
/**
 * @project     SICA - Sistema Integrado de Control de Asistencia
 * @author      Keiner Daniel Bautista Angarita
 * @version     1.0.0
 * @description Exportador de novedades a formato Excel
 * @license     UCC - Universidad Cooperativa de Colombia sede Bucaramanga
 * @year        2026
 */

require_once 'config/db.php';
require_once 'includes/auth.php';
require_once 'vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

restrictTo(['super_admin', 'admin', 'rrhh']);

try {
    $novedades = $pdo->query("
         SELECT n.id, n.fecha_inicio, n.fecha_fin, n.hora_inicio, n.hora_fin, n.observacion, n.estado, n.id_horario_asignado, n.created_at,
             e.documento, e.nombre_completo, COALESCE(c.nombre, 'Sin cargo') AS cargo_nom, tn.nombre AS tipo_novedad, tn.codigo, h.nombre AS nombre_horario,
               (SELECT a.dispositivo_entrada FROM asistencia a WHERE a.id_empleado = n.id_empleado AND a.fecha = n.fecha_inicio LIMIT 1) as dispositivo
        FROM novedades n
        INNER JOIN empleados e ON e.id = n.id_empleado
        LEFT JOIN cargos c ON e.id_cargo = c.id
        INNER JOIN tipos_novedad tn ON tn.id = n.id_tipo_novedad
        LEFT JOIN horarios h ON h.id = n.id_horario_asignado
        ORDER BY n.created_at DESC
    ")->fetchAll(PDO::FETCH_ASSOC);

    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->setTitle('Novedades');

    // Encabezados
    $headers = [
        'A1' => 'ID Novedad',
        'B1' => 'Documento',
        'C1' => 'Empleado',
        'D1' => 'Cargo',
        'E1' => 'Tipo Novedad',
        'F1' => 'Fecha Inicio',
        'G1' => 'Fecha Fin',
        'H1' => 'Hora Inicio',
        'I1' => 'Hora Fin',
        'J1' => 'Turno Asignado',
        'K1' => 'Dispositivo de marcación',
        'L1' => 'Estado',
        'M1' => 'Observación',
        'N1' => 'Fecha Registro'
    ];

    foreach ($headers as $cell => $text) {
        $sheet->setCellValue($cell, $text);
    }

    // Estilos Encabezados
    $styleArrayHeaders = [
        'font' => [
            'bold' => true,
            'color' => ['rgb' => 'FFFFFF'],
        ],
        'fill' => [
            'fillType' => Fill::FILL_SOLID,
            'startColor' => ['rgb' => '7e01bc']
        ],
        'alignment' => [
            'horizontal' => Alignment::HORIZONTAL_CENTER,
        ],
        'borders' => [
            'allBorders' => [
                'borderStyle' => Border::BORDER_THIN,
            ],
        ],
    ];
    $sheet->getStyle('A1:N1')->applyFromArray($styleArrayHeaders);

    $row = 2;
    foreach ($novedades as $n) {
        $sheet->setCellValue('A' . $row, $n['id']);
        $sheet->setCellValue('B' . $row, $n['documento']);
        $sheet->setCellValue('C' . $row, $n['nombre_completo']);
        $sheet->setCellValue('D' . $row, $n['cargo_nom']);
        $sheet->setCellValue('E' . $row, $n['tipo_novedad']);
        $sheet->setCellValue('F' . $row, date('d/m/Y', strtotime($n['fecha_inicio'])));
        $sheet->setCellValue('G' . $row, date('d/m/Y', strtotime($n['fecha_fin'])));
        $sheet->setCellValue('H' . $row, $n['hora_inicio'] ?: '--');
        $sheet->setCellValue('I' . $row, $n['hora_fin'] ?: '--');
        $sheet->setCellValue('J' . $row, $n['nombre_horario'] ?: '--');
        $sheet->setCellValue('K' . $row, $n['dispositivo'] ?: 'Sin marcación');
        $sheet->setCellValue('L' . $row, $n['estado']);
        $sheet->setCellValue('M' . $row, $n['observacion']);
        $sheet->setCellValue('N' . $row, date('d/m/Y H:i', strtotime($n['created_at'])));
        $row++;
    }

    // Autoajustar columnas
    foreach (range('A', 'N') as $col) {
        $sheet->getColumnDimension($col)->setAutoSize(true);
    }

    $filename = 'Reporte_Novedades_' . date('Ymd_His') . '.xlsx';
    
    // Configurar cabeceras HTTP para descarga
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment;filename="' . $filename . '"');
    header('Cache-Control: max-age=0');

    $writer = new Xlsx($spreadsheet);
    $writer->save('php://output');
    exit;

} catch (Exception $e) {
    die("Error al exportar: " . $e->getMessage());
}
