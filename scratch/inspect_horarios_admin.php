<?php
/**
 * Script temporal de diagnóstico - NO dejar en producción
 * Inspecciona la estructura de los archivos Excel de horarios
 */
require_once __DIR__ . '/lib/SimpleXLSX.php';

header('Content-Type: text/html; charset=utf-8');
echo '<html><head><meta charset="utf-8"><style>
    body { font-family: monospace; font-size: 12px; padding: 20px; }
    table { border-collapse: collapse; margin: 10px 0; }
    td, th { border: 1px solid #ccc; padding: 4px 8px; }
    th { background: #333; color: #fff; }
    tr:nth-child(even) { background: #f5f5f5; }
    .section { background: #0077cc; color: white; padding: 8px; margin: 20px 0 5px 0; font-size: 14px; font-weight: bold; }
    .col-idx { color: #999; font-size: 10px; }
    .num { color: blue; }
    .time { color: green; font-weight: bold; }
    .empty { color: #ccc; }
</style></head><body>';

$archivos = [
    'HORARIOS PERSONAL ADMINISTRATIVO'    => __DIR__ . '/ARCHIVOS/HORARIOS PERSONAL ADMINISTRATIVO.xlsx',
    '2610_Formato horarios permanencia'    => __DIR__ . '/ARCHIVOS/2610_Formato horarios permanencia_Diigenciado.xlsx',
];

foreach ($archivos as $titulo => $ruta) {
    echo "<div class='section'>📄 {$titulo}</div>";

    if (!file_exists($ruta)) {
        echo "<p style='color:red'>❌ Archivo no encontrado: {$ruta}</p>";
        continue;
    }

    if ($xlsx = \Shuchkin\SimpleXLSX::parse($ruta)) {
        $sheets = $xlsx->sheetNames();
        echo "<p>Hojas encontradas (" . count($sheets) . "): <strong>" . implode(', ', $sheets) . "</strong></p>";

        foreach ($sheets as $sheet_idx => $sheet_name) {
            $rows = $xlsx->rows($sheet_idx);
            $total = count($rows);
            echo "<p>Hoja: <strong>{$sheet_name}</strong> — {$total} filas</p>";
            echo "<p>Mostrando primeras 20 filas con índices de columna:</p>";
            echo "<table>";
            
            // Header de índices
            $max_cols = 0;
            foreach (array_slice($rows, 0, 20) as $r) {
                if (count($r) > $max_cols) $max_cols = count($r);
            }
            
            echo "<tr><th>Fila</th>";
            for ($c = 0; $c < min($max_cols, 35); $c++) {
                echo "<th class='col-idx'>[{$c}]</th>";
            }
            echo "</tr>";
            
            foreach (array_slice($rows, 0, 20) as $ri => $row) {
                echo "<tr><th>" . ($ri + 1) . "</th>";
                for ($c = 0; $c < min($max_cols, 35); $c++) {
                    $v = trim(strval($row[$c] ?? ''));
                    $cls = '';
                    if ($v === '') $cls = 'class="empty"';
                    elseif (is_numeric($v)) $cls = 'class="num"';
                    elseif (preg_match('/\d{1,2}:\d{2}/', $v)) $cls = 'class="time"';
                    $display = htmlspecialchars($v !== '' ? $v : '·');
                    echo "<td {$cls}>{$display}</td>";
                }
                echo "</tr>";
            }
            echo "</table>";
            
            // Mostrar total de columnas de la primera fila no vacía
            foreach ($rows as $r) {
                $filled = array_filter($r, fn($v) => trim(strval($v)) !== '');
                if (count($filled) >= 3) {
                    echo "<p>⬆️ Primera fila con datos: <strong>" . count($r) . " columnas</strong> (" . count($filled) . " con datos)</p>";
                    break;
                }
            }
            break; // Solo primera hoja por ahora
        }
    } else {
        echo "<p style='color:red'>❌ Error al parsear: " . \Shuchkin\SimpleXLSX::parseError() . "</p>";
    }
}

echo "</body></html>";
