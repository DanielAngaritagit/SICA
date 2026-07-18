<?php
require 'config/db.php';
try {
    $pdo->exec('ALTER TABLE novedades ADD COLUMN id_horario_asignado INTEGER REFERENCES horarios(id) ON DELETE SET NULL;');
    echo "Column added\n";
} catch (Exception $e) {
    echo $e->getMessage() . "\n";
}
try {
    $pdo->exec("INSERT INTO tipos_novedad (codigo, nombre, afecta_tardanza) VALUES ('turno_asignado', 'Novedad de Turno (Override)', TRUE) ON CONFLICT (codigo) DO NOTHING;");
    echo "Type added\n";
} catch (Exception $e) {
    echo $e->getMessage() . "\n";
}
