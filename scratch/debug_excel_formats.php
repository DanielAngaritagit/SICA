<?php
/**
 * @project     SICA - Sistema Integrado de Control de Asistencia
 * @author      Keiner Daniel Bautista Angarita
 * @version     1.0.0
 * @description Script de diagnóstico para analizar formatos de Excel
 * @license     UCC - Universidad Cooperativa de Colombia sede Bucaramanga
 * @year        2026
 */

// Aumentar límites para archivos grandes (21MB+ Excel)
ini_set('memory_limit', '2048M');
set_time_limit(600);

require_once 'lib/SimpleXLSX.php';

$files = [
    'ARCHIVOS/2610_Formato horarios permanencia_Diigenciado.xlsx',
    'ARCHIVOS/HORARIOS PERSONAL ADMINISTRATIVO.xlsx'
];

foreach ($files as $file) {
    echo "--- Analizando: $file ---\n";
    if ($xlsx = \Shuchkin\SimpleXLSX::parse($file)) {
        $rows = $xlsx->rows();
        echo "Total filas: " . count($rows) . "\n";
        echo "Cabeceras (Fila 1):\n";
        print_r($rows[0]);
        echo "Fila 2:\n";
        if (isset($rows[1])) print_r($rows[1]);
        echo "\n";
    } else {
        echo "Error al abrir: " . \Shuchkin\SimpleXLSX::parseError() . "\n";
    }
}
