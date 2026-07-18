<?php
require_once 'config/db.php';
$stmt = $pdo->prepare("UPDATE novedades SET observacion = 'Le cambiaron la cita. (Antiguo: Ira a sacar VISA)' WHERE observacion LIKE '%Le cambiaron la cita%'");
$stmt->execute();
echo "Registro de Wendy actualizado con éxito.\n";
