<?php
/**
 * @project     SICA - Sistema Integrado de Control de Asistencia
 * @author      Keiner Daniel Bautista Angarita
 * @version     2.0.0
 * @description Sincronizador Maestro de Empleados, Cargos y Horarios desde Excel (UCC)
 * @license     UCC - Universidad Cooperativa de Colombia sede Bucaramanga
 * @year        2026
 */

/**
 * ASCII Art Header
 *  _____  _   _   _  _____  _      
 * |  __ \| \ | | | ||  __ \| |     
 * | |  | |  \| | | || |  | | |     
 * | |  | | . ` | | || |  | | |     
 * | |__| | |\  | | || |__| | |____ 
 * |_____/|_| \_| |_||_____/|______|
 * 
 * Daniel Angarita - UCC 2026
 */

require_once 'includes/auth.php';
restrictTo('super_admin');

set_time_limit(0);
ini_set('memory_limit', '2048M');

require_once 'config/db.php';
require_once 'vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Filtro de memoria para archivos gigantes
 */
class ChunkReadFilter implements \PhpOffice\PhpSpreadsheet\Reader\IReadFilter
{
    private $startRow = 0;
    private $endRow = 0;
    public function __construct($startRow, $endRow) { $this->startRow = $startRow; $this->endRow = $endRow; }
    public function readCell(string $columnAddress, int $row, string $worksheetName = ''): bool {
        return ($row >= $this->startRow && $row <= $this->endRow);
    }
}

/**
 * Normaliza un nombre para comparación ultra-flexible
 */
function normalizarNombreSync($nombre) {
    if (!$nombre) return '';
    $nombre = mb_convert_encoding($nombre, 'UTF-8', 'auto');
    $nombre = strtr($nombre, [
        'á'=>'a','é'=>'e','í'=>'i','ó'=>'o','ú'=>'u','ñ'=>'n',
        'Á'=>'A','É'=>'E','Í'=>'I','Ó'=>'O','Ú'=>'U','Ñ'=>'N','ü'=>'u','Ü'=>'U'
    ]);
    $nombre = preg_replace('/[^A-Za-z0-9 ]/', ' ', $nombre);
    $nombre = preg_replace('/\s+/', ' ', $nombre);
    return strtoupper(trim($nombre));
}

/**
 * Obtiene o crea un cargo en el catálogo
 */
function getCargoIdSync($pdo, $nombre) {
    if (empty($nombre)) return null;
    $nombre = trim($nombre);
    $stmt = $pdo->prepare("SELECT id FROM cargos WHERE LOWER(nombre) = LOWER(?)");
    $stmt->execute([$nombre]);
    $id = $stmt->fetchColumn();
    if (!$id) {
        $stmt = $pdo->prepare("INSERT INTO cargos (nombre) VALUES (?) RETURNING id");
        $stmt->execute([$nombre]);
        $id = $stmt->fetchColumn();
        if (!$id) $id = $pdo->lastInsertId();
    }
    return $id;
}

/**
 * Busca un empleado en la BD usando lógica flexible
 */
function buscarEmpleadoFlexible($pdo, $empleados_bd, $nombre_excel, $id_reloj = null, $documento = null) {
    $norm = normalizarNombreSync($nombre_excel);
    if (!$norm) return null;

    // 1. Match Exacto por nombre normalizado
    if (isset($empleados_bd[$norm])) return $empleados_bd[$norm]['id'];

    // 2. Match por Intersección de palabras (Rescata nombres truncados o cortos)
    $words_excel = explode(' ', $norm);
    foreach ($empleados_bd as $b_norm => $b_emp) {
        $words_bd = explode(' ', $b_norm);
        $intersection = array_intersect($words_bd, $words_excel);
        if (count($intersection) >= 2 && (count($intersection) == count($words_bd) || count($intersection) == count($words_excel))) {
            return $b_emp['id'];
        }
    }

    // 3. Match por documento si existe
    if ($documento) {
        $stmt = $pdo->prepare("SELECT id FROM empleados WHERE documento = ?");
        $stmt->execute([$documento]);
        if ($id = $stmt->fetchColumn()) return $id;
    }

    return null;
}

// --- INICIO DEL PROCESO ---

echo "--- Iniciando Sincronización Maestra (UCC 2026) ---\n";

// Cargar empleados actuales en memoria para velocidad
$stmt = $pdo->query("SELECT id, nombre_completo FROM empleados");
$empleados_bd = [];
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $emp) {
    $norm = normalizarNombreSync($emp['nombre_completo']);
    if ($norm) $empleados_bd[$norm] = $emp;
}
echo "Empleados en BD: " . count($empleados_bd) . "\n";

