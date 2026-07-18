<?php
/**
 * @project     SICA - Sistema Integrado de Control de Asistencia
 * @author      Keiner Daniel Bautista Angarita
 * @version     1.1.0
 * @description Script de emergencia para eliminar duplicados sin ID Reloj
 * @license     UCC - Universidad Cooperativa de Colombia sede Bucaramanga
 * @year        2026
 */

require_once __DIR__ . '/../config/db.php';

try {
    $pdo->beginTransaction();

    // 1. Identificar empleados creados hoy con id_reloj vacío o nulo
    // Estos son los duplicados erróneos generados por la carga de reportes.
    $sqlDelete = "DELETE FROM empleados 
                  WHERE (id_reloj IS NULL OR id_reloj = '' OR id_reloj = ' ') 
                  AND created_at >= CURRENT_DATE";
    
    $count = $pdo->exec($sqlDelete);

    $pdo->commit();
    echo "Limpieza completada.\n";
    echo "Se eliminaron $count registros duplicados que no tenían ID Biométrico.\n";

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo "Error: " . $e->getMessage();
}
