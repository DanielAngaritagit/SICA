<?php
/**
 * @project     SICA - Sistema Integrado de Control de Asistencia
 * @author      Keiner Daniel Bautista Angarita
 * @version     1.0.0
 * @description Módulo del sistema SICA
 * @license     UCC - Universidad Cooperativa de Colombia sede Bucaramanga
 * @year        2026
 */

require_once 'config/db.php';

try {
    $sql = file_get_contents('database/schema.sql');
    $pdo->exec($sql);

    // Crear usuario admin inicial si la tabla está vacía
    $stmt = $pdo->query("SELECT COUNT(*) FROM usuarios");
    if ($stmt->fetchColumn() == 0) {
        $pass = password_hash('admin123', PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO usuarios (usuario, password, nombre, rol) VALUES (?, ?, ?, ?)");
        $stmt->execute(['admin', $pass, 'Administrador Sistema', 'super_admin']);
        echo "Base de datos inicializada. Usuario por defecto: admin / admin123\n";
    }

    echo "Base de datos y tablas de PostgreSQL creadas exitosamente.\n";
}
catch (PDOException $e) {
    echo "Error al crear tablas en PostgreSQL: " . $e->getMessage() . "\n";
}
?>
