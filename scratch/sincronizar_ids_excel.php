<?php
/**
 * @project     SICA - Sistema Integrado de Control de Asistencia
 * @author      Keiner Daniel Bautista Angarita
 * @version     1.1.0
 * @description Script para sincronizar los IDs de los empleados con los archivos Excel oficiales.
 * @license     UCC - Universidad Cooperativa de Colombia sede Bucaramanga
 * @year        2026
 */

require_once 'config/db.php';
require_once 'lib/SimpleXLSX.php';

$actualizados = 0;
$errores = [];

function sincronizarDesdeArchivo($pdo, $file, $idCol, $nameCol) {
    global $actualizados, $errores;
    echo "--- Procesando: $file ---\n";
    
    if ($xlsx = \Shuchkin\SimpleXLSX::parse($file)) {
        $rows = $xlsx->rows();
        foreach ($rows as $idx => $row) {
            if ($idx == 0) continue; // Encabezado
            
            $id_excel = isset($row[$idCol]) ? trim($row[$idCol]) : '';
            $nombre_excel = isset($row[$nameCol]) ? trim($row[$nameCol]) : '';
            
            if (empty($nombre_excel) || empty($id_excel)) continue;
            
            // Limpiar ID (quitar ADM- si existe)
            $id_excel = preg_replace('/[^0-9]/', '', $id_excel);
            
            // Buscar empleado en BD por nombre (exacto o similar)
            $stmt = $pdo->prepare("SELECT id, nombre_completo, documento FROM empleados WHERE LOWER(nombre_completo) = LOWER(?)");
            $stmt->execute([$nombre_excel]);
            $emp = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$emp) {
                // Intento con LIKE por si hay espacios extra
                $stmt = $pdo->prepare("SELECT id, nombre_completo, documento FROM empleados WHERE nombre_completo ILIKE ?");
                $stmt->execute(['%' . trim($nombre_excel) . '%']);
                $emp = $stmt->fetch(PDO::FETCH_ASSOC);
            }
            
            if ($emp) {
                if ($emp['documento'] !== $id_excel) {
                    try {
                        $pdo->beginTransaction();
                        
                        // Actualizar documento e id_reloj
                        $stmtUp = $pdo->prepare("UPDATE empleados SET documento = ?, id_reloj = ? WHERE id = ?");
                        $stmtUp->execute([$id_excel, $id_excel, $emp['id']]);
                        
                        // Asegurar que esté en empleado_relojes
                        $stmtReloj = $pdo->prepare("INSERT INTO empleado_relojes (id_empleado, id_reloj) VALUES (?, ?) ON CONFLICT DO NOTHING");
                        $stmtReloj->execute([$emp['id'], $id_excel]);
                        
                        $pdo->commit();
                        $actualizados++;
                        echo "  ✅ Actualizado: {$emp['nombre_completo']} -> ID: $id_excel\n";
                    } catch (Exception $e) {
                        $pdo->rollBack();
                        echo "  ❌ Error actualizando {$emp['nombre_completo']}: " . $e->getMessage() . "\n";
                    }
                }
            } else {
                $errores[] = "No encontrado en BD: $nombre_excel (ID Excel: $id_excel)";
            }
        }
    } else {
        echo "Error leyendo archivo: " . \Shuchkin\SimpleXLSX::parseError() . "\n";
    }
}

// Sincronizar ambos archivos
sincronizarDesdeArchivo($pdo, 'ARCHIVOS/HORARIOS PERSONAL ADMINISTRATIVO.xlsx', 0, 2);
sincronizarDesdeArchivo($pdo, 'ARCHIVOS/2610_Formato horarios permanencia_Diigenciado.xlsx', 1, 2);

echo "\n--- Resumen ---\n";
echo "Total Actualizados: $actualizados\n";
echo "No encontrados: " . count($errores) . "\n";
if (count($errores) > 0) {
    echo "Muestra de no encontrados:\n";
    foreach (array_slice($errores, 0, 10) as $err) echo "  - $err\n";
}
