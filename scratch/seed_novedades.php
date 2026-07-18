<?php
require 'C:\Apache24\htdocs\SICA\config\db.php';

$novedades = [
    // Incapacidades y Licencias Médicas
    ['INC-GEN', 'Incapacidad General', 'Incapacidades y Salud', 0],
    ['INC-PRO', 'Incapacidad Profesional / ARL', 'Incapacidades y Salud', 0],
    ['LIC-MAT', 'Licencia de Maternidad', 'Incapacidades y Salud', 0],
    ['LIC-PAT', 'Licencia de Paternidad', 'Incapacidades y Salud', 0],
    
    // Licencias Legales Remuneradas
    ['LIC-LUT', 'Licencia por Luto', 'Licencias Legales', 0],
    ['CAL-DOM', 'Calamidad Doméstica Comprobada', 'Licencias Legales', 0],
    ['PER-VOT', 'Permiso para Sufragar (Votación)', 'Licencias Legales', 0],
    ['PER-JUR', 'Permiso Jurado de Votación', 'Licencias Legales', 0],
    
    // Vacaciones y Permisos
    ['VAC', 'Vacaciones', 'Vacaciones y Permisos', 0],
    ['PER-REM', 'Permiso Remunerado Institucional', 'Vacaciones y Permisos', 0],
    ['PER-NRE', 'Permiso No Remunerado', 'Vacaciones y Permisos', 0],
    ['PER-SIN', 'Permiso Sindical', 'Vacaciones y Permisos', 0],
    
    // Retardos y Faltas (afectan tardanza o métricas)
    ['FAL-INJ', 'Falta Injustificada', 'Faltas y Retardos', 1],
    ['RET-JUS', 'Retardo Justificado', 'Faltas y Retardos', 0]
];

try {
    $stmt = $pdo->prepare("INSERT INTO tipos_novedad (codigo, nombre, categoria, afecta_tardanza) VALUES (?, ?, ?, ?) ON CONFLICT (codigo) DO NOTHING");
    
    foreach ($novedades as $nov) {
        $stmt->execute($nov);
    }
    
    echo "Tipos de novedad actualizados según ley colombiana.";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
