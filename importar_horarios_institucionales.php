<?php
/**
 * @project     SICA - Sistema Integrado de Control de Asistencia
 * @author      Keiner Daniel Bautista Angarita
 * @version     1.0.3
 * @description Importador Institucional - Mapeo correcto del Excel 2610 (sin cédula) y ADMIN
 * @license     UCC - Universidad Cooperativa de Colombia sede Bucaramanga
 * @year        2026
 */

require_once 'includes/auth.php';
restrictTo('super_admin');

require_once 'config/db.php';
require_once 'vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\IReadFilter;

ini_set('memory_limit', '2048M');
set_time_limit(1800);

class ChunkReadFilter implements IReadFilter
{
    private $startRow;
    private $endRow;

    public function __construct(int $startRow, int $endRow)
    {
        $this->startRow = $startRow;
        $this->endRow = $endRow;
    }

    public function readCell(string $columnAddress, int $row, string $worksheetName = ''): bool
    {
        return $row >= $this->startRow && $row <= $this->endRow;
    }
}

/* ===================================================================
 * ESTRUCTURA DEL EXCEL 2610 (Docentes - SIN columna de cédula):
 *   Fila 1 = Encabezado (Programa, Nombre, días...)
 *   Fila 2 = Sub-encabezado (Inicio, Fin...)
 *   Fila 3+ = Datos
 *   Col A (idx 0) = Código Facultad (ej: 03ADC, 03PSC)
 *   Col C (idx 2) = Nombre Completo
 *   Col E (idx 4) = Lunes Inicio      Col G (idx 6)  = Lunes Fin
 *   Col I (idx 8) = Martes Inicio     Col K (idx 10) = Martes Fin
 *   Col M (idx 12)= Miércoles Inicio  Col O (idx 14) = Miércoles Fin
 *   Col Q (idx 16)= Jueves Inicio     Col S (idx 18) = Jueves Fin
 *   Col U (idx 20)= Viernes Inicio    Col W (idx 22) = Viernes Fin
 *   Col Y (idx 24)= Sábado Inicio     (sin fin definido)
 *
 * ESTRUCTURA DEL EXCEL ADMIN (Administrativos):
 *   Col A (idx 0) = ID Reloj / Documento
 *   Col B (idx 1) = Tipo de Cargo (ej. Administrativo) - NO es el cargo real
 *   Col C (idx 2) = Nombre Completo
 *   Col D (idx 3) = Cargo real / Denominación del puesto
 *   Col E (idx 4) = Dependencia
 *   Col H (idx 7) = Lun-Vie Entrada AM   Col I (idx 8) = Lun-Vie Salida AM
 *   Col J (idx 9) = Lun-Vie Entrada PM   Col K (idx 10)= Lun-Vie Salida PM
 *   Col L (idx 11)= Observaciones Viernes
 * =================================================================== */

// ─── Helpers ─────────────────────────────────────────────────────────────────

/**
 * Convierte un valor de Excel (decimal de hora, texto "8:00 a.m.", etc.)
 * a formato HH:MM:SS. Retorna null si no es parseable.
 */
function cleanTime($t): ?string {
    if ($t === null || $t === '') return null;
    $t = trim(strval($t));
    if ($t === '') return null;

    // Fracción decimal de Excel (ej. 0.333333 = 08:00)
    if (is_numeric($t) && $t >= 0 && $t < 1) {
        $seconds = (int)round((float)$t * 86400);
        return sprintf('%02d:%02d:00', intdiv($seconds, 3600), intdiv($seconds % 3600, 60));
    }

    // Fechas base de Excel que PHPSpreadsheet convierte a timestamp
    if (preg_match('/^(1970-01-01|1899-12-30)\s+(\d{2}:\d{2}(:\d{2})?)/', $t, $m)) {
        return strlen($m[2]) === 5 ? $m[2] . ':00' : $m[2];
    }

    // "12:00 m" o "12:00m"
    if (preg_match('/12:?00\s*m\.?/i', $t)) return '12:00:00';

    // Normalizar am/pm
    $t = str_ireplace(['a. m.', 'p. m.', 'a.m.', 'p.m.', 'a.m', 'p.m'],
                      ['am',    'pm',    'am',   'pm',   'am',  'pm'], $t);

    $ts = strtotime(trim($t));
    return $ts ? date('H:i:s', $ts) : null;
}

/**
 * Extrae hasta 4 horas de un texto libre como "8:00 am a 12:00 m - 2:00 pm a 6:00 pm"
 */
