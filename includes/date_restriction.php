<?php
/**
 * @project     SICA - Sistema Integrado de Control de Asistencia
 * @author      Keiner Daniel Bautista Angarita
 * @version     1.0.0
 * @description Restricción de fechas en inputs basados en registros de asistencia
 * @license     UCC - Universidad Cooperativa de Colombia sede Bucaramanga
 * @year        2026
 */

require_once __DIR__ . '/../config/db.php';

try {
    // Obtener todas las fechas distintas en formato YYYY-MM-DD que tengan al menos un registro de asistencia
    $stmtFechas = $pdo->query("SELECT DISTINCT DATE(fecha) as fecha FROM asistencia ORDER BY fecha ASC");
    $fechas_validas = $stmtFechas->fetchAll(PDO::FETCH_COLUMN);
    $json_fechas = json_encode($fechas_validas);
} catch (PDOException $e) {
    $json_fechas = '[]';
}
?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const validDates = <?php echo $json_fechas; ?>;
    
    if (validDates.length > 0) {
        const minDate = validDates[0];
        const maxDate = validDates[validDates.length - 1];
        
        const dateInputs = document.querySelectorAll('input[type="date"].restrict-dates');
        
        dateInputs.forEach(input => {
            // Establecer límites generales
            input.setAttribute('min', minDate);
            input.setAttribute('max', maxDate);
            
            let lastValidValue = input.value;

            const parseTimestamp = (value) => {
                if (!value) return null;
                const date = new Date(value);
                return isNaN(date.getTime()) ? null : date.getTime();
            };

            // Si el valor inicial no es válido, intentar usar la fecha válida más cercana
            if (lastValidValue && !validDates.includes(lastValidValue)) {
                const currentTs = parseTimestamp(lastValidValue);
                let closest = maxDate;
                if (currentTs !== null) {
                    for (let i = validDates.length - 1; i >= 0; i--) {
                        const ts = parseTimestamp(validDates[i]);
                        if (ts !== null && ts <= currentTs) {
                            closest = validDates[i];
                            break;
                        }
                    }
                }
                if (!closest || parseTimestamp(closest) === null) {
                    closest = minDate;
                }
                input.value = closest;
                lastValidValue = closest;
            }

            input.addEventListener('change', async function() {
                const normalizedValue = this.value ? this.value.trim() : '';
                const currentTs = parseTimestamp(normalizedValue);
                const minTs = parseTimestamp(minDate);
                const maxTs = parseTimestamp(maxDate);

                if (normalizedValue && (!validDates.includes(normalizedValue) || currentTs === null || currentTs < minTs || currentTs > maxTs)) {
                    if (currentTs !== null && currentTs < minTs) {
                        this.value = minDate;
                        lastValidValue = minDate;
                    } else if (currentTs !== null && currentTs > maxTs) {
                        this.value = maxDate;
                        lastValidValue = maxDate;
                    } else {
                        await SicaModal.alert('Fecha sin registros', 'No existen reportes de asistencia para la fecha seleccionada (' + normalizedValue + '). Por favor, elija una fecha donde haya registros.');
                        this.value = lastValidValue;
                    }
                } else {
                    lastValidValue = normalizedValue; // Actualizar valor válido
                }
            });
        });
    }
});
</script>
