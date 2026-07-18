<?php
require_once __DIR__ . '/../config/db.php';

echo "--- Iniciando Súper Reparación de Datos (Fusión y Limpieza) ---\n";

$pdo->beginTransaction();
try {
    // 1. Obtener los 9 sospechosos
    $stmt = $pdo->query("SELECT id, documento, nombre_completo, cargo, dependencia FROM empleados WHERE cargo ~ '^[0-9]+$'");
    $afectados = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($afectados as $row) {
        $idBasura = $row['id'];
        $cedulaEnCargo = $row['cargo'];
        $codigoFacultad = $row['documento'];
        $nombre = $row['nombre_completo'];
        
        echo "[Analizando] ID: $idBasura | Empleado: $nombre | Cédula en Cargo: $cedulaEnCargo\n";
        
        // Buscar si existe un registro "bueno" con esa cédula
        $stmtB = $pdo->prepare("SELECT id FROM empleados WHERE documento = ? AND id != ?");
        $stmtB->execute([$cedulaEnCargo, $idBasura]);
        $idBueno = $stmtB->fetchColumn();
        
        if ($idBueno) {
            echo "   -> FUSIÓN: Existe registro bueno (ID: $idBueno). Migrando datos...\n";
            
            // Migrar asistencias
            $updAsis = $pdo->prepare("UPDATE asistencia SET id_empleado = ? WHERE id_empleado = ?");
            $updAsis->execute([$idBueno, $idBasura]);
            echo "      - Migradas " . $updAsis->rowCount() . " asistencias.\n";
            
            // Migrar novedades
            $updNov = $pdo->prepare("UPDATE novedades SET id_empleado = ? WHERE id_empleado = ?");
            $updNov->execute([$idBueno, $idBasura]);
            echo "      - Migradas " . $updNov->rowCount() . " novedades.\n";
            
            // Actualizar datos del bueno si están vacíos
            $pdo->prepare("UPDATE empleados SET facultad = ? WHERE id = ? AND (facultad IS NULL OR facultad = '')")
                ->execute([$codigoFacultad, $idBueno]);
            
            // Borrar el basura
            $pdo->prepare("DELETE FROM empleados WHERE id = ?")->execute([$idBasura]);
            echo "      - Registro basura eliminado.\n";
        } else {
            echo "   -> REPARACIÓN: No existe registro bueno. Corrigiendo el actual...\n";
            $upd = $pdo->prepare("UPDATE empleados SET 
                documento = ?, 
                facultad = ?, 
                cargo = 'Docente', 
                dependencia = NULL 
                WHERE id = ?");
            $upd->execute([$cedulaEnCargo, $codigoFacultad, $idBasura]);
            echo "      - Registro actualizado correctamente.\n";
        }
    }
    
    // 2. Limpieza general de dependencias con horas
    $stmtLimpiar = $pdo->query("UPDATE empleados SET dependencia = NULL WHERE dependencia ~ ':[0-9]+'");
    echo "Limpieza de horas en dependencias: " . $stmtLimpiar->rowCount() . " registros limpiados.\n";

    $pdo->commit();
    echo "\n--- Súper Reparación finalizada con éxito ---\n";
} catch (Exception $e) {
    $pdo->rollBack();
    echo "\n❌ ERROR: " . $e->getMessage() . "\n";
}
