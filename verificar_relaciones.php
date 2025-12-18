<?php
require_once 'config/database.php';

try {
    $pdo = getConnection();

    echo "=== ESTRUCTURA AGENDAMIENTOS ===\n";
    $result = $pdo->query('DESCRIBE agendamientos');
    while ($row = $result->fetch(PDO::FETCH_ASSOC)) {
        echo $row['Field'] . ' - ' . $row['Type'] . ' - ' . $row['Null'] . ' - ' . $row['Key'] . "\n";
    }

    echo "\n=== ESTRUCTURA PREINSCRIPCIONES ===\n";
    $result = $pdo->query('DESCRIBE preinscripciones');
    while ($row = $result->fetch(PDO::FETCH_ASSOC)) {
        echo $row['Field'] . ' - ' . $row['Type'] . ' - ' . $row['Null'] . ' - ' . $row['Key'] . "\n";
    }

    echo "\n=== CLAVES FORÁNEAS ===\n";
    $result = $pdo->query("SELECT TABLE_NAME, COLUMN_NAME, REFERENCED_TABLE_NAME, REFERENCED_COLUMN_NAME FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND REFERENCED_TABLE_NAME IS NOT NULL ORDER BY TABLE_NAME");
    while ($row = $result->fetch(PDO::FETCH_ASSOC)) {
        echo $row['TABLE_NAME'] . '.' . $row['COLUMN_NAME'] . ' -> ' . $row['REFERENCED_TABLE_NAME'] . '.' . $row['REFERENCED_COLUMN_NAME'] . "\n";
    }

    echo "\n=== DATOS DE PRUEBA ===\n";

    // Verificar si hay registros con usuario_id
    $result = $pdo->query("SELECT COUNT(*) as total FROM agendamientos WHERE usuario_id IS NOT NULL");
    $row = $result->fetch(PDO::FETCH_ASSOC);
    echo "Agendamientos con usuario_id: " . $row['total'] . "\n";

    $result = $pdo->query("SELECT COUNT(*) as total FROM preinscripciones WHERE usuario_id IS NOT NULL");
    $row = $result->fetch(PDO::FETCH_ASSOC);
    echo "Preinscripciones con usuario_id: " . $row['total'] . "\n";

    // Verificar usuarios visitantes
    $result = $pdo->query("SELECT COUNT(*) as total FROM usuarios WHERE rol = 'visitante'");
    $row = $result->fetch(PDO::FETCH_ASSOC);
    echo "Usuarios visitantes: " . $row['total'] . "\n";

} catch (Exception $e) {
    echo 'Error: ' . $e->getMessage();
}
?>