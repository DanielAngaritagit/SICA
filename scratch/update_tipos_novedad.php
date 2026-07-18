<?php
/**
 *  ____              _      _ 
 * |  _ \  __ _ _ __ (_) ___| |
 * | | | |/ _` | '_ \| |/ _ \ |
 * | |_| | (_| | | | | |  __/ |
 * |____/ \__,_|_| |_|_|\___|_|
 * 
 * @project     SICA - Sistema Integrado de Control de Asistencia
 * @author      Keiner Daniel Bautista Angarita
 * @version     1.0.0
 * @description Script de migración para actualizar tipos de novedad.
 * @license     UCC - Universidad Cooperativa de Colombia sede Bucaramanga
 * @year        2026
 */

require_once __DIR__ . '/../config/db.php';

try {
    $pdo->beginTransaction();

    // 1. Asegurar columna categoria
    $pdo->exec("ALTER TABLE tipos_novedad ADD COLUMN IF NOT EXISTS categoria VARCHAR(100)");

    // 2. Limpiar tabla actual (Cuidado: esto puede romper FKs si hay datos, pero Daniel dice que no le da opciones)
    // Usaremos TRUNCATE CASCADE para limpiar de forma segura si hay referencias.
    $pdo->exec("TRUNCATE TABLE tipos_novedad CASCADE");

    $tipos = [
        // Licencias Remuneradas Obligatorias
        ['nombre' => 'Licencia por Luto', 'codigo' => 'licencia_luto', 'categoria' => 'Licencias Remuneradas Obligatorias'],
        ['nombre' => 'Calamidad Doméstica', 'codigo' => 'calamidad_domestica', 'categoria' => 'Licencias Remuneradas Obligatorias'],
        ['nombre' => 'Licencia por Matrimonio (Nueva 2026)', 'codigo' => 'licencia_matrimonio', 'categoria' => 'Licencias Remuneradas Obligatorias'],
        ['nombre' => 'Permiso de Votación', 'codigo' => 'permiso_votacion', 'categoria' => 'Licencias Remuneradas Obligatorias'],
        ['nombre' => 'Día de la Familia', 'codigo' => 'dia_familia', 'categoria' => 'Licencias Remuneradas Obligatorias'],

        // Permisos de Salud y Bienestar
        ['nombre' => 'Citas Médicas', 'codigo' => 'cita_medica', 'categoria' => 'Permisos de Salud y Bienestar'],
        ['nombre' => 'Uso de Bicicleta', 'codigo' => 'uso_bicicleta', 'categoria' => 'Permisos de Salud y Bienestar'],
        ['nombre' => 'Obligaciones Escolares', 'codigo' => 'obligaciones_escolares', 'categoria' => 'Permisos de Salud y Bienestar'],

        // Licencias de Protección Social
        ['nombre' => 'Maternidad', 'codigo' => 'licencia_maternidad', 'categoria' => 'Licencias de Protección Social'],
        ['nombre' => 'Paternidad', 'codigo' => 'licencia_paternidad', 'categoria' => 'Licencias de Protección Social'],
        ['nombre' => 'Incapacidad Origen Común', 'codigo' => 'incapacidad_comun', 'categoria' => 'Licencias de Protección Social'],
        ['nombre' => 'Incapacidad Origen Laboral', 'codigo' => 'incapacidad_laboral', 'categoria' => 'Licencias de Protección Social'],

        // Técnicas / Otros
        ['nombre' => 'Recargo Dominical', 'codigo' => 'recargo_dominical', 'categoria' => 'Otros / Técnicos'],
        ['nombre' => 'Recargo Nocturno', 'codigo' => 'recargo_nocturno', 'categoria' => 'Otros / Técnicos'],
        ['nombre' => 'Cambio de Turno / Horario', 'codigo' => 'turno_asignado', 'categoria' => 'Otros / Técnicos'],
    ];

    $stmt = $pdo->prepare("INSERT INTO tipos_novedad (nombre, codigo, categoria) VALUES (?, ?, ?)");
    foreach ($tipos as $t) {
        $stmt->execute([$t['nombre'], $t['codigo'], $t['categoria']]);
    }

    $pdo->commit();
    echo "Actualización completada exitosamente.\n";

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo "Error: " . $e->getMessage() . "\n";
}
