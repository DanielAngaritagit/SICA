<?php
require_once 'lib/SimpleXLSX.php';

$archivo_docentes = 'C:\Apache24\htdocs\SICA\ARCHIVOS\2610_Formato horarios permanencia_Diigenciado.xlsx';
$archivo_admin = 'C:\Apache24\htdocs\SICA\ARCHIVOS\HORARIOS PERSONAL ADMINISTRATIVO.xlsx';

function normalizar($texto) {
    return trim(mb_strtolower($texto, 'UTF-8'));
}

$personal_docente = [];
$personal_admin = [];

// Leer Docentes
if ($xlsx = \Shuchkin\SimpleXLSX::parse($archivo_docentes)) {
    foreach ($xlsx->rows() as $idx => $row) {
        $nombre = normalizar($row[2] ?? '');
        $id = trim($row[3] ?? '');
        if (strlen($nombre) > 5) {
            $personal_docente[$nombre] = ['id' => $id, 'fila' => $idx];
        }
    }
}

// Leer Administrativos
if ($xlsx = \Shuchkin\SimpleXLSX::parse($archivo_admin)) {
    foreach ($xlsx->rows() as $idx => $row) {
        $nombre = normalizar($row[2] ?? '');
        $id = trim($row[0] ?? '');
        if (strlen($nombre) > 5) {
            $personal_admin[$nombre] = ['id' => $id, 'fila' => $idx];
        }
    }
}

echo "🔍 AUDITORÍA DE DUPLICADOS (SICA)\n";
echo "==================================\n\n";

$duplicados_nombre = [];
foreach ($personal_docente as $nombre => $datos) {
    if (isset($personal_admin[$nombre])) {
        $duplicados_nombre[] = [
            'nombre' => ucwords($nombre),
            'id_doc' => $datos['id'],
            'id_adm' => $personal_admin[$nombre]['id']
        ];
    }
}

if (count($duplicados_nombre) > 0) {
    echo "⚠️ Se encontraron " . count($duplicados_nombre) . " personas duplicadas (aparecen en ambos archivos):\n\n";
    echo str_pad("NOMBRE", 40) . " | " . str_pad("ID DOCENTE", 15) . " | " . str_pad("ID ADMIN", 15) . "\n";
    echo str_repeat("-", 75) . "\n";
    foreach ($duplicados_nombre as $d) {
        echo str_pad($d['nombre'], 40) . " | " . str_pad($d['id_doc'], 15) . " | " . str_pad($d['id_adm'], 15) . "\n";
    }
} else {
    echo "✅ No se encontraron nombres duplicados entre ambos archivos.\n";
}

echo "\n----------------------------------\n";
echo "Estadísticas finales:\n";
echo "- Total Docentes: " . count($personal_docente) . "\n";
echo "- Total Administrativos: " . count($personal_admin) . "\n";
echo "- Total Únicos Reales: " . (count($personal_docente) + count($personal_admin) - count($duplicados_nombre)) . "\n";
