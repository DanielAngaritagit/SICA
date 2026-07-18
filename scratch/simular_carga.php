<?php
require_once 'lib/SimpleXLSX.php';

$archivos = [
    'Docentes' => 'C:\Apache24\htdocs\SICA\ARCHIVOS\2610_Formato horarios permanencia_Diigenciado.xlsx',
    'Admin' => 'C:\Apache24\htdocs\SICA\ARCHIVOS\HORARIOS PERSONAL ADMINISTRATIVO.xlsx'
];

function isBadName($n) {
    $n = trim($n);
    if (empty($n)) return true;
    $bad_keywords = ['nombres y apellidos', 'id', 'tipo de cargo', 'administrativo', 'docente', 'programa', 'id empleado', 'doc identidad', 'aprendíz etapa práctica', 'bienestar tc y mt', 'profesor de planta', 'ingreso', 'salida', 'horario'];
    foreach ($bad_keywords as $kw) {
        if (strpos(strtolower($n), $kw) !== false || strtolower($n) === $kw) return true;
    }
    if (preg_match('/^[0-9 ]+$/', $n) && strlen($n) <= 12) return true;
    return false;
}

foreach ($archivos as $tipo => $ruta) {
    echo "--- Analizando $tipo ---\n";
    if ($xlsx = \Shuchkin\SimpleXLSX::parse($ruta)) {
        $filas = $xlsx->rows();
        $aceptados = 0;
        $rechazados = [];
        
        foreach ($filas as $idx => $data) {
            $col_count = count($data);
            $clean_data = array_map('trim', $data);

            if ($tipo === 'Docentes') {
                if ($col_count >= 10 && !is_numeric($clean_data[2] ?? '') && is_numeric($clean_data[3] ?? '')) {
                    $nombre = $clean_data[2];
                    if (empty($nombre) || empty($clean_data[3])) {
                         $rechazados[] = "Fila $idx: Campos vacios";
                    } else {
                        $aceptados++;
                    }
                } elseif ($idx > 5) {
                    $rechazados[] = "Fila $idx: Estructura no coincide (Columnas: $col_count, Col3: " . ($clean_data[3] ?? 'N/A') . ")";
                }
            } else {
                if ($col_count >= 5 && (is_numeric($clean_data[0]) || (isset($clean_data[2]) && strlen($clean_data[2]) > 5))) {
                    if (stripos($clean_data[1] ?? '', 'Tipo') !== false || stripos($clean_data[2] ?? '', 'Nombre') !== false) continue;
                    
                    $nombre = $clean_data[2] ?? '';
                    if (empty($nombre) || isBadName($nombre)) {
                        $rechazados[] = "Fila $idx: Nombre invalido o prohibido ($nombre)";
                    } else {
                        $aceptados++;
                    }
                }
            }
        }
        echo "✅ Aceptados: $aceptados\n";
        echo "❌ Rechazados detectados: " . count($rechazados) . "\n";
        if (count($rechazados) > 0) {
            echo "Muestra de rechazos:\n";
            print_r(array_slice($rechazados, 0, 5));
        }
    }
    echo "\n";
}
