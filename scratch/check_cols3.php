<?php
require 'C:\Apache24\htdocs\SICA\config\db.php';
$q = $pdo->query("SELECT table_schema, column_name FROM information_schema.columns WHERE table_name='horarios_semanales'");
print_r($q->fetchAll(PDO::FETCH_ASSOC));
