<?php
require_once __DIR__ . '/../includes/helpers.php';

function test_calc($name, $asistencia, $horario) {
    $res = calcular_estado_asistencia($asistencia, $horario);
    echo "Test: $name\n";
    echo "Estados: " . implode(', ', $res['estados']) . "\n";
    echo "Retraso AM: " . $res['minutos_am'] . " min\n";
    echo "Retraso PM: " . $res['minutos_pm'] . " min\n";
    echo "-----------------------------------\n";
}

$horario = [
    'entrada_am' => '08:00:00',
    'salida_am' => '12:00:00',
    'entrada_pm' => '14:00:00',
    'salida_pm' => '18:00:00'
];

// 1. A Tiempo
test_calc("A Tiempo Total", [
    'hora_e1' => '08:00:00', 'hora_s1' => '12:00:00',
    'hora_e2' => '14:00:00', 'hora_s2' => '18:00:00'
], $horario);

// 2. Retraso AM
test_calc("Retraso AM (5 min)", [
    'hora_e1' => '08:05:00', 'hora_s1' => '12:00:00',
    'hora_e2' => '14:00:00', 'hora_s2' => '18:00:00'
], $horario);

// 3. Incompleta (Falta salida)
test_calc("Incompleta (Sin salida)", [
    'hora_e1' => '08:00:00', 'hora_s1' => '00:00:00',
    'hora_e2' => '14:00:00', 'hora_s2' => '18:00:00'
], $horario);

// 4. Retraso e Incompleta
test_calc("Retraso e Incompleta", [
    'hora_e1' => '08:10:00', 'hora_s1' => '00:00:00',
    'hora_e2' => '14:00:00', 'hora_s2' => '18:00:00'
], $horario);

// 5. Ausencia
test_calc("Ausencia", [
    'hora_e1' => '', 'hora_s1' => '',
    'hora_e2' => '', 'hora_s2' => ''
], $horario);
