<?php
/**
 * @project     SICA - Sistema Integrado de Control de Asistencia
 * @author      Keiner Daniel Bautista Angarita
 * @version     1.0.1
 * @description Script de reparación de datos mezclados en la tabla empleados
 * @license     UCC - Universidad Cooperativa de Colombia sede Bucaramanga
 * @year        2026
 */

require_once __DIR__ . '/../config/db.php';

echo "--- Iniciando Reparación de Datos de Empleados ---\n";
// Comprobar si existen columnas legacy antes de ejecutar reparaciones que dependan de ellas
$checkCol = $pdo->query("SELECT 1 FROM information_schema.columns WHERE table_name='empleados' AND column_name='cargo'")->fetchColumn();
if (!$checkCol) {
    echo "La columna legacy 'cargo' NO existe en la tabla 'empleados'. Este script de reparación se salta para evitar errores.\n";
    exit;
}

$pdo->beginTransaction();
try {
    // 1. Identificar registros donde el cargo es puramente numérico (probablemente la cédula real)
    // Usamos regex POSIX para PostgreSQL
    $stmt = $pdo->query("SELECT id, documento, nombre_completo, cargo, dependencia FROM empleados WHERE cargo ~ '^[0-9]+$'");
    $afectados = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "Se encontraron " . count($afectados) . " registros con columnas desplazadas.\n";
    
    foreach ($afectados as $row) {
        $id = $row['id'];
        $cedulaReal = $row['cargo'];
        $codigoFacultad = $row['documento']; // Ejemplo: 03ISC, 03ADC
        $nombre = $row['nombre_completo'];
        
        echo "[Reparando] ID: $id | Empleado: $nombre\n";
        echo "   -> Anterior: Doc=$codigoFacultad, Cargo=$cedulaReal\n";
        echo "   -> Nuevo:    Doc=$cedulaReal, Facultad=$codigoFacultad, Cargo='Docente'\n";
        
        // Actualizamos el registro
        // Nota: Asumimos que si tiene código de facultad en el documento y cédula en el cargo, es un Docente de esa facultad.
        $upd = $pdo->prepare("UPDATE empleados SET 
            documento = ?, 
            facultad = ?, 
            cargo = 'Docente', 
            dependencia = NULL 
            WHERE id = ?");
        $upd->execute([$cedulaReal, $codigoFacultad, $id]);
    }
    
    // 2. Limpieza de dependencias que tengan formato de hora (ej: "8:00 a.m.")
    $stmtH = $pdo->query("UPDATE empleados SET dependencia = NULL WHERE dependencia ~ ':[0-9]+' AND id NOT IN (SELECT id FROM empleados WHERE cargo ~ '^[0-9]+$')");
    echo "Limpieza de horas en dependencias: " . $stmtH->rowCount() . " filas adicionales afectadas.\n";

    $pdo->commit();
    echo "\n--- Reparación completada con éxito ---\n";
} catch (Exception $e) {
    $pdo->rollBack();
    echo "\n❌ ERROR durante la reparación: " . $e->getMessage() . "\n";
}
