<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

header('Content-Type: text/plain');

try {
    $pdo = getConnection();
    
    // Check Engine and Create options for tables
    $tables = ['agendamientos', 'colegios', 'usuarios', 'cupos', 'calificaciones', 'preinscripciones'];
    
    foreach ($tables as $table) {
        try {
            $stmt = $pdo->query("SHOW TABLE STATUS LIKE '$table'");
            $status = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($status) {
                echo "Table: $table\n";
                echo "Engine: " . $status['Engine'] . "\n";
                echo "Collation: " . $status['Collation'] . "\n";
                echo "-------------------\n";
                
                // Show Create Table
                $stmtCreate = $pdo->query("SHOW CREATE TABLE $table");
                $create = $stmtCreate->fetch(PDO::FETCH_ASSOC);
                echo "Create Syntax:\n" . $create['Create Table'] . "\n\n";
            } else {
                echo "Table $table not found.\n\n";
            }
        } catch (PDOException $e) {
            echo "Error checking $table: " . $e->getMessage() . "\n\n";
        }
    }
    
} catch (PDOException $e) {
    echo "Connection failed: " . $e->getMessage();
}
?>
