<?php
try {
    $pdoSica = new PDO("pgsql:host=localhost;port=5432;dbname=sica_db", "postgres", "Msi06022006");
    $stmt = $pdoSica->query("SELECT * FROM usuarios");
    echo "USERS IN sica_db.usuarios:\n";
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        print_r($row);
    }
} catch (Exception $e) {
    echo "Sica DB Error: " . $e->getMessage() . "\n";
}

try {
    $pdoEventos = new PDO("pgsql:host=localhost;port=5432;dbname=Ucc_Eventos", "postgres", "Msi06022006");
    $stmt = $pdoEventos->query("SELECT * FROM usuarios");
    echo "USERS IN Ucc_Eventos.usuarios:\n";
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        print_r($row);
    }
} catch (Exception $e) {
    echo "Ucc_Eventos DB Error: " . $e->getMessage() . "\n";
}
