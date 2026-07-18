<?php
require_once 'config/db.php';

try {
    $pdo->beginTransaction();

    // 1. Migrar de ID 8 (Incapacidad/Permiso Externo) a ID 2 (Incapacidad)
    $stmtMigrate = $pdo->prepare("UPDATE novedades SET id_tipo_novedad = 2 WHERE id_tipo_novedad = 8");
    $stmtMigrate->execute();
    $migrated = $stmtMigrate->rowCount();

    // 2. Eliminar ID 8
    $stmtDelete = $pdo->prepare("DELETE FROM tipos_novedad WHERE id = 8");
    $stmtDelete->execute();

    $pdo->commit();
    echo "✅ UNIFICACIÓN EXITOSA:\n";
    echo "- Se migraron $migrated novedades a 'Incapacidad'.\n";
    echo "- Se eliminó el tipo 'Incapacidad/Permiso Externo'.\n";

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo "❌ ERROR: " . $e->getMessage() . "\n";
}
