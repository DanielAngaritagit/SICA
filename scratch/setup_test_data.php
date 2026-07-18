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

try {
    echo "--- Setting up test data ---\n";
    
    // 1. Ensure Horario exists
    $stmt = $pdo->prepare("SELECT id FROM horarios WHERE nombre = ?");
    $stmt->execute(['Administrativo']);
    $horario_id = $stmt->fetchColumn();

    if (!$horario_id) {
        $stmt = $pdo->prepare("INSERT INTO horarios (nombre, entrada_am, salida_am, entrada_pm, salida_pm) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute(['Administrativo', '08:00:00', '12:00:00', '13:00:00', '18:00:00']);
        $horario_id = $pdo->lastInsertId();
        echo "✅ Horario 'Administrativo' created (ID: $horario_id).\n";
    }

    // 2. Create Employees
    $empleados = [
        ['10203040', 'Juan Pérez Test', 'Analista', $horario_id],
        ['11223344', 'Maria García Test', 'Coordinadora', $horario_id]
    ];

    foreach ($empleados as $e) {
        $stmt = $pdo->prepare("SELECT id FROM empleados WHERE documento = ?");
        $stmt->execute([$e[0]]);
        $emp_id = $stmt->fetchColumn();
        
        if (!$emp_id) {
            // Obtener o crear id_cargo
            $stmtC = $pdo->prepare("SELECT id FROM cargos WHERE nombre = ?");
            $stmtC->execute([$e[2]]);
            $id_cargo = $stmtC->fetchColumn();
            if (!$id_cargo) {
                $insC = $pdo->prepare("INSERT INTO cargos (nombre) VALUES (?) RETURNING id");
                $insC->execute([$e[2]]);
                $id_cargo = $insC->fetchColumn();
            }

            $stmt = $pdo->prepare("INSERT INTO empleados (documento, nombre_completo, id_cargo, id_horario, estado) VALUES (?, ?, ?, ?, 'activo')");
            $stmt->execute([$e[0], $e[1], $id_cargo, $e[3]]);
            $emp_id = $pdo->lastInsertId();
            echo "✅ Empleado " . $e[1] . " created.\n";
        }
        
        // Link to clock
        $stmt = $pdo->prepare("INSERT INTO empleado_relojes (id_empleado, id_reloj) VALUES (?, ?) ON CONFLICT (id_reloj) DO NOTHING");
        $stmt->execute([$emp_id, $e[0]]); // Using documento as clock ID for simplicity
    }

    // 3. Generate CSV for Today
    $fecha_hoy = date('Y-m-d');
    $csv_content = "";
    
    // Format: Documento, Nombre, Fecha, Entrada, Salida
    foreach ($empleados as $idx => $e) {
        if ($idx == 0) {
            // Normal (8:00 - 18:00)
            $csv_content .= "{$e[0]},{$e[1]},$fecha_hoy,08:00:00,18:00:00\n";
        } else {
            // Late (08:30 - 18:05)
            $csv_content .= "{$e[0]},{$e[1]},$fecha_hoy,08:30:00,18:05:00\n";
        }
    }

    $filename = 'asistencia_hoy_' . date('Ymd') . '.csv';
    file_put_contents($filename, $csv_content);

    echo "✅ Test file generated: $filename\n";
    echo "--- Done ---\n";

} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}
?>
