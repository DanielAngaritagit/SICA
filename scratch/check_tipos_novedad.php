<?php
require 'C:\Apache24\htdocs\SICA\config\db.php';
$cols = $pdo->query("SELECT column_name FROM information_schema.columns WHERE table_name='tipos_novedad'")->fetchAll(PDO::FETCH_COLUMN);
echo "tipos_novedad: " . implode(", ", $cols) . "\n";
