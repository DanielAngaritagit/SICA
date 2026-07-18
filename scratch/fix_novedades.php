<?php
require 'C:\Apache24\htdocs\SICA\config\db.php';
try {
    $pdo->exec('ALTER TABLE novedades ADD COLUMN created_by INTEGER REFERENCES usuarios(id) ON DELETE SET NULL');
    echo "Columna created_by anadida.\n";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
