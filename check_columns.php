<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

try {
    $pdo = getConnection();
    $result = $pdo->query('DESCRIBE preinscripciones');
    $columns = $result->fetchAll(PDO::FETCH_COLUMN);
    echo 'Columnas en preinscripciones: ' . implode(', ', $columns) . PHP_EOL;

    // También verificar agendamientos para comparar
    $result2 = $pdo->query('DESCRIBE agendamientos');
    $columns2 = $result2->fetchAll(PDO::FETCH_COLUMN);
    echo 'Columnas en agendamientos: ' . implode(', ', $columns2) . PHP_EOL;
} catch (Exception $e) {
    echo 'Error: ' . $e->getMessage() . PHP_EOL;
}
?>