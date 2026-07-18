<?php
/**
 * @project     SICA - Sistema Integrado de Control de Asistencia
 * @author      Keiner Daniel Bautista Angarita
 * @version     1.0.0
 * @description Importador masivo de docentes desde Excel con horarios específicos
 * @license     UCC - Universidad Cooperativa de Colombia sede Bucaramanga
 * @year        2026
 */

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../config/db.php';

use PhpOffice\PhpSpreadsheet\IOFactory;

function normalizarHora($horaStr) {
    if (empty($horaStr)) return null;
    
    $horaStr = strtolower(trim($horaStr));
    $horaStr = str_replace(['.', ','], '', $horaStr); // Quitar puntos y comas
    
    // Casos especiales de mediodía/medianoche informales
    if ($horaStr == '12:00 m' || $horaStr == '12:00 m.' || $horaStr == '12:00m' || $horaStr == '12 m' || $horaStr == '1200 m') {
        return '12:00:00';
    }
    
    // Si es "12:00 am" en este contexto de horarios laborales, suele ser mediodía
    if ($horaStr == '12:00 am' || $horaStr == '12:00 a m' || $horaStr == '12 am') {
        return '12:00:00';
    }

    // Intento de parseo estándar
    try {
        // Limpiar espacios extra
        $horaStr = preg_replace('/\s+/', ' ', $horaStr);
        
        // Manejar formatos tipo "8:00 a 10:00 am" (si vienen pegados en una celda, aunque el excel parece separado)
        // Pero el Excel tiene columnas separadas.
        
        $date = DateTime::createFromFormat('g:i a', $horaStr);
        if (!$date) $date = DateTime::createFromFormat('g:i a', $horaStr . ' am'); // Default am
        if (!$date) $date = DateTime::createFromFormat('H:i', $horaStr);
        
        if ($date) {
            return $date->format('H:i:00');
        }
    } catch (Exception $e) {
        return null;
    }
    
    // Fallback manual simple
    if (preg_match('/(\d+):(\d+)\s*(am|pm|a\s*m|p\s*m|m)/', $horaStr, $matches)) {
        $h = intval($matches[1]);
        $m = intval($matches[2]);
        $suffix = str_replace(' ', '', $matches[3]);
        
        if (($suffix == 'pm' || $suffix == 'p m') && $h < 12) $h += 12;
        if (($suffix == 'am' || $suffix == 'a m') && $h == 12) $h = 12; // En este excel 12am = 12:00
        
        return sprintf('%02d:%02d:00', $h, $m);
    }

    return null;
}

$archivo = 'C:/Apache24/htdocs/SICA/ARCHIVOS/2610_Formato horarios permanencia_Diigenciado.xlsx';

try {
    $pdo->beginTransaction();

    // 1. Asegurar cargo "Docente"
    $stmtCargo = $pdo->prepare("SELECT id FROM cargos WHERE nombre = 'Docente' LIMIT 1");
    $stmtCargo->execute();
    $idCargo = $stmtCargo->fetchColumn();
    
    if (!$idCargo) {
        $stmtInsCargo = $pdo->prepare("INSERT INTO cargos (nombre) VALUES ('Docente') RETURNING id");
        $stmtInsCargo->execute();
        $idCargo = $stmtInsCargo->fetchColumn();
    }

    // 1.5 Asegurar Horario Maestro "Docente"
    $stmtHor = $pdo->prepare("SELECT id FROM horarios WHERE nombre = 'Docente' LIMIT 1");
    $stmtHor->execute();
    $idHorarioBase = $stmtHor->fetchColumn();

    if (!$idHorarioBase) {
        // Creamos un horario base vacío (los reales están en horarios_semanales)
        $stmtInsHor = $pdo->prepare("INSERT INTO horarios (nombre) VALUES ('Docente') RETURNING id");
        $stmtInsHor->execute();
        $idHorarioBase = $stmtInsHor->fetchColumn();
    }

    // 2. Cargar Excel
    $spreadsheet = IOFactory::load($archivo);
    $sheet = $spreadsheet->getActiveSheet();
    $data = $sheet->toArray(null, true, true, true);

    $importados = 0;
    $errores = 0;

    // Empezar desde la fila 3
    foreach ($data as $rowNum => $row) {
        if ($rowNum < 3) continue;
        
        $idExcel = trim($row['B'] ?? '');
        $nombreRaw = trim($row['C'] ?? '');
        
        // Normalizar nombre a formato Nombre Propio (Gramaticalmente correcto)
        $nombre = mb_convert_case($nombreRaw, MB_CASE_TITLE, "UTF-8");

        if (empty($idExcel) || empty($nombre)) continue;

        // 3. Insertar Empleado (Minimalista: solo ID y Nombre)
        $stmtInsEmp = $pdo->prepare("INSERT INTO empleados (id_reloj, nombre_completo, documento, id_cargo, id_horario, estado) 
                                     VALUES (?, ?, ?, ?, ?, 'activo') RETURNING id");
        $stmtInsEmp->execute([$idExcel, $nombre, $idExcel, $idCargo, $idHorarioBase]);
        $idEmpleado = $stmtInsEmp->fetchColumn();

        // 3.5 Vincular ID Biométrico en la tabla secundaria
        $stmtReloj = $pdo->prepare("INSERT INTO empleado_relojes (id_empleado, id_reloj) VALUES (?, ?)");
        $stmtReloj->execute([$idEmpleado, $idExcel]);

        // 4. Procesar Horarios (Lunes a Sábado)
        $mapeoDias = [
            'Lunes' => ['E', 'F', 'G', 'H'],
            'Martes' => ['I', 'J', 'K', 'L'],
            'Miercoles' => ['M', 'N', 'O', 'P'],
            'Jueves' => ['Q', 'R', 'S', 'T'],
            'Viernes' => ['U', 'V', 'W', 'X'],
            'Sabado' => ['Y', 'Z', null, null]
        ];

        $diaNum = 1;
        foreach ($mapeoDias as $diaNombre => $cols) {
            $entAM = normalizarHora($row[$cols[0]] ?? '');
            $salAM = normalizarHora($row[$cols[1]] ?? '');
            $entPM = isset($cols[2]) ? normalizarHora($row[$cols[2]] ?? '') : null;
            $salPM = isset($cols[3]) ? normalizarHora($row[$cols[3]] ?? '') : null;

            if ($entAM || $entPM) {
                $stmtHorario = $pdo->prepare("INSERT INTO horarios_semanales (id_empleado, dia_semana, entrada_am, salida_am, entrada_pm, salida_pm) 
                                             VALUES (?, ?, ?, ?, ?, ?)");
                $stmtHorario->execute([$idEmpleado, $diaNum, $entAM, $salAM, $entPM, $salPM]);
            }
            $diaNum++;
        }

        $importados++;
    }

    $pdo->commit();
    echo "Importación finalizada con éxito.\n";
    echo "Total docentes procesados: $importados\n";

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo "ERROR: " . $e->getMessage() . "\n";
    echo "Línea: " . $e->getLine() . "\n";
}
