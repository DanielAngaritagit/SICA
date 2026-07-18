<?php
/**
 * @project     SICA - Sistema Integrado de Control de Asistencia
 * @author      Keiner Daniel Bautista Angarita
 * @version     1.0.0
 * @description Script para limpiar todos los registros de la BD excepto usuarios
 * @license     UCC - Universidad Cooperativa de Colombia sede Bucaramanga
 * @year        2026
 */

require_once __DIR__ . '/../config/db.php';

// Lista de tablas a vaciar obtenida del diagnóstico
$tablas_a_vaciar = [
    'asistencia',
    'asistencias',
    'novedades',
    'tipos_novedad',
    'empleado_horarios',
    'empleado_relojes',
    'empleados',
    'horarios_semanales',
    'horarios',
    'inscripciones',
    'lista_espera',
    'evento_auxiliares',
    'eventos',
    'cargos',
    'facultades',
    'dependencias',
    'personas'
];

try {
    echo "Iniciando limpieza de base de datos...\n";
    
    // Desactivar restricciones temporalmente no es necesario con TRUNCATE CASCADE en Postgres,
    // pero lo haremos de forma explícita para asegurar un borrado limpio.
    
    foreach ($tablas_a_vaciar as $tabla) {
        echo "Vaciando tabla: $tabla... ";
        
        // TRUNCATE es más rápido y RESTART IDENTITY reinicia los contadores de ID.
        // CASCADE se encarga de las dependencias de claves foráneas.
        $sql = "TRUNCATE TABLE \"$tabla\" RESTART IDENTITY CASCADE";
        $pdo->exec($sql);
        
        echo "OK\n";
    }
    
    echo "\nLimpieza completada exitosamente. Se mantuvieron los registros de la tabla 'usuarios'.\n";

} catch (PDOException $e) {
    echo "\nERROR CRÍTICO: " . $e->getMessage() . "\n";
    echo "La operación ha sido abortada.\n";
}
