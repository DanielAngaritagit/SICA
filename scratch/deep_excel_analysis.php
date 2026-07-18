<?php
/**
 * @project     SICA - Sistema Integrado de Control de Asistencia
 * @author      Keiner Daniel Bautista Angarita
 * @version     1.0.0
 * @description Análisis profundo de archivos Excel de horarios
 * @license     UCC - Universidad Cooperativa de Colombia sede Bucaramanga
 * @year        2026
 */

ini_set('memory_limit', '2048M');
set_time_limit(900);
require_once 'lib/SimpleXLSX.php';

function analyzeFile($path, $name, $limit = 10) {
    echo "\n=== ANÁLISIS DE: $name ===\n";
    if ($xlsx = \Shuchkin\SimpleXLSX::parse($path)) {
        $rows = $xlsx->rows();
        $total = count($rows);
        echo "Total filas detectadas: $total\n";
        
        $count = 0;
        $valid_rows = [];
        foreach ($rows as $idx => $row) {
            // Ignorar cabeceras y filas muy vacías
            if ($idx < 2) continue; 
            if (count(array_filter($row)) < 3) continue;
            
            $valid_rows[] = $row;
            $count++;
            if ($count >= $limit) break;
        }

        echo "Muestra de datos (primeras $limit filas válidas):\n";
        foreach ($valid_rows as $i => $row) {
            echo "Fila " . ($i+1) . ": " . implode(' | ', array_map(function($v) { return substr(trim($v), 0, 30); }, $row)) . "\n";
        }

        if ($name === 'ADMINISTRATIVOS') {
            echo "\nAnálisis de patrones en Columna 11 (Viernes/Sábados):\n";
            $patterns = [];
            $p_count = 0;
            foreach ($rows as $idx => $row) {
                if ($idx < 2) continue;
                $txt = trim($row[11] ?? '');
                if (!empty($txt) && !isset($patterns[$txt])) {
                    $patterns[$txt] = true;
                    echo "- $txt\n";
                    $p_count++;
                }
                if ($p_count >= 15) break;
            }
        }
    } else {
        echo "Error: " . \Shuchkin\SimpleXLSX::parseError() . "\n";
    }
}

analyzeFile('ARCHIVOS/2610_Formato horarios permanencia_Diigenciado.xlsx', 'DOCENTES 2610');
analyzeFile('ARCHIVOS/HORARIOS PERSONAL ADMINISTRATIVO.xlsx', 'ADMINISTRATIVOS');
