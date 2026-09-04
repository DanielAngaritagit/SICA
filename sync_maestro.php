<?php
/**
 * @project     SICA - Sistema Integrado de Control de Asistencia
 * @author      Keiner Daniel Bautista Angarita
 * @version     1.1.0
 * @description Sincronizador Maestro de Catálogos y Datos entre Local y VM.
 * @license     UCC - Universidad Cooperativa de Colombia sede Bucaramanga
 * @year        2026
 */
require_once 'includes/auth.php';
restrictTo('super_admin');

require_once 'config/db.php';
require_once 'includes/helpers.php';

// Estilo básico institucional
echo "<style>
    body { font-family: sans-serif; padding: 40px; background: #f4f7f6; color: #333; line-height: 1.6; }
    .card { background: #fff; padding: 30px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); max-width: 800px; margin: auto; }
    h2 { color: #00acc9; border-bottom: 2px solid #eee; padding-bottom: 10px; }
    .btn { display: inline-block; padding: 12px 25px; background: #00acc9; color: #fff; text-decoration: none; border-radius: 50px; font-weight: bold; margin: 10px 5px; transition: 0.3s; }
    .btn:hover { background: #007a8e; transform: translateY(-2px); }
    .btn-secondary { background: #6c757d; }
    .log { background: #222; color: #0f0; padding: 15px; border-radius: 8px; font-family: monospace; font-size: 0.9rem; margin: 20px 0; overflow-x: auto; }
    .alert { padding: 15px; border-radius: 8px; margin-bottom: 20px; }
    .alert-success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
</style>";

echo "<div class='card'>";
echo "<h2>Sincronizador Maestro SICA (Local ↔ VM)</h2>";
echo "<p>Este script sincroniza el catálogo de novedades y permite mover datos entre máquinas.</p>";

$log = "";

// 1. SIEMPRE ACTUALIZAR CATÁLOGO AL CARGAR
try {
    // Asegurar columna
    $pdo->exec("ALTER TABLE tipos_novedad ADD COLUMN IF NOT EXISTS categoria VARCHAR(100)");
    
    $tipos = [
        ['Licencia por Luto', 'licencia_luto', 'Licencias Remuneradas'],
        ['Calamidad Doméstica', 'calamidad_domestica', 'Licencias Remuneradas'],
        ['Licencia Matrimonio', 'licencia_matrimonio', 'Licencias Remuneradas'],
        ['Permiso Votación', 'permiso_votacion', 'Licencias Remuneradas'],
        ['Día de la Familia', 'dia_familia', 'Licencias Remuneradas'],
        ['Citas Médicas', 'cita_medica', 'Salud y Bienestar'],
        ['Uso de Bicicleta', 'uso_bicicleta', 'Salud y Bienestar'],
        ['Obligaciones Escolares', 'obligaciones_escolares', 'Salud y Bienestar'],
        ['Maternidad', 'licencia_maternidad', 'Protección Social'],
        ['Paternidad', 'licencia_paternidad', 'Protección Social'],
        ['Incapacidad Común', 'incapacidad_comun', 'Protección Social'],
        ['Incapacidad Laboral', 'incapacidad_laboral', 'Protección Social'],
        ['Recargo Dominical', 'recargo_dominical', 'Otros / Técnicos'],
        ['Recargo Nocturno', 'recargo_nocturno', 'Otros / Técnicos'],
        ['Cambio de Turno', 'turno_asignado', 'Otros / Técnicos']
    ];

    foreach ($tipos as $t) {
        $stmt = $pdo->prepare("INSERT INTO tipos_novedad (nombre, codigo, categoria) 
                               VALUES (?, ?, ?) 
                               ON CONFLICT (codigo) DO UPDATE SET categoria = EXCLUDED.categoria, nombre = EXCLUDED.nombre");
        $stmt->execute($t);
    }
    $log .= "✅ Catálogo de 15 tipos actualizado/verificado.\n";
} catch (Exception $e) { $log .= "❌ Error en Catálogo: " . $e->getMessage() . "\n"; }

// 2. ACCIONES DE EXPORTACIÓN / IMPORTACIÓN
if (isset($_GET['action'])) {
    if ($_GET['action'] == 'export') {
        try {
            // Exportación enriquecida con el código del tipo para evitar errores de ID
            $data = $pdo->query("SELECT n.*, tn.codigo as tipo_codigo FROM novedades n JOIN tipos_novedad tn ON n.id_tipo_novedad = tn.id")->fetchAll(PDO::FETCH_ASSOC);
            file_put_contents('novedades_backup.json', json_encode($data));
            $log .= "✅ EXPORTACIÓN EXITOSA: " . count($data) . " registros guardados en 'novedades_backup.json'.\n";
            echo "<div class='alert alert-success'>Archivo generado. Ahora cópialo a la VM.</div>";
        } catch (Exception $e) { $log .= "❌ Error Exportando: " . $e->getMessage() . "\n"; }
    }

    if ($_GET['action'] == 'import') {
        if (file_exists('novedades_backup.json')) {
            try {
                $pdo->beginTransaction();
                $backup_data = json_decode(file_get_contents('novedades_backup.json'), true);
                $log .= "⚠ Iniciando importación inteligente (mapeo por códigos)...\n";

                $pdo->exec("TRUNCATE TABLE novedades CASCADE");
                $stmt = $pdo->prepare("INSERT INTO novedades (id_empleado, id_tipo_novedad, fecha_inicio, fecha_fin, hora_inicio, hora_fin, observacion, estado, id_horario_asignado, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                
                // Mapear catálogo local para velocidad
                $catalog = $pdo->query("SELECT id, codigo FROM tipos_novedad")->fetchAll(PDO::FETCH_KEY_PAIR);
                $catalog_flipped = array_flip($catalog); // [codigo => id]

                foreach ($backup_data as $r) {
                    // Buscar ID en esta máquina usando el código del backup
                    $id_local = $catalog_flipped[$r['tipo_codigo']] ?? null;
                    
                    if (!$id_local) {
                        $log .= "⚠ Advertencia: Código '{$r['tipo_codigo']}' no encontrado en catálogo. Saltando registro.\n";
                        continue;
                    }

                    $stmt->execute([
                        $r['id_empleado'], 
                        $id_local,
                        $r['fecha_inicio'], 
                        $r['fecha_fin'], 
                        $r['hora_inicio'], 
                        $r['hora_fin'], 
                        $r['observacion'], 
                        $r['estado'], 
                        $r['id_horario_asignado'],
                        $_SESSION['user_id'] ?? null
                    ]);
                }
                
                $pdo->commit();
                $log .= "✅ IMPORTACIÓN EXITOSA: " . count($backup_data) . " registros restaurados.\n";
            } catch (Exception $e) { 
                if ($pdo->inTransaction()) $pdo->rollBack();
                $log .= "❌ Error Crítico: " . $e->getMessage() . "\n";
            }
        }
    }
}

echo "<div class='log'>" . nl2br($log) . "</div>";

echo "<div style='text-align:center;'>";
echo "<h3>Acciones Disponibles</h3>";
echo "<a href='?action=export' class='btn'>1. Exportar Datos (Hazlo en Local)</a>";
echo "<a href='?action=import' class='btn btn-secondary'>2. Importar Datos (Hazlo en VM)</a>";
echo "<br><br><a href='novedades.php' style='color:#666;'>← Volver al Módulo de Novedades</a>";
echo "</div>";

echo "</div>"; // Cerrar Card
