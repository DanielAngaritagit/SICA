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

echo "Seeding demo data...\n";

// 1. Ensure "Administrativo" schedule exists (08:00 - 21:00)
$stmt = $pdo->prepare("SELECT id FROM horarios WHERE nombre = 'Administrativo'");
$stmt->execute();
$horario_id = $stmt->fetchColumn();

if (!$horario_id) {
    $stmt = $pdo->prepare("INSERT INTO horarios (nombre, entrada_am, salida_am, estado) VALUES ('Administrativo', '08:00:00', '21:00:00', 'activo') RETURNING id");
    $stmt->execute();
    $horario_id = $stmt->fetchColumn();
    echo "Created 'Administrativo' schedule (ID: $horario_id)\n";
} else {
    echo "Found 'Administrativo' schedule (ID: $horario_id)\n";
}

$demo_employees = [
    ['doc' => '10203040', 'name' => 'Juan Pérez Demo', 'cargo' => 'Analista A Tiempo'],
    ['doc' => '11223344', 'name' => 'Maria García Demo', 'cargo' => 'Analista Tarde'],
    ['doc' => '99990001', 'name' => 'Pedro Picapiedra Demo', 'cargo' => 'Analista Incompleto'],
    ['doc' => '99990002', 'name' => 'Ana López Demo', 'cargo' => 'Analista Ausente']
];

foreach ($demo_employees as $emp) {
    // Check if employee exists
    $stmt = $pdo->prepare("SELECT id FROM empleados WHERE documento = ?");
    $stmt->execute([$emp['doc']]);
    $emp_id = $stmt->fetchColumn();

    // Obtener o crear id_cargo
    $stmtC = $pdo->prepare("SELECT id FROM cargos WHERE nombre = ?");
    $stmtC->execute([$emp['cargo']]);
    $id_cargo = $stmtC->fetchColumn();
    if (!$id_cargo) {
        $insC = $pdo->prepare("INSERT INTO cargos (nombre) VALUES (?) RETURNING id");
        $insC->execute([$emp['cargo']]);
        $id_cargo = $insC->fetchColumn();
    }

    if (!$emp_id) {
        $stmt = $pdo->prepare("INSERT INTO empleados (documento, nombre_completo, id_cargo, id_horario, estado) VALUES (?, ?, ?, ?, 'activo') RETURNING id");
        $stmt->execute([$emp['doc'], $emp['name'], $id_cargo, $horario_id]);
        $emp_id = $stmt->fetchColumn();
        echo "Created employee: {$emp['name']} (ID: $emp_id)\n";
    } else {
        $stmt = $pdo->prepare("UPDATE empleados SET nombre_completo = ?, id_cargo = ?, id_horario = ?, estado = 'activo' WHERE id = ?");
        $stmt->execute([$emp['name'], $id_cargo, $horario_id, $emp_id]);
        echo "Updated employee: {$emp['name']} (ID: $emp_id)\n";
    }

    // Ensure clock ID is linked
    $stmt = $pdo->prepare("INSERT INTO empleado_relojes (id_empleado, id_reloj) 
                           SELECT ?, ? WHERE NOT EXISTS (SELECT 1 FROM empleado_relojes WHERE id_reloj = ?)");
    $stmt->execute([$emp_id, $emp['doc'], $emp['doc']]);
}

echo "Demo data seeded successfully.\n";
