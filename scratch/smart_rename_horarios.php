<?php
/**
 * @project     SICA - Sistema Integrado de Control de Asistencia
 * @author      Keiner Daniel Bautista Angarita
 * @version     1.0.0
 * @description Renombrado inteligente de plantillas basado en cargos reales
 * @license     UCC - Universidad Cooperativa de Colombia sede Bucaramanga
 * @year        2026
 */

require_once 'config/db.php';

try {
    // 1. Obtener la lista de cargos predominantes por cada horario
    $sql = "WITH CargoConteo AS (
                SELECT e.id_horario, COALESCE(c.nombre, 'Sin cargo') as cargo, COUNT(*) as cantidad,
                ROW_NUMBER() OVER(PARTITION BY e.id_horario ORDER BY COUNT(*) DESC) as rank
                FROM empleados e
                LEFT JOIN cargos c ON e.id_cargo = c.id
                WHERE e.id_horario IS NOT NULL
                GROUP BY e.id_horario, COALESCE(c.nombre, 'Sin cargo')
            )
            SELECT h.id, h.entrada_am, h.salida_am, h.entrada_pm, h.salida_pm, cc.cargo
            FROM horarios h
            JOIN CargoConteo cc ON h.id = cc.id_horario
            WHERE cc.rank = 1";
    
    $stmt = $pdo->query($sql);
    $count = 0;

    while ($row = $stmt->fetch()) {
        $cargo_raw = strtoupper($row['cargo']);
        $nombre_base = "HORARIO";

        // Mapeo amigable de cargos a nombres de horarios
        if (strpos($cargo_raw, 'PROFESOR') !== false || strpos($cargo_raw, 'DOCENTE') !== false) {
            if (strpos($cargo_raw, 'TC') !== false || strpos($cargo_raw, 'TIEMPO COMPLETO') !== false) 
                $nombre_base = "DOCENTE TIEMPO COMPLETO";
            elseif (strpos($cargo_raw, 'CATEDRA') !== false) 
                $nombre_base = "DOCENTE CÁTEDRA";
            else 
                $nombre_base = "DOCENTE";
        } elseif (strpos($cargo_raw, 'ADMINISTRATIVO') !== false || strpos($cargo_raw, 'JEFE') !== false || strpos($cargo_raw, 'COORDINADOR') !== false || strpos($cargo_raw, 'ANALISTA') !== false) {
            $nombre_base = "ADMINISTRATIVO";
        } elseif (strpos($cargo_raw, 'SERVICIOS GENERALES') !== false || strpos($cargo_raw, 'ASEO') !== false || strpos($cargo_raw, 'MANTENIMIENTO') !== false) {
            $nombre_base = "SERVICIOS GENERALES / AUXILIAR";
        } elseif (strpos($cargo_raw, 'APRENDIZ') !== false) {
            $nombre_base = "ESTUDIANTE";
        } elseif (strpos($cargo_raw, 'JUDICANTE') !== false) {
            $nombre_base = "PRACTICANTE";
        }

        // Construir string de horas para desambiguar
        $h_parts = [];
        if ($row['entrada_am']) $h_parts[] = date('h:ia', strtotime($row['entrada_am'])) . "-" . date('h:ia', strtotime($row['salida_am']));
        if ($row['entrada_pm']) $h_parts[] = date('h:ia', strtotime($row['entrada_pm'])) . "-" . date('h:ia', strtotime($row['salida_pm']));
        
        $nombre_final = $nombre_base . " (" . implode(' / ', $h_parts) . ")";

        // Actualizar el nombre en la base de datos
        $stmtUp = $pdo->prepare("UPDATE horarios SET nombre = ? WHERE id = ?");
        $stmtUp->execute([$nombre_final, $row['id']]);
        $count++;
    }

    echo "Se han renombrado $count plantillas de horarios con éxito.\n";

} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
