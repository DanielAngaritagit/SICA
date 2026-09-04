<?php
/**
 * @project     SICA - Sistema Integrado de Control de Asistencia
 * @author      Keiner Daniel Bautista Angarita
 * @version     1.0.0
 * @description Importador masivo de novedades en formato Excel
 * @license     UCC - Universidad Cooperativa de Colombia sede Bucaramanga
 * @year        2026
 */

require_once 'config/db.php';
require_once 'includes/header.php';
require_once 'vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\IOFactory;

restrictTo(['super_admin', 'admin', 'rrhh']);

$error = '';
$success = '';

function cleanDate($val) {
    if (!$val) return null;
    if (is_numeric($val)) {
        return \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($val)->format('Y-m-d');
    }
    return date('Y-m-d', strtotime(str_replace('/', '-', $val)));
}

function cleanTimeFormat($val) {
    if (!$val) return null;
    if (is_numeric($val)) {
        return \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($val)->format('H:i:s');
    }
    return date('H:i:s', strtotime(trim($val)));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['archivo_excel'])) {
    validarTokenCsrf();
    $archivo = $_FILES['archivo_excel'];
    
    if ($archivo['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($archivo['name'], PATHINFO_EXTENSION));
        $mimeReal = (new finfo(FILEINFO_MIME_TYPE))->file($archivo['tmp_name']);
        $mimesXlsxPermitidos = [
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'application/zip', // el .xlsx es internamente un .zip; algunos sistemas lo detectan así
        ];
        if ($ext !== 'xlsx' || !in_array($mimeReal, $mimesXlsxPermitidos, true)) {
            $error = 'Por favor sube un archivo Excel (.xlsx) válido.';
        } else {
            try {
                $spreadsheet = IOFactory::load($archivo['tmp_name']);
                $sheet = $spreadsheet->getActiveSheet();
                $rows = $sheet->toArray();
                
                if (count($rows) <= 1) {
                    $error = 'El archivo está vacío o solo contiene encabezados.';
                } else {
                    $creados = 0;
                    $errores_fila = 0;
                    $detalles_errores = [];
                    
                    // Empezamos desde la fila 1 (ignorando la 0 que es el encabezado)
                    for ($i = 1; $i < count($rows); $i++) {
                        $r = $rows[$i];
                        if (empty(array_filter($r))) continue; // Fila vacía
                                              /**
                         * Formato REAL detectado por inspección:
                         * 0: ID Empleado (Directo de SICA)
                         * 1: Código Novedad
                         * 2: Nombre Empleado
                         * 3: Cargo
                         * 4: Tipo Novedad (Texto)
                         * 5: Fecha Inicio
                         * 6: Fecha Fin
                         * 7: Hora Inicio
                         * 8: Hora Fin
                         * 9: Turno Asignado
                         */
                        $idHuellero     = trim($r[1] ?? ''); // Documento en Columna 1
                        $codNovedad     = trim($r[4] ?? ''); // Usamos el texto de la novedad como código si no hay ID
                        $nombreEmpleado = trim($r[2] ?? '');
                        $tipoNovTexto   = trim($r[4] ?? '');
                        $fIni           = cleanDate($r[5] ?? '');
                        $fFin           = cleanDate($r[6] ?? '');
                        $hIni           = cleanTimeFormat($r[7] ?? '');
                        $hFin           = cleanTimeFormat($r[8] ?? '');
                        $nombreHorario  = trim($r[9] ?? '');
                        $obs            = trim($r[12] ?? "Importado: $tipoNovTexto");

                        if (!$idHuellero || !$fIni || !$fFin) {
                            $detalles_errores[] = "Fila " . ($i + 1) . ": Faltan datos críticos (ID Huellero o Fechas).";
                            $errores_fila++;
                            continue;
                        }

                        // 1. Buscar Empleado estrictamente por ID HUELLERO (campo documento)
                        $stmtE = $pdo->prepare("SELECT id FROM empleados WHERE documento = ?");
                        $stmtE->execute([$idHuellero]);
                        $idEmp = $stmtE->fetchColumn();
                        
                        // Si no lo encuentra, intentar con el nombre como plan de rescate (opcional pero recomendado)
                        if (!$idEmp && $nombreEmpleado) {
                            $stmtE2 = $pdo->prepare("SELECT id FROM empleados WHERE nombre_completo ILIKE ? LIMIT 1");
                            $stmtE2->execute([$nombreEmpleado]);
                            $idEmp = $stmtE2->fetchColumn();
                        }

                        if (!$idEmp) {
                            try {
                                // Si no existe, lo creamos (Senior Auto-Provisioning)
                                $stmtAddEmp = $pdo->prepare("INSERT INTO empleados (documento, nombre_completo, estado, created_at) VALUES (?, ?, 'activo', CURRENT_TIMESTAMP) RETURNING id");
                                $stmtAddEmp->execute([$idHuellero, $nombreEmpleado ?: "Empleado Importado $idHuellero"]);
                                $idEmp = $stmtAddEmp->fetchColumn();
                                $detalles_errores[] = "Fila " . ($i + 1) . ": Empleado '$idHuellero' no existía y fue creado automáticamente.";
                            } catch (PDOException $e) {
                                $detalles_errores[] = "Fila " . ($i + 1) . ": No existe empleado '$idHuellero' y falló creación automática.";
                                $errores_fila++;
                                continue;
                            }
                        }

                        // 2. Obtener/Crear Tipo Novedad (Usando el Código de la Columna 1)
                        $idTipo = null;
                        if ($codNovedad) {
                            $stmtT = $pdo->prepare("SELECT id FROM tipos_novedad WHERE codigo = ?");
                            $stmtT->execute([$codNovedad]);
                            $idTipo = $stmtT->fetchColumn();
                            
                            if (!$idTipo) {
                                $stmtAddT = $pdo->prepare("INSERT INTO tipos_novedad (codigo, nombre, afecta_tardanza) VALUES (?, ?, TRUE) RETURNING id");
                                $stmtAddT->execute([$codNovedad, $tipoNovTexto ?: "Novedad $codNovedad"]);
                                $idTipo = $stmtAddT->fetchColumn();
                            }
                        } else if ($tipoNovTexto) {
                            // Si no hay código pero hay texto, buscar por nombre
                            $stmtT = $pdo->prepare("SELECT id FROM tipos_novedad WHERE nombre ILIKE ?");
                            $stmtT->execute([$tipoNovTexto]);
                            $idTipo = $stmtT->fetchColumn();
                            
                            if (!$idTipo) {
                                $codAuto = substr(md5($tipoNovTexto), 0, 8);
                                $stmtAddT = $pdo->prepare("INSERT INTO tipos_novedad (codigo, nombre, afecta_tardanza) VALUES (?, ?, TRUE) RETURNING id");
                                $stmtAddT->execute([$codAuto, $tipoNovTexto]);
                                $idTipo = $stmtAddT->fetchColumn();
                            }
                        }

                        // 3. Obtener/Crear Horario si aplica
                        $idHorario = null;
                        if ($nombreHorario && $nombreHorario !== '--') {
                            $stmtH = $pdo->prepare("SELECT id FROM horarios WHERE nombre = ? OR entrada_am = ? LIMIT 1");
                            $stmtH->execute([$nombreHorario, $nombreHorario]);
                            $idHorario = $stmtH->fetchColumn();
                            
                            if (!$idHorario && preg_match('/^\d{1,2}:\d{2}/', $nombreHorario)) {
                                // Es una hora, crear horario auto
                                $hVal = date('H:i:s', strtotime($nombreHorario));
                                $sVal = date('H:i:s', strtotime($hVal . ' + 8 hours'));
                                $stmtAddH = $pdo->prepare("INSERT INTO horarios (nombre, entrada_am, salida_am) VALUES (?, ?, ?) RETURNING id");
                                $stmtAddH->execute(["Turno " . format_time_12h($hVal), $hVal, $sVal]);
                                $idHorario = $stmtAddH->fetchColumn();
                            }
                        }

                        if (!$idTipo) {
                            $detalles_errores[] = "Fila " . ($i + 1) . ": No se pudo determinar ni crear el tipo de novedad.";
                            $errores_fila++;
                            continue;
                        }

                        try {
                            $stmtIns = $pdo->prepare("INSERT INTO novedades (id_empleado, id_tipo_novedad, id_horario_asignado, fecha_inicio, fecha_fin, hora_inicio, hora_fin, observacion, estado) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'activo')");
                            $stmtIns->execute([$idEmp, $idTipo, $idHorario, $fIni, $fFin, $hIni ?: null, $hFin ?: null, $obs]);
                            $creados++;
                        } catch (PDOException $e) {
                            $detalles_errores[] = "Fila " . ($i + 1) . ": Error BD: " . $e->getMessage();
                            $errores_fila++;
                        }
                    }
                    
                    $success = "Proceso finalizado. $creados novedades creadas. Errores/Ignorados: $errores_fila.";
                    if (!empty($detalles_errores)) {
                        $error = "Se encontraron los siguientes problemas:\n" . implode("\n", $detalles_errores);
                    }
                }
            } catch (Exception $e) {
                $error = 'Error al procesar el archivo: ' . $e->getMessage();
            }
        }
    } else {
        $error = 'Error en la subida del archivo.';
    }
}
?>

<div class="card">
    <div style="margin-bottom:20px;">
        <h2>Importar Novedades (Excel)</h2>
        <a href="novedades.php" class="btn btn-secondary">Volver a Novedades</a>
    </div>

    <?php if ($error): ?><div class="alert alert-danger" style="white-space: pre-wrap;"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
    <?php if ($success): ?><div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>

    <div class="alert alert-info" style="display: block;">
        <div style="width: 100%;">
            <strong style="font-size: 1.1em; display: block; margin-bottom: 10px;">Formato esperado del archivo (.xlsx):</strong>
            <p>Las columnas deben estar en este orden exacto y empezar desde la <strong>segunda fila</strong> (la primera es para encabezados):</p>
            <table style="width: 100%; border-collapse: collapse; margin-top: 10px; background: rgba(255,255,255,0.5); border-radius: 5px;">
                <thead>
                    <tr style="border-bottom: 1px solid #bee3f8;">
                        <th style="padding: 8px; text-align: left; font-size: 0.85em;">Col.</th>
                        <th style="padding: 8px; text-align: left; font-size: 0.85em;">Campo</th>
                        <th style="padding: 8px; text-align: left; font-size: 0.85em;">Descripción / Formato</th>
                    </tr>
                </thead>
                <tbody>
                    <tr><td style="padding: 5px 8px;">1</td><td><strong>Documento / ID</strong></td><td>Cédula del empleado o su ID interno en el sistema</td></tr>
                    <tr><td style="padding: 5px 8px;">2</td><td><strong>Código Novedad</strong></td><td><code>incapacidad</code>, <code>permiso</code>, <code>turno_asignado</code>, <code>hora_extra</code>...</td></tr>
                    <tr><td style="padding: 5px 8px;">3</td><td><strong>Fecha Inicio</strong></td><td>YYYY-MM-DD o DD/MM/YYYY</td></tr>
                    <tr><td style="padding: 5px 8px;">4</td><td><strong>Fecha Fin</strong></td><td>YYYY-MM-DD o DD/MM/YYYY</td></tr>
                    <tr><td style="padding: 5px 8px;">5</td><td><strong>Hora Inicio</strong></td><td>HH:MM:SS (Opcional)</td></tr>
                    <tr><td style="padding: 5px 8px;">6</td><td><strong>Hora Fin</strong></td><td>HH:MM:SS (Opcional)</td></tr>
                    <tr><td style="padding: 5px 8px;">7</td><td><strong>Observación</strong></td><td>Texto libre (Opcional)</td></tr>
                    <tr style="background: rgba(128, 186, 39, 0.1);"><td style="padding: 5px 8px;">8</td><td><strong>Turno Especial</strong></td><td>Nombre exacto del Horario (Solo si el tipo es <code>turno_asignado</code>)</td></tr>
                </tbody>
            </table>
        </div>
    </div>

    <form method="POST" enctype="multipart/form-data" style="margin-top:20px;">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(generarTokenCsrf()); ?>">
        <div class="form-group">
            <label>Archivo Excel (.xlsx)</label>
            <input type="file" name="archivo_excel" accept=".xlsx" class="form-control" required>
        </div>
        <button type="submit" class="btn btn-primary">Importar Novedades</button>
    </form>
</div>

<?php include 'includes/footer.php'; ?>
<script>
console.log(
  "%c Desarrollado por Keiner Daniel Bautista Angarita para la Universidad Cooperativa de Colombia sede Bucaramanga 2026", 
  "background: #222; color: #7e01bcff; font-size: 20px; font-weight: bold;"
);
</script>
