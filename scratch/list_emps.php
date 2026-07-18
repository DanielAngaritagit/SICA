<?php
/**
 * @project     SICA - Sistema Integrado de Control de Asistencia
 * @author      Keiner Daniel Bautista Angarita
 * @version     1.0.0
 * @description Módulo del sistema SICA
 * @license     UCC - Universidad Cooperativa de Colombia sede Bucaramanga
 * @year        2026
 */

require_once 'c:/Apache24/htdocs/SICA/config/db.php';
$stmt = $pdo->query("SELECT e.id, e.nombre_completo, e.documento, er.id_reloj, e.id_horario, h.nombre as horario_nombre 
                    FROM empleados e 
                    LEFT JOIN empleado_relojes er ON e.id = er.id_empleado 
                    LEFT JOIN horarios h ON e.id_horario = h.id
                    WHERE e.estado = 'activo'");
$empleados = $stmt->fetchAll(PDO::FETCH_ASSOC);
print_r($empleados);
