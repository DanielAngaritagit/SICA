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

$doc = '37945333';
$name = 'NANCY STELLA VESGA HERNANDEZ';

// Asegurar que exista el cargo en catálogo
$stmtC = $pdo->prepare("SELECT id FROM cargos WHERE nombre = ?");
$stmtC->execute(['COORDINADOR COMMUNICATIONS']);
$id_cargo = $stmtC->fetchColumn();
if (!$id_cargo) {
	$insC = $pdo->prepare("INSERT INTO cargos (nombre) VALUES (?) RETURNING id");
	$insC->execute(['COORDINADOR COMMUNICATIONS']);
	$id_cargo = $insC->fetchColumn();
}

$stmt = $pdo->prepare("INSERT INTO empleados (documento, nombre_completo, id_cargo, estado) VALUES (?, ?, ?, 'activo') ON CONFLICT (documento) DO NOTHING");
$stmt->execute([$doc, $name, $id_cargo]);

echo "Empleado de prueba '$name' ($doc) creado o ya existente.\n";
