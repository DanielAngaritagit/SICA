<?php
/**
 *  ____              _      _ 
 * |  _ \  __ _ _ __ (_) ___| |
 * | | | |/ _` | '_ \| |/ _ \ |
 * | |_| | (_| | | | | |  __/ |
 * |____/ \__,_|_| |_|_|\___|_|
 * 
 * @project     SICA - Sistema Integrado de Control de Asistencia
 * @author      Keiner Daniel Bautista Angarita
 * @version     1.1.0
 * @description Script de sincronización automática de esquema para Máquinas Virtuales.
 * @license     UCC - Universidad Cooperativa de Colombia sede Bucaramanga
 * @year        2026
 */

require_once 'includes/auth.php';
restrictTo('super_admin');

require_once 'config/db.php';

header('Content-Type: text/html; charset=utf-8');

$pasos = [];
$error_critico = false;

try {
    $pdo->beginTransaction();

    // 1. Tabla de Vínculos de Relojes
    $pdo->exec("CREATE TABLE IF NOT EXISTS empleado_relojes (
        id SERIAL PRIMARY KEY,
        id_empleado INTEGER NOT NULL REFERENCES empleados(id) ON DELETE CASCADE,
        id_reloj VARCHAR(50) UNIQUE NOT NULL,
        created_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP
    )");
    $pasos[] = "Tabla 'empleado_relojes' verificada/creada ✅";

    $checkIdReloj = $pdo->query("SELECT 1 FROM information_schema.columns WHERE table_name='empleados' AND column_name='id_reloj'")->fetch();
    if (!$checkIdReloj) {
        $pdo->exec("ALTER TABLE empleados ADD COLUMN id_reloj VARCHAR(50)");
        $pdo->exec("CREATE UNIQUE INDEX IF NOT EXISTS idx_empleados_id_reloj ON empleados (id_reloj)");
        $pasos[] = "Columna 'id_reloj' añadida a 'empleados' ✅";
    }

    // 2. Tabla de Horarios Semanales (Detalle diario)
    $pdo->exec("CREATE TABLE IF NOT EXISTS horarios_semanales (
        id SERIAL PRIMARY KEY,
        id_empleado INTEGER NOT NULL REFERENCES empleados(id) ON DELETE CASCADE,
        dia_semana INTEGER NOT NULL CHECK (dia_semana BETWEEN 1 AND 6),
        entrada_am TIME,
        salida_am TIME,
        entrada_pm TIME,
        salida_pm TIME,
        created_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP,
        CONSTRAINT unique_horario_dia UNIQUE (id_empleado, dia_semana)
    )");
    $pasos[] = "Tabla 'horarios_semanales' verificada/creada ✅";

    // 3. Tabla de Restricciones/Excepciones de Fecha
    $pdo->exec("CREATE TABLE IF NOT EXISTS empleado_horarios (
        id SERIAL PRIMARY KEY,
        id_empleado INTEGER NOT NULL REFERENCES empleados(id) ON DELETE CASCADE,
        id_horario INTEGER REFERENCES horarios(id) ON DELETE SET NULL,
        fecha_inicio DATE NOT NULL,
        fecha_fin DATE NOT NULL,
        created_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP
    )");
    $pasos[] = "Tabla 'empleado_horarios' verificada/creada ✅";

    // 4. Actualización de columnas en Asistencia
    $columnas_asistencia = [
        'dispositivo_entrada' => "ALTER TABLE asistencia ADD COLUMN dispositivo_entrada VARCHAR(100)",
        'dispositivo_salida' => "ALTER TABLE asistencia ADD COLUMN dispositivo_salida VARCHAR(100)",
        'origen_entrada' => "ALTER TABLE asistencia ADD COLUMN origen_entrada VARCHAR(50) DEFAULT 'IMPORT_FILE'",
        't_hora_e1' => "ALTER TABLE asistencia ADD COLUMN t_hora_e1 TIME",
        't_hora_s1' => "ALTER TABLE asistencia ADD COLUMN t_hora_s1 TIME",
        't_hora_e2' => "ALTER TABLE asistencia ADD COLUMN t_hora_e2 TIME",
        't_hora_s2' => "ALTER TABLE asistencia ADD COLUMN t_hora_s2 TIME"
    ];

    foreach ($columnas_asistencia as $col => $sql) {
        $check = $pdo->query("SELECT 1 FROM information_schema.columns WHERE table_name='asistencia' AND column_name='$col'")->fetch();
        if (!$check) {
            $pdo->exec($sql);
            $pasos[] = "Columna '$col' añadida a 'asistencia' ➕";
        }
    }

    $pdo->commit();
} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    $error_critico = $e->getMessage();
}

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>SICA - Sincronizador de DB</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #0f172a; color: #f8fafc; display: flex; align-items: center; justify-content: center; min-height: 100vh; margin: 0; }
        .container { background: #1e293b; padding: 40px; border-radius: 20px; box-shadow: 0 25px 50px -12px rgba(0,0,0,0.5); max-width: 600px; width: 90%; border: 1px solid #334155; }
        h1 { color: #38bdf8; font-size: 1.5rem; margin-bottom: 25px; text-align: center; border-bottom: 1px solid #334155; padding-bottom: 15px; }
        .step { padding: 12px; margin: 8px 0; background: #0f172a; border-radius: 8px; font-family: monospace; font-size: 0.9rem; display: flex; align-items: center; gap: 10px; }
        .error { background: #450a0a; color: #fecaca; padding: 20px; border-radius: 10px; margin-top: 20px; border: 1px solid #991b1b; }
        .success-final { text-align: center; margin-top: 30px; color: #4ade80; font-weight: bold; font-size: 1.2rem; }
        .btn { display: inline-block; background: #38bdf8; color: #0f172a; padding: 12px 25px; border-radius: 8px; text-decoration: none; font-weight: bold; margin-top: 20px; transition: transform 0.2s; }
        .btn:hover { transform: scale(1.05); }
    </style>
</head>
<body>
    <div class="container">
        <h1>🚀 Sincronizador de Base de Datos SICA</h1>
        
        <?php if ($error_critico): ?>
            <div class="error">
                <strong>❌ ERROR CRÍTICO:</strong><br>
                <?php echo htmlspecialchars($error_critico); ?>
                <p><small>Verifique que la base de datos PostgreSQL esté activa y las credenciales en config/db.php sean correctas.</small></p>
            </div>
        <?php else: ?>
            <?php foreach ($pasos as $paso): ?>
                <div class="step"><?php echo $paso; ?></div>
            <?php endforeach; ?>
            
            <div class="success-final">
                ¡Sistema Sincronizado con Éxito! 🎉
            </div>
            <p style="text-align: center; color: #94a3b8;">
                La máquina virtual ahora tiene la estructura necesaria para procesar archivos de Excel y CSV sin errores.
            </p>
            <div style="text-align: center;">
                <a href="index.php" class="btn">Ir al Tablero Principal</a>
            </div>
        <?php endif; ?>

        <div style="margin-top: 30px; border-top: 1px solid #334155; padding-top: 15px; text-align: center; font-size: 0.8rem; color: #64748b;">
            Desarrollado por Keiner Daniel Bautista Angarita para la UCC Bucaramanga 2026
        </div>
    </div>

    <script>
    console.log(
      "%c Desarrollado por Keiner Daniel Bautista Angarita para la Universidad Cooperativa de Colombia sede Bucaramanga 2026", 
      "background: #222; color: #7e01bcff; font-size: 20px; font-weight: bold;"
    );
    </script>
</body>
</html>
