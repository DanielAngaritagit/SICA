<?php
require_once 'config/db.php';

$nombres = [
    'Carlos Sierra Mu',
    'Carmen Elisa Estevez Velandia',
    'Carmen Sofia Lancheros Duran',
    'Carolina Melendez Merchan',
    'Carolina Rodriguez Blanco',
    'Cesar Augusto Carrillo Millan'
];

try {
    echo "--- Revisión de IDs de empleados específicos ---\n";
    foreach ($nombres as $nombre) {
        $stmt = $pdo->prepare("SELECT e.id, e.nombre_completo, e.documento, e.id_reloj, 
                                      (SELECT STRING_AGG(id_reloj, ', ') FROM empleado_relojes WHERE id_empleado = e.id) as relojes_extra
                               FROM empleados e 
                               WHERE e.nombre_completo ILIKE ?");
        $stmt->execute(["%$nombre%"]);
        $emp = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($emp) {
            echo "Nombre: {$emp['nombre_completo']}\n";
            echo "  - Documento (ID): {$emp['documento']}\n";
            echo "  - ID Reloj (Principal): {$emp['id_reloj']}\n";
            echo "  - Otros IDs Reloj: " . ($emp['relojes_extra'] ?? 'Ninguno') . "\n";
        } else {
            echo "Nombre: $nombre (NO ENCONTRADO)\n";
        }
        echo "-------------------\n";
    }

} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}
