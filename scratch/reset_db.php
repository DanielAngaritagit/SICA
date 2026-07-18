<?php
/**
 * ██████╗  █████╗ ███╗   ██╗██╗███████╗██╗     
 * ██╔══██╗██╔══██╗████╗  ██║██║██╔════╝██║     
 * ██║  ██║███████║██╔██╗ ██║██║█████╗  ██║     
 * ██║  ██║██╔══██║██║╚██╗██║██║██╔══╝  ██║     
 * ██████╔╝██║  ██║██║ ╚████║██║███████╗███████╗
 * ╚═════╝ ╚═╝  ╚═╝╚═╝  ╚═══╝╚═╝╚══════╝╚══════╝
 * 
 * @project     SICA - Sistema Integrado de Control de Asistencia
 * @author      Keiner Daniel Bautista Angarita
 * @version     1.1.0
 * @description Script de limpieza total de base de datos (Reset del sistema)
 * @license     UCC - Universidad Cooperativa de Colombia sede Bucaramanga
 * @year        2026
 */

require_once 'config/db.php';

echo "⚠️ INICIANDO LIMPIEZA TOTAL DEL SISTEMA SICA ⚠️\n";
echo "Este proceso eliminará todos los registros y reiniciará los contadores de ID.\n\n";

try {
    // Lista de tablas a vaciar
    $tables = [
        'asistencia',
        'asistencias',
        'empleados',
        'empleado_horarios',
        'empleado_relojes',
        'horarios',
        'horarios_semanales',
        'eventos',
        'inscripciones',
        'personas',
        'evento_auxiliares',
        'lista_espera',
        'usuarios'
    ];

    // Desactivar temporalmente los triggers si fuera necesario, 
    // pero TRUNCATE ... CASCADE en Postgres suele ser suficiente y más seguro.
    
    foreach ($tables as $table) {
        try {
            // Verificamos si la tabla existe antes de intentar truncarla (doble seguridad)
            $checkTable = $pdo->prepare("SELECT EXISTS (
                SELECT FROM information_schema.tables 
                WHERE table_schema = 'public' 
                AND table_name = ?
            )");
            $checkTable->execute([$table]);
            
            if ($checkTable->fetchColumn()) {
                $pdo->exec("TRUNCATE TABLE $table RESTART IDENTITY CASCADE");
                echo "✅ Tabla '$table' vaciada y contadores reiniciados.\n";
            }
        } catch (PDOException $e) {
            echo "ℹ️ Nota: No se pudo limpiar la tabla '$table' (podría no existir): " . $e->getMessage() . "\n";
        }
    }

    echo "\n🛡️ Restaurando usuario administrador maestro...\n";
    
    // Re-crear usuario admin por defecto
    $pass = password_hash('admin123', PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("INSERT INTO usuarios (usuario, password, nombre, rol) VALUES (?, ?, ?, ?)");
    $stmt->execute(['admin', $pass, 'Administrador Sistema', 'super_admin']);
    
    echo "✅ Usuario 'admin' reestablecido con contraseña 'admin123'.\n";
    echo "\n🚀 LIMPIEZA COMPLETADA CON ÉXITO.\n";

} catch (PDOException $e) {
    echo "\n❌ ERROR CRÍTICO durante la limpieza: " . $e->getMessage() . "\n";
}
?>
<script>
console.log(
  "%c Desarrollado por Keiner Daniel Bautista Angarita para la Universidad Cooperativa de Colombia sede Bucaramanga 2026", 
  "background: #222; color: #7e01bcff; font-size: 20px; font-weight: bold;"
);
</script>
