<?php
require_once __DIR__ . '/../config/db.php';

$nuevosCodigos = [
    '025674' => 'Incapacidad/Permiso Externo (025674)',
    '025656' => 'Incapacidad/Permiso Externo (025656)',
    '03ENC'  => 'Encargo Administrativo (03ENC)'
];

echo "--- Registrando Nuevos Tipos de Novedad ---\n";

foreach ($nuevosCodigos as $codigo => $nombre) {
    $stmt = $pdo->prepare("INSERT INTO tipos_novedad (codigo, nombre, afecta_tardanza) VALUES (?, ?, TRUE) ON CONFLICT (codigo) DO NOTHING");
    $stmt->execute([$codigo, $nombre]);
    if ($stmt->rowCount() > 0) {
        echo "✔ Código '$codigo' registrado como '$nombre'.\n";
    } else {
        echo "ℹ Código '$codigo' ya existía.\n";
    }
}

echo "--- Proceso Finalizado ---\n";
