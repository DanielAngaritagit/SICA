<?php
/**
 * @project     SICA - Sistema Integrado de Control de Asistencia
 * @author      Keiner Daniel Bautista Angarita
 * @version     1.0.0
 * @description Módulo del sistema SICA
 * @license     UCC - Universidad Cooperativa de Colombia sede Bucaramanga
 * @year        2026
 */

require_once 'config/db.php';

// Obtener algunos empleados con relojes vinculados
$stmt = $pdo->query("SELECT e.nombre_completo, r.id_reloj 
                    FROM empleados e 
                    JOIN empleado_relojes r ON e.id = r.id_empleado 
                    WHERE e.estado = 'activo' 
                    LIMIT 2");
$empleados = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (empty($empleados)) {
    // Si no hay vinculados, intentar con documentos directamente (algunos tests usan eso)
    $stmt = $pdo->query("SELECT nombre_completo, documento as id_reloj FROM empleados LIMIT 2");
    $empleados = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

$fecha_hoy = date('Y-m-d');
$csv_content = "";

// Formato 1: Estándar (5 columnas)
// Documento, Nombre, Fecha, Entrada, Salida
foreach ($empleados as $idx => $e) {
    if ($idx == 0) {
        // Registro normal (Entrada a las 8, Salida a las 18)
        $csv_content .= "{$e['id_reloj']},{$e['nombre_completo']},$fecha_hoy,08:00:00,18:00:00\n";
    } else {
        // Registro tarde (Entrada a las 08:30)
        $csv_content .= "{$e['id_reloj']},{$e['nombre_completo']},$fecha_hoy,08:30:00,18:15:00\n";
    }
}

$filename = 'test_hoy_' . date('Ymd') . '.csv';
file_put_contents($filename, $csv_content);

echo "Archivo de prueba generado: $filename\n";
echo "Contenido:\n$csv_content";
?>
