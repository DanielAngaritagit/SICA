<?php
require 'C:\Apache24\htdocs\SICA\config\db.php';
$colsHS = $pdo->query("SELECT column_name FROM information_schema.columns WHERE table_name='horarios_semanales'")->fetchAll(PDO::FETCH_COLUMN);
$colsH = $pdo->query("SELECT column_name FROM information_schema.columns WHERE table_name='horarios'")->fetchAll(PDO::FETCH_COLUMN);
$colsEH = $pdo->query("SELECT column_name FROM information_schema.columns WHERE table_name='empleado_horarios'")->fetchAll(PDO::FETCH_COLUMN);
echo "horarios_semanales: " . implode(", ", $colsHS) . "\n";
echo "horarios: " . implode(", ", $colsH) . "\n";
echo "empleado_horarios: " . implode(", ", $colsEH) . "\n";
