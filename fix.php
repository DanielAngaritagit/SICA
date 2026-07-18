<?php
// Configuración de conexión (Ajusta los datos si usas otra contraseña de postgres)
$host = "localhost";
$db = "sica_db";
$user = "postgres";
$pass = "tu_contraseña_de_postgres"; 

try {
    $dsn = "pgsql:host=$host;port=5432;dbname=$db;";
    $pdo = new PDO($dsn, $user, $pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);

    // Generamos el hash usando el algoritmo exacto de PHP de tu servidor
    $nueva_clave = "Ant0n3lla*35";
    $hash_nativo = password_hash($nueva_clave, PASSWORD_BCRYPT);

    // Actualizamos la base de datos
    $sql = "UPDATE usuarios SET password = :password WHERE id = 1";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':password' => $hash_nativo]);

    echo "¡Contraseña actualizada con éxito usando el hash nativo del servidor!";
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}