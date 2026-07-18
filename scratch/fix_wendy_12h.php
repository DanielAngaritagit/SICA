<?php
require_once '../config/db.php';
$stmt = $pdo->prepare("UPDATE novedades SET observacion = 'ANULADO (2026-04-28 04:47 PM): Le cambiaron la cita.' WHERE observacion LIKE '%Le cambiaron la cita%'");
$stmt->execute();
echo "Registro de Wendy actualizado con formato 12h.\n";