function extraerHorasDeTexto($texto): array {
    if (empty($texto)) return [null, null, null, null];
    $horas = [];
    if (preg_match_all('/(\d{1,2}(?::\d{2})?)\s*(am|pm|m|a\.?\s*m\.?|p\.?\s*m\.?)?/i', $texto, $m)) {
        foreach ($m[0] as $h_raw) {
            $h = cleanTime($h_raw);
            if ($h) $horas[] = $h;
        }
    }
    return [$horas[0] ?? null, $horas[1] ?? null, $horas[2] ?? null, $horas[3] ?? null];
}

function joinNonEmpty(array $values): string {
    $filtered = array_filter(array_map('trim', $values), fn($v) => $v !== '');
    return implode(' | ', $filtered);
}

function makeSchedule(?string $start, ?string $end): string {
    $start = trim((string) ($start ?? ''));
    $end = trim((string) ($end ?? ''));
    if ($start !== '' && $end !== '') {
        return "$start - $end";
    }
    return $start !== '' ? $start : ($end !== '' ? $end : '');
}

function cleanTimeShort($t): ?string {
    $time = cleanTime($t);
    if ($time === null) return null;
    return substr($time, 0, 5);
}

/**
 * Busca o crea un registro en una tabla de catálogo y retorna su ID.
 */
function getOrCreateCatalogId(PDO $pdo, string $tabla, ?string $nombre): ?int {
    $nombre = trim(strval($nombre ?? ''));
    if ($nombre === '') return null;
    $stmt = $pdo->prepare("SELECT id FROM $tabla WHERE LOWER(nombre) = LOWER(?)");
    $stmt->execute([$nombre]);
    $id = $stmt->fetchColumn();
    if ($id) return (int)$id;
    try {
        $stmt = $pdo->prepare("INSERT INTO $tabla (nombre) VALUES (?) RETURNING id");
        $stmt->execute([$nombre]);
        return (int)$stmt->fetchColumn();
    } catch (Exception $e) { return null; }
}

/**
 * Guarda o actualiza el horario semanal de un empleado.
 */
