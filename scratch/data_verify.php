<?php
require_once __DIR__ . '/../config/db.php';

echo "--- Diagnóstico de Datos de Reportes ---\n";

// 1. Verificar Convención de Días de Semana
$stmt = $pdo->query("SELECT DISTINCT dia_semana FROM horarios_semanales ORDER BY dia_semana");
$dias = $stmt->fetchAll(PDO::FETCH_COLUMN);
echo "Días en horarios_semanales: " . implode(', ', $dias) . "\n";
echo "Nota: ISODOW usa 1=Lunes, 7=Domingo. Verifique si coincide.\n\n";

// 2. Verificar registros de asistencia sin empleado (Huérfanos)
$stmt = $pdo->query("SELECT COUNT(*) FROM asistencia a LEFT JOIN empleados e ON a.id_empleado = e.id WHERE e.id IS NULL");
$huerfanos = $stmt->fetchColumn();
echo "Asistencias huérfanas (sin empleado): $huerfanos\n";

// 3. Verificar empleados sin horario asignado
$stmt = $pdo->query("SELECT COUNT(*) FROM empleados WHERE id_horario IS NULL AND id NOT IN (SELECT id_empleado FROM horarios_semanales)");
$sin_horario = $stmt->fetchColumn();
echo "Empleados sin horario base ni semanal: $sin_horario\n";

// 4. Verificar consistencia de cargos/facultades en empleados
$stmt = $pdo->query("SELECT COUNT(*) FROM empleados WHERE id_cargo IS NULL OR id_facultad IS NULL OR id_dependencia IS NULL");
$datos_faltantes = $stmt->fetchColumn();
echo "Empleados con datos organizacionales faltantes: $datos_faltantes\n";

echo "\n--- Fin del Diagnóstico ---\n";
