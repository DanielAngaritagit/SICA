<?php
/**
 * @project     SICA - Sistema Integrado de Control de Asistencia
 * @author      Keiner Daniel Bautista Angarita
 * @version     1.0.0
 * @description Script para convertir fechas YYYY-MM-DD a DD/MM/YYYY en las observaciones.
 * @license     UCC - Universidad Cooperativa de Colombia sede Bucaramanga
 * @year        2026
 */

require_once 'config/db.php';

echo "Iniciando re-formateo de fechas en observaciones...\n";

try {
    $stmt = $pdo->query("SELECT id, observacion FROM novedades WHERE observacion LIKE 'ANULADO (%'");
    $novedades = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $count = 0;
    foreach ($novedades as $n) {
        $id = $n['id'];
        $obs = $n['observacion'];

        // Buscar patrón ANULADO (YYYY-MM-DD HH:MM:SS) o similar
        // Ejemplo: ANULADO (2026-04-28 16:47):
        if (preg_match('/ANULADO \((\d{4})-(\d{2})-(\d{2}) (.*?)\):/', $obs, $matches)) {
            $anio = $matches[1];
            $mes = $matches[2];
            $dia = $matches[3];
            $restoHora = $matches[4]; // Puede ser 16:47 o 04:47 PM

            $nuevaFecha = "$dia/$mes/$anio $restoHora";
            $nuevaObs = str_replace("ANULADO ($anio-$mes-$dia $restoHora):", "ANULADO ($nuevaFecha):", $obs);

            if ($nuevaObs !== $obs) {
                $update = $pdo->prepare("UPDATE novedades SET observacion = ? WHERE id = ?");
                $update->execute([$nuevaObs, $id]);
                echo "ID $id: Fecha corregida a $nuevaFecha\n";
                $count++;
            }
        }
    }

    echo "Proceso finalizado. Registros actualizados: $count\n";

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