function guardarHorarioSemanal(PDO $pdo, int $id_emp, int $dia,
                               ?string $eAM, ?string $sAM,
                               ?string $ePM, ?string $sPM): void {
    if (!$eAM && !$sAM && !$ePM && !$sPM) return;
    $pdo->prepare("INSERT INTO horarios_semanales
                    (id_empleado, dia_semana, entrada_am, salida_am, entrada_pm, salida_pm)
                   VALUES (?, ?, ?, ?, ?, ?)
                   ON CONFLICT (id_empleado, dia_semana) DO UPDATE SET
                    entrada_am = EXCLUDED.entrada_am, salida_am  = EXCLUDED.salida_am,
                    entrada_pm = EXCLUDED.entrada_pm, salida_pm  = EXCLUDED.salida_pm")
         ->execute([$id_emp, $dia, $eAM, $sAM, $ePM, $sPM]);
}

// ─── Mapa de códigos de facultad ─────────────────────────────────────────────
$FACULTAD_MAP = [
    '03ADC' => 'Facultad Administración de empresas',
    '03ISC' => 'Facultad Ing. Sistemas',
    '03PSC' => 'Facultad de Psicología',
    '03LEI' => 'Facultad de educación Lengua castellana ingles',
    '03MVC' => 'Facultad de Medicina Veterinaria',
    '03DER' => 'Facultad de Derecho',
    '03DRC' => 'Facultad de Dirección y relaciones internacionales',
    '03LFR' => 'Facultad de Educación Física y recreación',
    '03ENC' => 'Facultad de Enfermería',
];

// ─── Archivos ─────────────────────────────────────────────────────────────────
$files = [
    '2610'  => 'ARCHIVOS/2610_Formato horarios permanencia_Diigenciado.xlsx',
    'ADMIN' => 'ARCHIVOS/HORARIOS PERSONAL ADMINISTRATIVO.xlsx',
];

// ─── INICIO ───────────────────────────────────────────────────────────────────
echo "=== Importador SICA v1.0.3 ===\n";

// Archivos de salida con los datos solicitados
$exportAdminPath = __DIR__ . '/extract_horarios_admin_from_import.csv';
$export2610Path = __DIR__ . '/extract_horarios_2610_from_import.csv';
$exportAdmin = fopen($exportAdminPath, 'w');
$export2610 = fopen($export2610Path, 'w');
if ($exportAdmin) {
    fwrite($exportAdmin, "\xEF\xBB\xBF");
    fputcsv($exportAdmin, ['Id', 'Nombre y Apellidos', 'Cargo', 'Oficina a la que pertenece', 'Horario Lunes a Jueves', 'Viernes y Sabados'], ',', '"', '\\');
}
if ($export2610) {
    fwrite($export2610, "\xEF\xBB\xBF");
    fputcsv($export2610, ['Id Empleado', 'Nombre', 'Programa', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'], ',', '"', '\\');
}

// Limpieza preventiva: borrar empleados cuyo documento sea un código de facultad
// (registros corruptos de importaciones anteriores)
$pdo->exec("DELETE FROM empleados WHERE documento ~ '^0[0-9][A-Z]{2,3}$'");
echo "Limpieza de registros corruptos completada.\n";

foreach ($files as $tipo => $path) {
    echo "\nProcesando [$tipo]: $path\n";
    if (!file_exists($path)) { echo "  [SKIP] Archivo no encontrado.\n"; continue; }

    try {
        $reader = IOFactory::createReader('Xlsx');
        $reader->setReadDataOnly(true);
        $count_ok    = 0;
        $count_skip  = 0;

        if ($tipo === 'ADMIN') {
            $chunkSize = 1000;
            $rowOffset = 1;
            while (true) {
                $reader->setReadFilter(new ChunkReadFilter($rowOffset, $rowOffset + $chunkSize - 1));
                $spreadsheet = $reader->load($path);
                $sheet       = $spreadsheet->getActiveSheet();
                $highestRow  = $sheet->getHighestDataRow();
                if ($highestRow === null || $rowOffset > $highestRow) {
                    $spreadsheet->disconnectWorksheets();
                    unset($spreadsheet);
                    break;
                }

                foreach ($sheet->getRowIterator($rowOffset, min($rowOffset + $chunkSize - 1, $highestRow)) as $rowObj) {
                    $idx = $rowObj->getRowIndex();
                    if ($idx <= 2) continue;
                    $cellIterator = $rowObj->getCellIterator();
                    $cellIterator->setIterateOnlyExistingCells(false);
                    $row = [];
                    foreach ($cellIterator as $cell) {
                        $row[] = $cell->getValue();
                    }

                    // Convertir fila en array 0-based y procesar como ADMIN
                    $raw_id     = trim(strval($row[0] ?? ''));
                    $tipo_cargo = trim(strval($row[1] ?? ''));
                    $nombre     = trim(strval($row[2] ?? ''));
                    $cargo_n    = trim(strval($row[3] ?? ''));
                    $dep_raw    = trim(strval($row[4] ?? ''));

                    // Conservar ID tal cual viene en el archivo (no forzar O→0)
                    $id_clean = trim(strval($raw_id));

                    if (empty($id_clean) || strlen($id_clean) < 4 || empty($nombre) || strlen($nombre) < 5) {
                        $count_skip++;
                        continue;
                    }

                    if (empty($cargo_n)) {
                        $cargo_n = !empty($tipo_cargo) ? $tipo_cargo : 'Administrativo';
                    }
                    if (stripos($cargo_n, 'administrativ') !== false && !empty($tipo_cargo) && stripos($tipo_cargo, 'administrativ') === false) {
                        $cargo_n = $tipo_cargo;
                    }

                    $eAM = cleanTimeShort($row[7]  ?? '');
                    $sAM = cleanTimeShort($row[8]  ?? '');
                    $ePM = cleanTimeShort($row[9]  ?? '');
                    $sPM = cleanTimeShort($row[10] ?? '');
                    $horarioLunJue = joinNonEmpty([
                        makeSchedule($eAM, $sAM),
                        makeSchedule($ePM, $sPM),
                    ]);
                    $viernesSabado = joinNonEmpty([
                        trim((string) ($row[11] ?? '')),
                        trim((string) ($row[12] ?? '')),
                        trim((string) ($row[13] ?? '')),
                        trim((string) ($row[14] ?? '')),
                        trim((string) ($row[15] ?? '')),
                    ]);
                    if ($exportAdmin) {
                        fputcsv($exportAdmin, [$id_clean, $nombre, $cargo_n, $dep_raw, $horarioLunJue, $viernesSabado], ',', '"', '\\');
                    }

                    $id_cargo    = getOrCreateCatalogId($pdo, 'cargos', $cargo_n);
                    $id_dep      = getOrCreateCatalogId($pdo, 'dependencias', $dep_raw);
                    $id_horario  = getOrCreateCatalogId($pdo, 'horarios', $cargo_n);

                    // Obtener cargo previo (si existe) consultando el catálogo
                    $stmt_cargo = $pdo->prepare("SELECT c.nombre FROM cargos c JOIN empleados e ON e.id_cargo = c.id WHERE e.documento = ?");
                    $stmt_cargo->execute([$id_clean]);
                    $cargo_previo = $stmt_cargo->fetchColumn();

                    // Insertar/actualizar usando solo columnas normalizadas
                    $stmt = $pdo->prepare(
                        "INSERT INTO empleados
                            (documento, nombre_completo, id_cargo, id_horario, id_dependencia, id_reloj, estado)
                        VALUES (?, ?, ?, ?, ?, ?, 'activo')
                        ON CONFLICT (documento) DO UPDATE SET
                            nombre_completo = EXCLUDED.nombre_completo,
                            id_cargo        = EXCLUDED.id_cargo,
                            id_horario      = EXCLUDED.id_horario,
                            id_dependencia  = EXCLUDED.id_dependencia,
                            id_reloj        = EXCLUDED.id_reloj
                        RETURNING id"
                    );
                    $stmt->execute([
                        $id_clean,
                        mb_convert_case($nombre, MB_CASE_TITLE, 'UTF-8'),
                        $id_cargo, $id_horario,
                        $id_dep, $id_clean,
                    ]);
                    $emp_id = $stmt->fetchColumn();

                    if (!$emp_id) { $count_skip++; continue; }

                    $pdo->prepare("INSERT INTO empleado_relojes (id_empleado, id_reloj)
                                   SELECT ?, ? WHERE NOT EXISTS
                                   (SELECT 1 FROM empleado_relojes WHERE id_reloj = ?)")
                        ->execute([$emp_id, $id_clean, $id_clean]);

                    $eAM2 = cleanTime($row[7]  ?? '');
                    $sAM2 = cleanTime($row[8]  ?? '');
                    $ePM2 = cleanTime($row[9]  ?? '');
                    $sPM2 = cleanTime($row[10] ?? '');
                    for ($d = 1; $d <= 4; $d++) {
                        guardarHorarioSemanal($pdo, $emp_id, $d, $eAM2, $sAM2, $ePM2, $sPM2);
                    }
                    $obs = $row[11] ?? '';
                    $v   = extraerHorasDeTexto($obs);
                    guardarHorarioSemanal($pdo, $emp_id, 5, $v[0], $v[1], $v[2], $v[3]);
                    if (stripos($obs, 'sabado') !== false || stripos($obs, 'sábado') !== false) {
                        guardarHorarioSemanal($pdo, $emp_id, 6, $v[0], $v[1], null, null);
                    }

                    $count_ok++;
                    echo "  [OK] $id_clean - $nombre\n";
                }

                $spreadsheet->disconnectWorksheets();
                unset($spreadsheet);
                $rowOffset += $chunkSize;
                if ($rowOffset > $highestRow) break;
            }
        } else {
            $spreadsheet = $reader->load($path);
            $sheet       = $spreadsheet->getActiveSheet();
            $rows        = $sheet->toArray(null, true, true, true);

            foreach ($rows as $idx => $row_assoc) {
                // Convertir mapa de letras a índices numéricos 0-based
                $row = array_values($row_assoc);

            // Saltar encabezados (filas 1 y 2)
            if ($idx <= 2) continue;

            if ($tipo === '2610') {
                // ── DOCENTES (Excel 2610) ─────────────────────────────────
                $cod_fac = trim(strval($row[0] ?? ''));   // Col A - Código facultad
                $idEmpleado = trim(strval($row[1] ?? '')); // Col B - Id Empleado
                $nombre  = trim(strval($row[2] ?? ''));   // Col C - Nombre

                // Validar que sea un código de facultad conocido y haya nombre
                $esCodFac = preg_match('/^0[0-9][A-Z]{2,3}$/', $cod_fac);
                if (!$esCodFac || empty($nombre) || strlen($nombre) < 5) {
                    $count_skip++;
                    continue;
                }

                // No guardamos la cédula/documento de la fila de docentes.
                // Usamos el ID de empleado/reloj como identificador principal para esta importación.
                $documento = $idEmpleado ?: ('DOC-' . strtoupper(substr(md5(mb_strtolower(trim($nombre))), 0, 10)));

                $facultad     = $FACULTAD_MAP[strtoupper($cod_fac)] ?? $cod_fac;
                $id_facultad  = getOrCreateCatalogId($pdo, 'facultades', $facultad);
                $cargo_nombre = 'Docente Tiempo Completo';
                $id_cargo     = getOrCreateCatalogId($pdo, 'cargos', $cargo_nombre);
                $id_horario   = getOrCreateCatalogId($pdo, 'horarios', 'Docente');

                $lunes   = makeSchedule(cleanTimeShort($row[4] ?? ''), cleanTimeShort($row[5] ?? ''));
                $martes  = makeSchedule(cleanTimeShort($row[6] ?? ''), cleanTimeShort($row[7] ?? ''));
                $miercoles = makeSchedule(cleanTimeShort($row[8] ?? ''), cleanTimeShort($row[9] ?? ''));
                $jueves  = makeSchedule(cleanTimeShort($row[10] ?? ''), cleanTimeShort($row[11] ?? ''));
                $viernes = makeSchedule(cleanTimeShort($row[12] ?? ''), cleanTimeShort($row[13] ?? ''));
                $sabado  = makeSchedule(cleanTimeShort($row[24] ?? ''), null);
                if ($export2610) {
                    fputcsv($export2610, [$idEmpleado, $nombre, $facultad, $lunes, $martes, $miercoles, $jueves, $viernes, $sabado], ',', '"', '\\');
                }

                $stmt = $pdo->prepare("
                    INSERT INTO empleados
                        (documento, nombre_completo, cargo, id_cargo, id_horario,
                         id_facultad, facultad, id_reloj, estado)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'activo')
                    ON CONFLICT (documento) DO UPDATE SET
                        nombre_completo = EXCLUDED.nombre_completo,
                        cargo           = EXCLUDED.cargo,
                        id_cargo        = EXCLUDED.id_cargo,
                        id_horario      = EXCLUDED.id_horario,
                        id_facultad     = EXCLUDED.id_facultad,
                        facultad        = EXCLUDED.facultad,
                        id_reloj        = EXCLUDED.id_reloj
                    RETURNING id
                ");
                $stmt->execute([
                    $documento,
                    mb_convert_case($nombre, MB_CASE_TITLE, 'UTF-8'),
                    $cargo_nombre, $id_cargo, $id_horario,
                    $id_facultad, $facultad,
                    $idEmpleado
                ]);
                $emp_id = $stmt->fetchColumn();

                if (!$emp_id) { $count_skip++; continue; }

                if ($idEmpleado) {
                    $pdo->prepare("INSERT INTO empleado_relojes (id_empleado, id_reloj)
                                   SELECT ?, ? WHERE NOT EXISTS
                                   (SELECT 1 FROM empleado_relojes WHERE id_reloj = ?)")
                        ->execute([$emp_id, $idEmpleado, $idEmpleado]);
                }

                // Horarios: pares (inicio, fin) por día
                // Lun=1 E:4 S:6 | Mar=2 E:8 S:10 | Mié=3 E:12 S:14
                // Jue=4 E:16 S:18 | Vie=5 E:20 S:22 | Sáb=6 E:24 (sin fin)
                $schedule = [
                    1 => [4, 6], 2 => [8, 10], 3 => [12, 14],
                    4 => [16, 18], 5 => [20, 22], 6 => [24, null],
                ];
                foreach ($schedule as $dia => [$e_idx, $s_idx]) {
                    $entrada = cleanTime($row[$e_idx] ?? '');
                    $salida  = $s_idx !== null ? cleanTime($row[$s_idx] ?? '') : null;
                    guardarHorarioSemanal($pdo, $emp_id, $dia, $entrada, $salida, null, null);
                }
            }

            $count_ok++;
            echo "  [OK] " . ($tipo === '2610' ? $cod_fac : $id_clean) . " - $nombre\n";
        }
    }

    echo "Resultado [$tipo]: $count_ok importados, $count_skip omitidos.\n";
    $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);

    } catch (Exception $e) {
        echo "  [ERROR] " . $e->getMessage() . "\n";
    }
}

if ($exportAdmin) {
    fclose($exportAdmin);
    echo "Archivo exportado: extract_horarios_admin_from_import.csv\n";
}
if ($export2610) {
    fclose($export2610);
    echo "Archivo exportado: extract_horarios_2610_from_import.csv\n";
}

echo "\n=== PROCESO FINALIZADO ===\n";
