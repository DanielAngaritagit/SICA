<?php
/**
 * @project     SICA - Sistema Integrado de Control de Asistencia
 * @author      Keiner Daniel Bautista Angarita
 * @version     1.0.0
 * @description Script de utilidad para limpiar observaciones anidadas en novedades.
 * @license     UCC - Universidad Cooperativa de Colombia sede Bucaramanga
 * @year        2026
 */

require_once 'config/db.php';

echo "Iniciando limpieza de observaciones anidadas...\n";

try {
    // Buscar novedades anuladas que tengan la palabra 'Antiguo' más de una vez o patrones repetidos
    $stmt = $pdo->query("SELECT id, observacion FROM novedades WHERE estado = 'anulado' AND observacion LIKE '%ANULADO%ANULADO%'");
    $novedades = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $count = 0;
    foreach ($novedades as $n) {
        $id = $n['id'];
        $obs = $n['observacion'];

        // Lógica de limpieza: Intentamos extraer el mensaje más reciente y la observación original
        // Ejemplo: ANULADO (T1): R1. (Antiguo: ANULADO (T1): R1. (Antiguo: ORIG))
        
        // Buscamos el último "(Antiguo: " que no contenga "ANULADO" para encontrar la raíz
        // O simplemente simplificamos eliminando duplicados idénticos.
        
        // Una forma sencilla es buscar la última ocurrencia de "(Antiguo: " y ver qué hay después.
        // Pero si hay varios niveles, queremos el ÚLTIMO que NO sea un ANULADO si existe.
        
        $partes = explode("(Antiguo: ", $obs);
        $mensajePrincipal = trim($partes[0]);
        $original = "";
        
        // Buscamos en las partes de atrás algo que no sea un ANULADO repetido
        for ($i = count($partes) - 1; $i > 0; $i--) {
            $candidato = str_replace(")", "", $partes[$i]);
            if (stripos($candidato, "ANULADO") === false) {
                $original = trim($candidato);
                break;
            }
        }

        $nuevaObs = $mensajePrincipal;
        if (!empty($original)) {
            $nuevaObs .= " (Antiguo: $original)";
        }

        if ($nuevaObs !== $obs) {
            $update = $pdo->prepare("UPDATE novedades SET observacion = ? WHERE id = ?");
            $update->execute([$nuevaObs, $id]);
            echo "ID $id: Limpiado.\n";
            $count++;
        }
    }

    echo "Limpieza finalizada. Total registros corregidos: $count\n";

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
