<?php
/**
 * @project     SICA - Sistema Integrado de Control de Asistencia
 * @author      Keiner Daniel Bautista Angarita
 * @version     1.0.0
 * @description Normalizar nombres de facultades en la BD
 * @license     UCC - Universidad Cooperativa de Colombia sede Bucaramanga
 * @year        2026
 */
require_once __DIR__ . '/../config/db.php';

const FACULTAD_MAPPING = [
    '03ADC' => 'Facultad Administracion de empresas',
    '03ISC' => 'Facultad Ing. Sistemas',
    '03PSC' => 'Facultad de Psicologia',
    '03LEI' => 'Facultad de educacion Lengua castellana ingles',
    '03MVC' => 'Facultad de Medicina Veterinaria',
    '03DER' => 'Facultad de Derecho',
    '03LFR' => 'Facultad de Educacion Física y recreacion',
    '03ENC' => 'Facultad de Enfermeria'
];

try {
    $pdo->beginTransaction();

    foreach (FACULTAD_MAPPING as $code => $fullName) {
        echo "Procesando $code -> $fullName...\n";

        // 1. Actualizar tabla facultades
        $stmt = $pdo->prepare("UPDATE facultades SET nombre = ? WHERE nombre = ? OR nombre = ?");
        // Intentar con código exacto y código en minúsculas (mb_convert_case suele usarse en los scripts)
        $codeLower = mb_convert_case($code, MB_CASE_TITLE, "UTF-8"); // Ej: 03adc -> 03Adc
        $stmt->execute([$fullName, $code, $codeLower]);
        
        // 2. Actualizar tabla empleados (columna redundante facultad)
        $stmtEmp = $pdo->prepare("UPDATE empleados SET facultad = ? WHERE facultad = ? OR facultad = ?");
        $stmtEmp->execute([$fullName, $code, $codeLower]);
    }

    // 3. Eliminar duplicados si los hay (por si se crearon con el nombre completo y con el código)
    // Esto es más complejo, pero por ahora los nombres ya estarán normalizados.
    // Si hay dos IDs con el mismo nombre, los empleados quedarán apuntando a uno u otro.
    
    $pdo->commit();
    echo "Normalización completada.\n";
} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo "ERROR: " . $e->getMessage() . "\n";
}
