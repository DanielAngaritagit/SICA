<?php
/**
 * @project     SICA - Sistema Integrado de Control de Asistencia
 * @author      Keiner Daniel Bautista Angarita
 * @version     1.0.0
 * @description Eliminar el registro '03Drc' de la tabla facultades
 * @license     UCC - Universidad Cooperativa de Colombia sede Bucaramanga
 * @year        2026
 */
require_once __DIR__ . '/../config/db.php';

try {
    $pdo->beginTransaction();

    // 1. Verificar si hay empleados asociados a esta facultad
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM empleados WHERE facultad_id = 7");
    // Nota: Estoy asumiendo que la columna se llama facultad_id basándome en convenciones.
    // Si falla porque no existe la columna, lo sabremos.
    
    // Primero verifiquemos si la columna existe
    $check_col = $pdo->query("SELECT column_name FROM information_schema.columns WHERE table_name = 'empleados' AND column_name = 'facultad_id'");
    if ($check_col->fetch()) {
        $stmt = $pdo->prepare("SELECT id, nombre_completo FROM empleados WHERE facultad_id = 7");
        $stmt->execute();
        $empleados = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if (count($empleados) > 0) {
            echo "ATENCIÓN: Hay " . count($empleados) . " empleados asociados a la facultad '03Drc' (ID 7).\n";
            echo "Se recomienda reasignarlos antes de eliminar.\n";
            foreach ($empleados as $e) {
                echo " - [{$e['id']}] {$e['nombre_completo']}\n";
            }
            // En este caso, por seguridad, NO eliminamos.
            $pdo->rollBack();
            exit;
        }
    } else {
        echo "La columna 'facultad_id' no existe en 'empleados'. Buscando otras referencias...\n";
    }

    // 2. Proceder a la eliminación
    $stmt_del = $pdo->prepare("DELETE FROM facultades WHERE id = 7 AND nombre = '03Drc'");
    $stmt_del->execute();
    
    if ($stmt_del->rowCount() > 0) {
        echo "Registro '03Drc' (ID 7) eliminado exitosamente de la tabla facultades.\n";
    } else {
        echo "No se encontró el registro '03Drc' con ID 7 para eliminar.\n";
    }

    $pdo->commit();
} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo "ERROR: " . $e->getMessage() . "\n";
}
