<?php
/**
 * @project     SICA - Sistema Integrado de Control de Asistencia
 * @author      Keiner Daniel Bautista Angarita
 * @version     1.0.0
 * @description Script para consolidar cargos, facultades y dependencias similares.
 * @license     UCC - Universidad Cooperativa de Colombia sede Bucaramanga
 * @year        2026
 */

require_once 'config/db.php';

function consolidarCatalogo($pdo, $tabla, $columna_nombre = 'nombre') {
    echo "--- Consolidando Tabla: $tabla ---\n";
    
    // Obtener todos los registros
    $stmt = $pdo->query("SELECT id, $columna_nombre FROM $tabla ORDER BY id ASC");
    $registros = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $mapeo = []; // id_viejo => id_nuevo
    $procesados = [];
    
    foreach ($registros as $idx => $r1) {
        if (in_array($r1['id'], $procesados)) continue;
        
        $maestro = $r1;
        $procesados[] = $r1['id'];
        
        for ($j = $idx + 1; $j < count($registros); $j++) {
            $r2 = $registros[$j];
            if (in_array($r2['id'], $procesados)) continue;
            
            // Lógica de similitud
            $n1 = mb_strtolower(trim($r1[$columna_nombre]));
            $n2 = mb_strtolower(trim($r2[$columna_nombre]));
            
            // Quitar acentos para comparar
            $n1_no_acc = strtr(utf8_decode($n1), utf8_decode('àáâãäçèéêëìíîïñòóôõöùúûüýÿ'), 'aaaaaceeeeiiiinooooouuuuyy');
            $n2_no_acc = strtr(utf8_decode($n2), utf8_decode('àáâãäçèéêëìíîïñòóôõöùúûüýÿ'), 'aaaaaceeeeiiiinooooouuuuyy');
            
            $es_duplicado = false;
            
            if ($n1_no_acc == $n2_no_acc) {
                $es_duplicado = true;
            } else {
                similar_text($n1, $n2, $perc);
                if ($perc > 90) { // Umbral alto para evitar falsos positivos
                    $es_duplicado = true;
                }
            }
            
            if ($es_duplicado) {
                // Decidir cuál es el nombre "mejor" (usualmente el que tiene acentos o es más largo)
                // En este caso, usaremos el primero encontrado como maestro pero podríamos mejorar esto
                $mapeo[$r2['id']] = $r1['id'];
                $procesados[] = $r2['id'];
                echo "  Merging: '{$r2[$columna_nombre]}' -> '{$r1[$columna_nombre]}'\n";
            }
        }
    }
    
    if (empty($mapeo)) {
        echo "  No se encontraron duplicados.\n";
        return;
    }
    
    // Ejecutar cambios
    try {
        $pdo->beginTransaction();
        
        $fk_column = "id_" . rtrim($tabla, 's');
        
        foreach ($mapeo as $id_viejo => $id_nuevo) {
            // Actualizar empleados
            $stmtUp = $pdo->prepare("UPDATE empleados SET $fk_column = ? WHERE $fk_column = ?");
            $stmtUp->execute([$id_nuevo, $id_viejo]);
            
            // Eliminar registro duplicado del catálogo
            $stmtDel = $pdo->prepare("DELETE FROM $tabla WHERE id = ?");
            $stmtDel->execute([$id_viejo]);
        }
        
        $pdo->commit();
        echo "--- Éxito: " . count($mapeo) . " registros consolidados en $tabla ---\n\n";
    } catch (Exception $e) {
        $pdo->rollBack();
        echo "--- ERROR en $tabla: " . $e->getMessage() . " ---\n\n";
    }
}

try {
    consolidarCatalogo($pdo, 'cargos');
    consolidarCatalogo($pdo, 'facultades');
    consolidarCatalogo($pdo, 'dependencias');
    
    echo "Sincronizando campos VARCHAR con IDs...\n";
    $pdo->exec("UPDATE empleados e SET cargo = (SELECT nombre FROM cargos WHERE id = e.id_cargo) WHERE id_cargo IS NOT NULL");
    $pdo->exec("UPDATE empleados e SET facultad = (SELECT nombre FROM facultades WHERE id = e.id_facultad) WHERE id_facultad IS NOT NULL");
    $pdo->exec("UPDATE empleados e SET dependencia = (SELECT nombre FROM dependencias WHERE id = e.id_dependencia) WHERE id_dependencia IS NOT NULL");
    echo "Sincronización completa.\n";

} catch (Exception $e) {
    echo "ERROR CRÍTICO: " . $e->getMessage() . "\n";
}
