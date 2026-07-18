<?php
require_once '../config/db.php';
$stmt = $pdo->query("SELECT column_name FROM information_schema.columns WHERE table_name = 'asistencia'");
echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
