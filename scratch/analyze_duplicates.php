<?php
/**
 * @project     SICA - Sistema Integrado de Control de Asistencia
 * @author      Keiner Daniel Bautista Angarita
 * @version     1.0.0
 * @description Módulo del sistema SICA
 * @license     UCC - Universidad Cooperativa de Colombia sede Bucaramanga
 * @year        2026
 */

require_once 'config/db.php';

echo "=== Análisis de Empleados Duplicados ===\n\n";

// Buscar documentos con más de un registro
$sqlDocs = "SELECT documento, COUNT(*) as cantidad, STRING_AGG(nombre_completo, ' | ') as nombres 
            FROM empleados 
            GROUP BY documento 
            HAVING COUNT(*) > 1";
$stmtDocs = $pdo->query($sqlDocs);
$duplicadosDocs = $stmtDocs->fetchAll(PDO::FETCH_ASSOC);

if (!empty($duplicadosDocs)) {
    echo "Registros con el mismo DOCUMENTO:\n";
    foreach ($duplicadosDocs as $d) {
        echo "- Documento: {$d['documento']} | Cantidad: {$d['cantidad']} | Nombres: [{$d['nombres']}]\n";
    }
}
else {
    echo "No hay registros con documentos idénticos.\n";
}

echo "\n";

// Buscar nombres con diferentes grafías (mayúsculas/minúsculas) que podrían ser la misma persona
$sqlNombres = "SELECT LOWER(nombre_completo) as nombre_norm, COUNT(*) as cantidad, 
               STRING_AGG(nombre_completo, ' | ') as nombres, 
               STRING_AGG(documento, ' | ') as documentos
               FROM empleados 
               GROUP BY LOWER(nombre_completo)
               HAVING COUNT(*) > 1";
$stmtNombres = $pdo->query($sqlNombres);
$duplicadosNombres = $stmtNombres->fetchAll(PDO::FETCH_ASSOC);

if (!empty($duplicadosNombres)) {
    echo "Registros con nombres similares (ignorable case):\n";
    foreach ($duplicadosNombres as $n) {
        echo "- Nombre Base: {$n['nombre_norm']} | Cantidad: {$n['cantidad']}\n";
        echo "  Diferentes formas: [{$n['nombres']}]\n";
        echo "  Diferentes documentos: [{$n['documentos']}]\n";
    }
}
else {
    echo "No hay registros con nombres similares en diferentes casos.\n";
}

echo "\n";

// Revisar si hay documentos que solo varían en ceros a la izquierda
$stmtAll = $pdo->query("SELECT id, documento, nombre_completo FROM empleados");
$all = $stmtAll->fetchAll(PDO::FETCH_ASSOC);
$normDocs = [];
echo "Registros que podrían ser duplicados por ceros a la izquierda:\n";
foreach ($all as $e) {
    $doc = ltrim($e['documento'], '0');
    if (isset($normDocs[$doc])) {
        echo "- El ID {$e['id']} (Doc: {$e['documento']}, Nombre: {$e['nombre_completo']}) parece ser duplicado de\n";
        echo "  El ID {$normDocs[$doc]['id']} (Doc: {$normDocs[$doc]['doc']}, Nombre: {$normDocs[$doc]['nombre']})\n";
    }
    else {
        $normDocs[$doc] = ['id' => $e['id'], 'doc' => $e['documento'], 'nombre' => $e['nombre_completo']];
    }
}
