<?php
// Script de prueba para verificar la conexión a la base de datos usando config/db.php
// Ejecutar: php scripts/test_db.php

require_once __DIR__ . '/../config/db.php';

if (isset($pdo) && $pdo instanceof PDO) {
    echo "Conexión a la base de datos: OK\n";
} else {
    echo "No se pudo establecer la conexión a la base de datos. Revisa el archivo .env o las variables de entorno.\n";
}
