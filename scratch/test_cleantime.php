<?php
ini_set('memory_limit', '2048M');
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'config/db.php';
require_once 'lib/SimpleXLSX.php';

function cleanTimeTemp($t) {
    if (empty($t)) return null;
    $t = trim($t);
    $t = str_replace('1970-01-01 ', '', $t);
    if (preg_match('/12:?00\s*m\.?/i', $t)) return "12:00:00";
    $t = str_replace(['a.m.', 'p.m.', 'a.m', 'p.m'], ['am', 'pm', 'am', 'pm'], strtolower($t));
    $timestamp = strtotime(trim($t));
    return $timestamp ? date('H:i:s', $timestamp) : null;
}

$target_file = __DIR__ . '/uploads/20260408_153315_2610_Formato horarios permanencia_Diigenciado.xlsx';
if ($xlsx = \Shuchkin\SimpleXLSX::parse($target_file)) {
    $rows = $xlsx->rows();
    foreach ($rows as $idx => $data) {
        if ($idx < 5) continue;
        if ($idx > 10) break;
        
        $clean_data = array_map(function($v) {
            $v = trim(strval($v));
            return (strpos($v, "'") === 0) ? substr($v, 1) : $v;
        }, $data);

        $te1 = $clean_data[4] ?? null;
        $ts1 = $clean_data[5] ?? null;
        $te2 = $clean_data[6] ?? null;
        $ts2 = $clean_data[7] ?? null;
        
        echo "Row $idx RAW: E1='$te1', S1='$ts1', E2='$te2', S2='$ts2'\n";
        echo "Row $idx CLN: " . cleanTimeTemp($te1) . " / " . cleanTimeTemp($ts1) . "\n";
    }
} else {
    echo "NO PARSE\n";
}
