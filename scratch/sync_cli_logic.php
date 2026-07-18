<?php
$file = 'c:/Apache24/htdocs/SICA/process_cli.php';
$content = file_get_contents($file);

// 1. Agregar include
$content = str_replace("require_once 'lib/SimpleXLSX.php';", "require_once 'lib/SimpleXLSX.php';\nrequire_once 'includes/attendance_rules.php';", $content);

// 2. Reemplazar lógica de asistencia
$old_logic = '        $es_tarde_am = 0; $es_tarde_pm = 0;
        $t_hora_e1 = $t_hora_s1 = $t_hora_e2 = $t_hora_s2 = null;
        if ($horario) {
            $t_hora_e1 = $horario[\'entrada_am\']; $t_hora_s1 = $horario[\'salida_am\'];
            $t_hora_e2 = $horario[\'entrada_pm\']; $t_hora_s2 = $horario[\'salida_pm\'];
            if ($e1 && $t_hora_e1 && $e1 > $t_hora_e1) $es_tarde_am = 1;
            if ($e2 && $t_hora_e2 && $e2 > $t_hora_e2) $es_tarde_pm = 1;
        }

        $sql = "INSERT INTO asistencia (id_empleado, fecha, hora_e1, hora_s1, hora_e2, hora_s2, es_tarde, es_tarde_pm, origen_entrada, t_hora_e1, t_hora_s1, t_hora_e2, t_hora_s2) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, \'CLI\', ?, ?, ?, ?)
                ON CONFLICT (id_empleado, fecha) DO UPDATE SET 
                hora_e1 = COALESCE(EXCLUDED.hora_e1, asistencia.hora_e1), hora_s1 = COALESCE(EXCLUDED.hora_s1, asistencia.hora_s1), 
                hora_e2 = COALESCE(EXCLUDED.hora_e2, asistencia.hora_e2), hora_s2 = COALESCE(EXCLUDED.hora_s2, asistencia.hora_s2),
                es_tarde = EXCLUDED.es_tarde, es_tarde_pm = EXCLUDED.es_tarde_pm";';

$new_logic = '        $es_tarde_am = 0; $es_tarde_pm = 0;
        $min_tarde_am = 0; $min_tarde_pm = 0;
        $t_hora_e1 = $t_hora_s1 = $t_hora_e2 = $t_hora_s2 = null;

        if ($horario) {
            $t_hora_e1 = $horario[\'entrada_am\']; $t_hora_s1 = $horario[\'salida_am\'];
            $t_hora_e2 = $horario[\'entrada_pm\']; $t_hora_s2 = $horario[\'salida_pm\'];
            
            $lateResult = attendance_late_result($pdo, (int)$id_empleado, $fecha, $e1, $e2, $t_hora_e1, $t_hora_e2);
            $es_tarde_am = $lateResult[\'es_tarde\'];
            $es_tarde_pm = $lateResult[\'es_tarde_pm\'];
            $min_tarde_am = $lateResult[\'minutos_tarde_am\'];
            $min_tarde_pm = $lateResult[\'minutos_tarde_pm\'];
        }

        $sql = "INSERT INTO asistencia (id_empleado, fecha, hora_e1, hora_s1, hora_e2, hora_s2, es_tarde, es_tarde_pm, origen_entrada, t_hora_e1, t_hora_s1, t_hora_e2, t_hora_s2, minutos_tarde_am, minutos_tarde_pm) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, \'CLI\', ?, ?, ?, ?, ?, ?)
                ON CONFLICT (id_empleado, fecha) DO UPDATE SET 
                hora_e1 = COALESCE(EXCLUDED.hora_e1, asistencia.hora_e1), hora_s1 = COALESCE(EXCLUDED.hora_s1, asistencia.hora_s1), 
                hora_e2 = COALESCE(EXCLUDED.hora_e2, asistencia.hora_e2), hora_s2 = COALESCE(EXCLUDED.hora_s2, asistencia.hora_s2),
                es_tarde = EXCLUDED.es_tarde, es_tarde_pm = EXCLUDED.es_tarde_pm,
                minutos_tarde_am = EXCLUDED.minutos_tarde_am, minutos_tarde_pm = EXCLUDED.minutos_tarde_pm,
                t_hora_e1 = EXCLUDED.t_hora_e1, t_hora_s1 = EXCLUDED.t_hora_s1, t_hora_e2 = EXCLUDED.t_hora_e2, t_hora_s2 = EXCLUDED.t_hora_s2";';

// Como el match exacto con espacios es difícil, usaremos regex flexible
$pattern = '/\$es_tarde_am = 0; \$es_tarde_pm = 0;\s+\$t_hora_e1 = \$t_hora_s1 = \$t_hora_e2 = \$t_hora_s2 = null;\s+if \(\$horario\) \{.*?\}\s+\$sql = "INSERT INTO asistencia \(id_empleado, fecha, hora_e1, hora_s1, hora_e2, hora_s2, es_tarde, es_tarde_pm, origen_entrada, t_hora_e1, t_hora_s1, t_hora_e2, t_hora_s2\) \s+VALUES \(\?, \?, \?, \?, \?, \?, \?, \?, \'CLI\', \?, \?, \?, \?\)\s+ON CONFLICT \(id_empleado, fecha\) DO UPDATE SET \s+hora_e1 = COALESCE\(EXCLUDED\.hora_e1, asistencia\.hora_e1\), hora_s1 = COALESCE\(EXCLUDED\.hora_s1, asistencia\.hora_s1\), \s+hora_e2 = COALESCE\(EXCLUDED\.hora_e2, asistencia\.hora_e2\), hora_s2 = COALESCE\(EXCLUDED\.hora_s2, asistencia\.hora_s2\),\s+es_tarde = EXCLUDED\.es_tarde, es_tarde_pm = EXCLUDED\.es_tarde_pm";/s';

$content = preg_replace($pattern, $new_logic, $content);

// 3. Ajustar los parámetros del execute
$content = str_replace('return $stmtIns->execute([$id_empleado, $fecha, $e1, $s1, $e2, $s2, $es_tarde_am, $es_tarde_pm, $t_hora_e1, $t_hora_s1, $t_hora_e2, $t_hora_s2]);', 'return $stmtIns->execute([$id_empleado, $fecha, $e1, $s1, $e2, $s2, $es_tarde_am, $es_tarde_pm, $t_hora_e1, $t_hora_s1, $t_hora_e2, $t_hora_s2, $min_tarde_am, $min_tarde_pm]);', $content);

file_put_contents($file, $content);
echo "Sincronización CLI completada\n";
