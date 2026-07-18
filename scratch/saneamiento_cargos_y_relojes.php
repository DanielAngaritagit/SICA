<?php
/**
 *  ____              _      _ 
 * |  _ \  __ _ _ __ (_) ___| |
 * | | | |/ _` | '_ \| |/ _ \ |
 * | |_| | (_| | | | | |  __/ |
 * |____/ \__,_|_| |_|_|\___|_|
 */

/**
 * @project     SICA - Sistema Integrado de Control de Asistencia
 * @author      Keiner Daniel Bautista Angarita
 * @version     1.0.0
 * @description Script de saneamiento de cargos, relojes y fusión de duplicados
 * @license     UCC - Universidad Cooperativa de Colombia sede Bucaramanga
 * @year        2026
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers.php';

if (php_sapi_name() !== 'cli') {
    echo "<pre>";
}

echo "=== INICIANDO SANEAMIENTO DE CARGOS Y FUSIÓN DE DUPLICADOS ===\n\n";

try {
    // 1. Cargar el archivo de administrativos como texto y extraer el array $personasRaw
    $importPath = __DIR__ . '/importar_administrativos.php';
    if (!file_exists($importPath)) {
        throw new Exception("No se encontró el archivo de importación de administrativos en: " . $importPath);
    }
    
    $fileContent = file_get_contents($importPath);
    if (!preg_match('/\$personasRaw\s*=\s*\[(.*?)\];/s', $fileContent, $matches)) {
        throw new Exception("No se pudo extraer la lista de personas del archivo de administrativos.");
    }
    
    // Evaluar de forma segura el array de personas
    $personasRaw = [];
    eval('$personasRaw = [' . $matches[1] . '];');
    
    if (empty($personasRaw)) {
        throw new Exception("La lista de personas del maestro de administrativos está vacía.");
    }
    
    echo "Se cargaron " . count($personasRaw) . " administrativos del maestro de personal.\n\n";
    
    $pdo->beginTransaction();
    
    // Asegurar que el cargo "Administrativo" existe en la base de datos
    $stmtC = $pdo->prepare("SELECT id FROM cargos WHERE LOWER(nombre) = LOWER('Administrativo') LIMIT 1");
    $stmtC->execute();
    $idCargoAdministrativo = $stmtC->fetchColumn();
    if (!$idCargoAdministrativo) {
        $stmtIC = $pdo->prepare("INSERT INTO cargos (nombre) VALUES ('Administrativo') RETURNING id");
        $stmtIC->execute();
        $idCargoAdministrativo = $stmtIC->fetchColumn();
        echo "Cargo 'Administrativo' creado en la base de datos (ID: $idCargoAdministrativo).\n";
    } else {
        echo "Cargo 'Administrativo' encontrado (ID: $idCargoAdministrativo).\n";
    }
    
    // Obtener todos los empleados de la base de datos
    $stmtEmpAll = $pdo->query("SELECT e.id, e.nombre_completo, e.documento, e.id_reloj, e.id_cargo, c.nombre as cargo_nom 
                               FROM empleados e
                               LEFT JOIN cargos c ON e.id_cargo = c.id");
    $empleadosBD = $stmtEmpAll->fetchAll();
    
    $fusionados = 0;
    $cargos_corregidos = 0;
    $relojes_vinculados = 0;
    
    foreach ($personasRaw as $persona) {
        $docMaestro = trim($persona[0]);
        $tipoMaestro = trim($persona[1]);
        $nombreMaestro = trim($persona[2]);
        $cargoMaestro = trim($persona[3]);
        
        $nombreMaestroNorm = normalizarNombreSync($nombreMaestro);
        $palabrasMaestro = array_filter(explode(' ', $nombreMaestroNorm), function($w) { return strlen($w) > 2; });
        
        // Asegurar el cargo correcto de la persona
        $stmtCargoM = $pdo->prepare("SELECT id FROM cargos WHERE LOWER(nombre) = LOWER(?) LIMIT 1");
        $stmtCargoM->execute([$cargoMaestro]);
        $idCargoMaestro = $stmtCargoM->fetchColumn();
        if (!$idCargoMaestro) {
            $stmtIC = $pdo->prepare("INSERT INTO cargos (nombre) VALUES (?) RETURNING id");
            $stmtIC->execute([$cargoMaestro]);
            $idCargoMaestro = $stmtIC->fetchColumn();
        }
        
        // Buscar registros candidatos en la base de datos que correspondan a este administrativo
        $candidatos = [];
        foreach ($empleadosBD as $emp) {
            $nombreBDNorm = normalizarNombreSync($emp['nombre_completo']);
            $palabrasBD = array_filter(explode(' ', $nombreBDNorm), function($w) { return strlen($w) > 2; });
            
            // Buscar coincidencia por documento/reloj
            $matchId = (
                $emp['documento'] === $docMaestro || 
                $emp['id_reloj'] === $docMaestro ||
                (is_numeric($emp['documento']) && is_numeric($docMaestro) && (int)$emp['documento'] === (int)$docMaestro)
            );
            
            // Buscar coincidencia flexible por nombre
            similar_text($nombreMaestroNorm, $nombreBDNorm, $percent);
            $intersect = array_intersect($palabrasBD, $palabrasMaestro);
            
            $matchNombre = false;
            if ($percent >= 75) {
                $matchNombre = true;
            } elseif (count($intersect) >= 2 && (count($intersect) == count($palabrasMaestro) || count($intersect) == count($palabrasBD))) {
                $matchNombre = true;
            }
            
            if ($matchId || $matchNombre) {
                $candidatos[] = $emp;
            }
        }
        
        if (empty($candidatos)) {
            // No existe el empleado en la base de datos, lo creamos
            $nombreFmt = mb_convert_case($nombreMaestro, MB_CASE_TITLE, "UTF-8");
            $stmtIns = $pdo->prepare("INSERT INTO empleados (documento, nombre_completo, id_cargo, estado) VALUES (?, ?, ?, 'activo') RETURNING id");
            $stmtIns->execute([$docMaestro, $nombreFmt, $idCargoMaestro]);
            $idNuevo = $stmtIns->fetchColumn();
            
            // Registrar en empleado_relojes
            $stmtRel = $pdo->prepare("INSERT INTO empleado_relojes (id_empleado, id_reloj) VALUES (?, ?)");
            $stmtRel->execute([$idNuevo, $docMaestro]);
            
            echo "Empleado del maestro creado: $nombreFmt | Doc: $docMaestro | Cargo: $cargoMaestro\n";
            
            // Recargar empleadosBD para reflejar el cambio en próximas iteraciones
            $stmtEmpAll = $pdo->query("SELECT e.id, e.nombre_completo, e.documento, e.id_reloj, e.id_cargo, c.nombre as cargo_nom 
                                       FROM empleados e
                                       LEFT JOIN cargos c ON e.id_cargo = c.id");
            $empleadosBD = $stmtEmpAll->fetchAll();
            continue;
        }
        
        // Identificar el empleado principal (aquel que tiene el documento del maestro o el ID más bajo de entre los válidos)
        $principal = null;
        $secundarios = [];
        
        foreach ($candidatos as $cand) {
            if ($cand['documento'] === $docMaestro) {
                $principal = $cand;
                break;
            }
        }
        
        if (!$principal) {
            // Si ninguno tiene el documento del maestro, el que tenga nombre más largo o completo es el principal
            usort($candidatos, function($a, $b) {
                return strlen($b['nombre_completo']) - strlen($a['nombre_completo']);
            });
            $principal = $candidatos[0];
        }
        
        foreach ($candidatos as $cand) {
            if ($cand['id'] !== $principal['id']) {
                $secundarios[] = $cand;
            }
        }
        
        $idPrincipal = $principal['id'];
        
        // Actualizar datos del principal si es necesario
        $nombrePrincipalCorrecto = mb_convert_case($nombreMaestro, MB_CASE_TITLE, "UTF-8");
        $actualizarPrincipal = false;
        $updateFields = [];
        $updateParams = [];
        
        if ($principal['nombre_completo'] !== $nombrePrincipalCorrecto) {
            $updateFields[] = "nombre_completo = ?";
            $updateParams[] = $nombrePrincipalCorrecto;
            $actualizarPrincipal = true;
        }
        if ($principal['documento'] !== $docMaestro) {
            $updateFields[] = "documento = ?";
            $updateParams[] = $docMaestro;
            $actualizarPrincipal = true;
        }
        if ($principal['id_cargo'] !== $idCargoMaestro) {
            $updateFields[] = "id_cargo = ?";
            $updateParams[] = $idCargoMaestro;
            $actualizarPrincipal = true;
            $cargos_corregidos++;
        }
        
        if ($actualizarPrincipal) {
            $updateParams[] = $idPrincipal;
            $sqlUp = "UPDATE empleados SET " . implode(', ', $updateFields) . " WHERE id = ?";
            $pdo->prepare($sqlUp)->execute($updateParams);
        }
        
        // Asegurar que el documento del maestro está en la tabla empleado_relojes para el principal
        $stmtRelCheck = $pdo->prepare("SELECT 1 FROM empleado_relojes WHERE id_empleado = ? AND id_reloj = ?");
        $stmtRelCheck->execute([$idPrincipal, $docMaestro]);
        if (!$stmtRelCheck->fetchColumn()) {
            $pdo->prepare("INSERT INTO empleado_relojes (id_empleado, id_reloj) VALUES (?, ?)")->execute([$idPrincipal, $docMaestro]);
            $relojes_vinculados++;
        }
        
        // Si el documento anterior del principal era un ID de reloj numérico diferente, vincularlo también
        if ($principal['documento'] !== $docMaestro && !empty($principal['documento']) && is_numeric($principal['documento'])) {
            $stmtRelCheck2 = $pdo->prepare("SELECT 1 FROM empleado_relojes WHERE id_empleado = ? AND id_reloj = ?");
            $stmtRelCheck2->execute([$idPrincipal, $principal['documento']]);
            if (!$stmtRelCheck2->fetchColumn()) {
                $pdo->prepare("INSERT INTO empleado_relojes (id_empleado, id_reloj) VALUES (?, ?)")->execute([$idPrincipal, $principal['documento']]);
                $relojes_vinculados++;
            }
        }
        
        // Fusionar registros secundarios si los hay
        foreach ($secundarios as $sec) {
            $idSecundario = $sec['id'];
            echo "Fusionando duplicado: '{$sec['nombre_completo']}' (ID: $idSecundario) -> '{$nombrePrincipalCorrecto}' (ID: $idPrincipal)\n";
            
            // 1. Vincular el ID de reloj o documento del secundario al principal
            if (!empty($sec['documento'])) {
                $pdo->prepare("INSERT INTO empleado_relojes (id_empleado, id_reloj) VALUES (?, ?) ON CONFLICT DO NOTHING")
                    ->execute([$idPrincipal, $sec['documento']]);
            }
            if (!empty($sec['id_reloj'])) {
                $pdo->prepare("INSERT INTO empleado_relojes (id_empleado, id_reloj) VALUES (?, ?) ON CONFLICT DO NOTHING")
                    ->execute([$idPrincipal, $sec['id_reloj']]);
            }
            
            // Mover registros de empleado_relojes
            $pdo->prepare("UPDATE empleado_relojes SET id_empleado = ? WHERE id_empleado = ?")
                ->execute([$idPrincipal, $idSecundario]);
            
            // 2. Fusionar marcas de asistencia
            // Obtener fechas de marcas del secundario
            $stmtAsistSec = $pdo->prepare("SELECT * FROM asistencia WHERE id_empleado = ?");
            $stmtAsistSec->execute([$idSecundario]);
            $marcasSec = $stmtAsistSec->fetchAll();
            
            foreach ($marcasSec as $mSec) {
                $fecha = $mSec['fecha'];
                
                // Verificar si el principal tiene marca en esta misma fecha
                $stmtAsistPri = $pdo->prepare("SELECT * FROM asistencia WHERE id_empleado = ? AND fecha = ?");
                $stmtAsistPri->execute([$idPrincipal, $fecha]);
                $mPri = $stmtAsistPri->fetch();
                
                if ($mPri) {
                    // Ambos tienen marca en esa fecha. Fusionar las horas de forma inteligente.
                    $e1 = $mPri['hora_e1'] ?: $mSec['hora_e1'];
                    $s1 = $mPri['hora_s1'] ?: $mSec['hora_s1'];
                    $e2 = $mPri['hora_e2'] ?: $mSec['hora_e2'];
                    $s2 = $mPri['hora_s2'] ?: $mSec['hora_s2'];
                    
                    $dispE = $mPri['dispositivo_entrada'] ?: $mSec['dispositivo_entrada'];
                    $dispS = $mPri['dispositivo_salida'] ?: $mSec['dispositivo_salida'];
                    
                    // Actualizar el principal y borrar el secundario
                    $stmtUpAsist = $pdo->prepare("UPDATE asistencia SET 
                        hora_e1 = ?, hora_s1 = ?, hora_e2 = ?, hora_s2 = ?, 
                        dispositivo_entrada = ?, dispositivo_salida = ? 
                        WHERE id = ?");
                    $stmtUpAsist->execute([$e1, $s1, $e2, $s2, $dispE, $dispS, $mPri['id']]);
                    
                    $pdo->prepare("DELETE FROM asistencia WHERE id = ?")->execute([$mSec['id']]);
                } else {
                    // Solo el secundario tiene marca. Actualizar id_empleado al principal.
                    $pdo->prepare("UPDATE asistencia SET id_empleado = ? WHERE id = ?")->execute([$idPrincipal, $mSec['id']]);
                }
            }
            
            // 3. Mover novedades
            $pdo->prepare("UPDATE novedades SET id_empleado = ? WHERE id_empleado = ?")->execute([$idPrincipal, $idSecundario]);
            
            // 4. Mover horarios semanales si el principal no tiene
            $stmtHPSec = $pdo->prepare("SELECT COUNT(*) FROM horarios_semanales WHERE id_empleado = ?");
            $stmtHPSec->execute([$idPrincipal]);
            if ($stmtHPSec->fetchColumn() == 0) {
                $pdo->prepare("UPDATE horarios_semanales SET id_empleado = ? WHERE id_empleado = ?")->execute([$idPrincipal, $idSecundario]);
            } else {
                $pdo->prepare("DELETE FROM horarios_semanales WHERE id_empleado = ?")->execute([$idSecundario]);
            }
            
            // 5. Eliminar el secundario
            $pdo->prepare("DELETE FROM empleados WHERE id = ?")->execute([$idSecundario]);
            $fusionados++;
        }
    }
    
    // 3. Modificar a cualquier otra persona que tenga "Jefe(A) Tic" o "Jefe de Ti" pero no sea el Jefe de TI real
    // El Jefe de TI real tiene el documento "022560" (Edinson Andrés Hernández Toscano)
    $stmtJefe = $pdo->prepare("SELECT id FROM cargos WHERE LOWER(nombre) = LOWER('Jefe(A) Tic') OR LOWER(nombre) = LOWER('Jefe de Ti')");
    $stmtJefe->execute();
    $cargoJefeIds = $stmtJefe->fetchAll(PDO::FETCH_COLUMN);
    
    if (!empty($cargoJefeIds)) {
        $placeholders = implode(',', array_fill(0, count($cargoJefeIds), '?'));
        
        // Buscar empleados con estos cargos y que NO tengan el documento "022560"
        $sqlNonJefes = "SELECT id, nombre_completo, documento, id_cargo 
                        FROM empleados 
                        WHERE id_cargo IN ($placeholders) AND documento != '022560'";
        $stmtNonJefes = $pdo->prepare($sqlNonJefes);
        $stmtNonJefes->execute($cargoJefeIds);
        $nonJefes = $stmtNonJefes->fetchAll();
        
        foreach ($nonJefes as $nj) {
            // Actualizar su cargo a "Administrativo"
            $stmtUp = $pdo->prepare("UPDATE empleados SET id_cargo = ? WHERE id = ?");
            $stmtUp->execute([$idCargoAdministrativo, $nj['id']]);
            echo "Cargo corregido a Administrativo por no ser Jefe de TI: '{$nj['nombre_completo']}' (Doc: {$nj['documento']})\n";
            $cargos_corregidos++;
        }
    }
    
    $pdo->commit();
    
    echo "\n=== PROCESO DE SANEAMIENTO COMPLETADO ===\n";
    echo "Empleados duplicados fusionados y eliminados: $fusionados\n";
    echo "Cargos corregidos al valor de nómina o Administrativo: $cargos_corregidos\n";
    echo "IDs de reloj biométrico vinculados: $relojes_vinculados\n\n";

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo "\n❌ ERROR CRÍTICO: " . $e->getMessage() . "\n";
}

if (php_sapi_name() !== 'cli') {
    echo "</pre>";
}
?>

<script>
console.log(
  "%c Desarrollado por Keiner Daniel Bautista Angarita para la Universidad Cooperativa de Colombia sede Bucaramanga 2026", 
  "background: #222; color: #7e01bcff; font-size: 20px; font-weight: bold;"
);
</script>
