<?php
/**
 *  ____              _      _ 
 * |  _ \  __ _ _ __ (_) ___| |
 * | | | |/ _` | '_ \| |/ _ \ |
 * | |_| | (_| | | | | |  __/ |
 * |____/ \__,_|_| |_|_|\___|_|
 * 
 * @project     SICA - Sistema Integrado de Control de Asistencia
 * @author      Keiner Daniel Bautista Angarita
 * @version     1.0.0
 * @description Exportador Profesional de Asistencia a Excel (.xlsx)
 * @license     UCC - Universidad Cooperativa de Colombia sede Bucaramanga
 * @year        2026
 */

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

restrictTo(['super_admin', 'admin', 'rrhh']);

// Sanitización de Filtros
$fecha_inicio = clean_input($_GET['fecha_inicio'] ?? date('Y-m-01'));
$fecha_fin = clean_input($_GET['fecha_fin'] ?? date('Y-m-d'));
$tipo_reporte = clean_input($_GET['tipo_reporte'] ?? 'general');
$id_empleado = clean_int($_GET['id_empleado'] ?? 0);
$id_cargo = clean_int($_GET['id_cargo'] ?? 0);
$id_dependencia = clean_int($_GET['id_dependencia'] ?? 0);
$id_facultad = clean_int($_GET['id_facultad'] ?? 0);

// Construcción de Query
$where = "WHERE a.fecha BETWEEN ? AND ?";
$params = [$fecha_inicio, $fecha_fin];

if ($tipo_reporte === 'empleado' && $id_empleado) {
    $where .= " AND a.id_empleado = ?";
    $params[] = $id_empleado;
} elseif ($tipo_reporte === 'cargo' && $id_cargo) {
    $where .= " AND e.id_cargo = ?";
    $params[] = $id_cargo;
} elseif ($tipo_reporte === 'dependencia' && $id_dependencia) {
    $where .= " AND e.id_dependencia = ?";
    $params[] = $id_dependencia;
} elseif ($tipo_reporte === 'facultad' && $id_facultad) {
    $where .= " AND e.id_facultad = ?";
    $params[] = $id_facultad;
}

$sql = "SELECT a.*, e.nombre_completo, e.documento, c.nombre as cargo_nom, f.nombre as facultad_nom, d.nombre as dependencia_nom,
               h.entrada_am as b_e_am, h.salida_am as b_s_am, h.entrada_pm as b_e_pm, h.salida_pm as b_s_pm,
               hs.entrada_am as s_e_am, hs.salida_am as s_s_am, hs.entrada_pm as s_e_pm, hs.salida_pm as s_s_pm
        FROM asistencia a 
        JOIN empleados e ON a.id_empleado = e.id 
        LEFT JOIN horarios h ON e.id_horario = h.id
        LEFT JOIN horarios_semanales hs ON (e.id = hs.id_empleado AND hs.dia_semana = EXTRACT(ISODOW FROM a.fecha))
        LEFT JOIN cargos c ON e.id_cargo = c.id
        LEFT JOIN facultades f ON e.id_facultad = f.id
        LEFT JOIN dependencias d ON e.id_dependencia = d.id
        $where 
        ORDER BY a.fecha DESC, e.nombre_completo ASC";

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $registros = $stmt->fetchAll();

    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->setTitle('Reporte de Asistencia');

    // Encabezados con Estilo UCC
    $headers = [
        'A1' => 'FECHA',
        'B1' => 'DOCUMENTO',
        'C1' => 'COLABORADOR',
        'D1' => 'CARGO',
        'E1' => 'DEPENDENCIA',
        'F1' => 'FACULTAD',
        'G1' => 'E1 AM',
        'H1' => 'S1 AM',
        'I1' => 'E2 PM',
        'J1' => 'S2 PM',
        'K1' => 'MIN. TARDE AM',
        'L1' => 'MIN. TARDE PM',
        'M1' => 'ESTADO',
        'N1' => 'OBSERVACIONES'
    ];

    foreach ($headers as $cell => $text) {
        $sheet->setCellValue($cell, $text);
    }

    $styleHeader = [
        'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '7e01bc']],
        'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]]
    ];
    $sheet->getStyle('A1:N1')->applyFromArray($styleHeader);

    $row = 2;
    foreach ($registros as $reg) {
        // Usar la lógica centralizada
        $horario_ref = [
            'entrada_am' => $reg['s_e_am'] ?? $reg['b_e_am'],
            'salida_am' => $reg['s_s_am'] ?? $reg['b_s_am'],
            'entrada_pm' => $reg['s_e_pm'] ?? $reg['b_e_pm'],
            'salida_pm' => $reg['s_s_pm'] ?? $reg['b_s_pm']
        ];
        
        $info = calcular_estado_asistencia($reg, $horario_ref);

        $sheet->setCellValue('A' . $row, date('d/m/Y', strtotime($reg['fecha'])));
        $sheet->setCellValue('B' . $row, $reg['documento']);
        $sheet->setCellValue('C' . $row, $reg['nombre_completo']);
        $sheet->setCellValue('D' . $row, $reg['cargo_nom'] ?: 'N/A');
        $sheet->setCellValue('E' . $row, $reg['dependencia_nom'] ?: 'N/A');
        $sheet->setCellValue('F' . $row, $reg['facultad_nom'] ?: 'Bucaramanga');
        $sheet->setCellValue('G' . $row, $reg['hora_e1'] ?: '--:--');
        $sheet->setCellValue('H' . $row, $reg['hora_s1'] ?: '--:--');
        $sheet->setCellValue('I' . $row, $reg['hora_e2'] ?: '--:--');
        $sheet->setCellValue('J' . $row, $reg['hora_s2'] ?: '--:--');
        $sheet->setCellValue('K' . $row, $info['minutos_am']);
        $sheet->setCellValue('L' . $row, $info['minutos_pm']);
        $sheet->setCellValue('M' . $row, implode(' / ', $info['estados']));
        $sheet->setCellValue('N' . $row, $reg['observaciones'] ?: '');

        // Estilo condicional para el estado (Prioridad: RETRASO > INCOMPLETA > AUSENCIA)
        if (in_array('RETRASO', $info['estados'])) {
            $sheet->getStyle('M' . $row)->getFont()->getColor()->setRGB('C53030'); // Rojo
        } elseif (in_array('INCOMPLETA', $info['estados'])) {
            $sheet->getStyle('M' . $row)->getFont()->getColor()->setRGB('FFA500'); // Naranja (Warning)
        } elseif (in_array('AUSENCIA', $info['estados'])) {
            $sheet->getStyle('M' . $row)->getFont()->getColor()->setRGB('5F5E5E'); // Gris
        } elseif (in_array('A TIEMPO', $info['estados'])) {
            $sheet->getStyle('M' . $row)->getFont()->getColor()->setRGB('80BA27'); // Verde
        }

        $row++;
    }

    // Autoajustar columnas
    foreach (range('A', 'N') as $col) {
        $sheet->getColumnDimension($col)->setAutoSize(true);
    }

    $filename = 'SICA_Asistencia_' . date('Ymd_His') . '.xlsx';
    
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment;filename="' . $filename . '"');
    header('Cache-Control: max-age=0');

    $writer = new Xlsx($spreadsheet);
    $writer->save('php://output');
    exit;

} catch (Exception $e) {
    die("Error crítico en exportación: " . $e->getMessage());
}
