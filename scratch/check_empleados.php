<?php
require_once 'config/db.php';

function listColumns($pdo, $table) {
    echo "Columns for table '$table':\n";
    $stmt = $pdo->prepare("SELECT column_name, data_type, character_maximum_length FROM information_schema.columns WHERE table_name = ? ORDER BY ordinal_position");
    $stmt->execute([$table]);
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        echo "- " . $row['column_name'] . " (" . $row['data_type'] . ($row['character_maximum_length'] ? "(".$row['character_maximum_length'].")" : "") . ")\n";
    }
    echo "\n";
}

listColumns($pdo, 'empleados');
?>
