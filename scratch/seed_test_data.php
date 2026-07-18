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
    // 1. Crear Horario Estándar si no existe
    $stmt = $pdo->prepare("SELECT id FROM horarios WHERE nombre = ?");
    $stmt->execute(['Administrativo']);
    $horario_id = $stmt->fetchColumn();

    if (!$horario_id) {
        $stmt = $pdo->prepare("INSERT INTO horarios (nombre, entrada_teorica, salida_teorica, margen_tolerancia) VALUES (?, ?, ?, ?) RETURNING id");
        $stmt->execute(['Administrativo', '08:00:00', '18:00:00', 15]);
        $horario_id = $stmt->fetchColumn();
        echo "Horario 'Administrativo' creado.\n";
    }

    // 2. Crear Empleados de Prueba
    $empleados = [
        ['10203040', 'Juan Pérez', 'Analista', $horario_id],
        ['11223344', 'Maria García', 'Coordinadora', $horario_id],
        ['22334455', 'Carlos López', 'Auxiliar', $horario_id],
        ['33445566', 'Ana Martínez', 'Gestión Humana', $horario_id]
    ];

    foreach ($empleados as $e) {
        $stmt = $pdo->prepare("SELECT id FROM empleados WHERE documento = ?");
        $stmt->execute([$e[0]]);
        if (!$stmt->fetch()) {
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
            echo "Empleado " . $e[1] . " creado.\n";
        }
    }

    echo "Datos de prueba listos.\n";

}
catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