$actualizados = 0;
$creados = 0;

// 1. PROCESAR ADMINISTRATIVOS
$file1 = 'ARCHIVOS/HORARIOS PERSONAL ADMINISTRATIVO.xlsx';
if (file_exists($file1)) {
    echo "Procesando Administrativos ($file1)...\n";
    $reader = IOFactory::createReader('Xlsx');
    $reader->setReadDataOnly(true);
    
    // Scaneo masivo (hasta 1 millón de filas si es necesario)
    $consecutive_empty = 0;
    for ($start = 1; $start <= 1048576; $start += 1000) {
        $reader->setReadFilter(new ChunkReadFilter($start, $start + 999));
        $spreadsheet = $reader->load($file1);
        $worksheet = $spreadsheet->getActiveSheet();
        $found_in_chunk = false;

        foreach ($worksheet->getRowIterator() as $row) {
            $rowData = [];
            foreach ($row->getCellIterator() as $cell) { $rowData[] = $cell->getValue(); }
            
            $reloj = trim($rowData[0] ?? '');
            $nombre = trim($rowData[2] ?? '');
            $cargo_nombre = trim($rowData[3] ?? '');

            if (empty($nombre) && empty($reloj)) {
                $consecutive_empty++;
                if ($consecutive_empty > 50) break 2;
                continue;
            }
            $consecutive_empty = 0;
            $found_in_chunk = true;

            $emp_id = buscarEmpleadoFlexible($pdo, $empleados_bd, $nombre, $reloj);
            $id_cargo = getCargoIdSync($pdo, $cargo_nombre);

            if ($emp_id) {
                $up = $pdo->prepare("UPDATE empleados SET id_cargo = ?, id_reloj = ? WHERE id = ?");
                $up->execute([$id_cargo, $reloj, $emp_id]);
                $actualizados++;
            } else if (!empty($nombre) && strlen($nombre) > 5) {
                // Crear si no existe (con documento temporal como ID Reloj)
                $doc = $reloj ?: 'ADM-' . substr(md5($nombre), 0, 8);
                $ins = $pdo->prepare("INSERT INTO empleados (documento, nombre_completo, id_cargo, id_reloj) VALUES (?, ?, ?, ?)");
                $ins->execute([$doc, mb_convert_case($nombre, MB_CASE_TITLE, "UTF-8"), $id_cargo, $reloj]);
                $creados++;
            }
        }
        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);
        if (!$found_in_chunk && $start > 5000) break;
    }
}

// 2. PROCESAR DOCENTES
$file2 = 'ARCHIVOS/2610_Formato horarios permanencia_Diigenciado.xlsx';
if (file_exists($file2)) {
    echo "Procesando Docentes ($file2)...\n";
    $spreadsheet = IOFactory::load($file2);
    $worksheet = $spreadsheet->getActiveSheet();
    $idx = 0;
    foreach ($worksheet->getRowIterator() as $row) {
        $idx++; if ($idx <= 2) continue;
        $rowData = [];
        foreach ($row->getCellIterator() as $cell) { $rowData[] = $cell->getValue(); }
        
        $reloj = trim($rowData[1] ?? '');
        $nombre = trim($rowData[2] ?? '');
        $documento = trim($rowData[3] ?? '');
        $cargo_nombre = "Docente Tiempo Completo";

        if (empty($nombre)) continue;

        $emp_id = buscarEmpleadoFlexible($pdo, $empleados_bd, $nombre, $reloj, $documento);
        $id_cargo = getCargoIdSync($pdo, $cargo_nombre);

        if ($emp_id) {
            $up = $pdo->prepare("UPDATE empleados SET id_cargo = ?, id_reloj = ?, documento = ? WHERE id = ?");
            $up->execute([$id_cargo, $reloj, $documento, $emp_id]);
            $actualizados++;
        } else {
            $ins = $pdo->prepare("INSERT INTO empleados (documento, nombre_completo, id_cargo, id_reloj) VALUES (?, ?, ?, ?)");
            $ins->execute([$documento, mb_convert_case($nombre, MB_CASE_TITLE, "UTF-8"), $id_cargo, $reloj]);
            $creados++;
        }
    }
}

echo "\n--- SINCRONIZACIÓN FINALIZADA ---\n";
echo "Actualizados: $actualizados\n";
echo "Nuevos: $creados\n";
