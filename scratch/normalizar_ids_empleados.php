<?php
/**
 * @project     SICA - Sistema Integrado de Control de Asistencia
 * @author      Keiner Daniel Bautista Angarita
 * @version     1.0.0
 * @description Script para normalizar IDs de empleados (quitar prefijos ADM-).
 * @license     UCC - Universidad Cooperativa de Colombia sede Bucaramanga
 * @year        2026
 */

require_once 'config/db.php';

try {
    echo "--- Normalizando IDs de Empleados (Campo documento) ---\n";
    
    // Buscar empleados con prefijo ADM-
    $stmt = $pdo->query("SELECT id, documento, nombre_completo FROM empleados WHERE documento ILIKE 'ADM-%'");
    $empleados_adm = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "Se encontraron " . count($empleados_adm) . " empleados con prefijo ADM-.\n";
    
    foreach ($empleados_adm as $emp) {
        $id_actual = $emp['id'];
        $doc_actual = $emp['documento'];
        $doc_limpio = preg_replace('/[^0-9]/', '', $doc_actual); // Dejar solo números
        
        if (empty($doc_limpio)) {
            echo "  ⚠️ No se pudo limpiar el ID '{$doc_actual}' para {$emp['nombre_completo']}. Saltando...\n";
            continue;
        }
        
        echo "  Procesando: '{$doc_actual}' -> '{$doc_limpio}' ({$emp['nombre_completo']})\n";
        
        // Verificar si ya existe otro empleado con el ID limpio
        $stmt_check = $pdo->prepare("SELECT id, nombre_completo FROM empleados WHERE documento = ? AND id != ?");
        $stmt_check->execute([$doc_limpio, $id_actual]);
        $dup = $stmt_check->fetch(PDO::FETCH_ASSOC);
        
        if ($dup) {
            echo "  ⚠️ DUPLICADO ENCONTRADO: El ID '{$doc_limpio}' ya lo tiene '{$dup['nombre_completo']}'.\n";
            echo "  Fusionando registros (Migrando asistencia y novedades)...\n";
            
            try {
                $pdo->beginTransaction();
                
                // Mover asistencia
                $pdo->prepare("UPDATE asistencia SET id_empleado = ? WHERE id_empleado = ? ON CONFLICT DO NOTHING")
                    ->execute([$dup['id'], $id_actual]);
                // Eliminar asistencia que falló por conflicto (ya existía en el destino)
                $pdo->prepare("DELETE FROM asistencia WHERE id_empleado = ?")->execute([$id_actual]);
                
                // Mover novedades
                $pdo->prepare("UPDATE novedades SET id_empleado = ? WHERE id_empleado = ?")->execute([$dup['id'], $id_actual]);
                
                // Mover relojes
                $pdo->prepare("UPDATE empleado_relojes SET id_empleado = ? WHERE id_empleado = ? ON CONFLICT DO NOTHING")
                    ->execute([$dup['id'], $id_actual]);
                $pdo->prepare("DELETE FROM empleado_relojes WHERE id_empleado = ?")->execute([$id_actual]);
                
                // Mover historial de horarios
                $pdo->prepare("UPDATE empleado_horarios SET id_empleado = ? WHERE id_empleado = ?")->execute([$dup['id'], $id_actual]);
                
                // Eliminar el registro duplicado (el que tenía ADM-)
                $pdo->prepare("DELETE FROM empleados WHERE id = ?")->execute([$id_actual]);
                
                $pdo->commit();
                echo "  ✅ Fusión completada con éxito.\n";
            } catch (Exception $e) {
                $pdo->rollBack();
                echo "  ❌ Error en fusión: " . $e->getMessage() . "\n";
            }
        } else {
            // No hay duplicado, simplemente actualizar el documento
            $stmt_up = $pdo->prepare("UPDATE empleados SET documento = ? WHERE id = ?");
            if ($stmt_up->execute([$doc_limpio, $id_actual])) {
                echo "  ✅ Actualizado correctamente.\n";
            } else {
                echo "  ❌ Error al actualizar.\n";
            }
        }
    }
    
    echo "--- Normalización de IDs completada ---\n";

} catch (Exception $e) {
    echo "ERROR CRÍTICO: " . $e->getMessage() . "\n";
}
