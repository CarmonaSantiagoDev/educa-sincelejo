<?php
require_once 'config/database.php';

echo "=== CHECKING DATABASE STRUCTURE ===\n\n";

$pdo = getConnection();
if (!$pdo) {
    die("No se pudo conectar a la base de datos\n");
}

// Get all tables
$tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);

foreach ($tables as $table) {
    echo "\n=== TABLE: $table ===\n";
    $cols = $pdo->query("DESCRIBE $table")->fetchAll();
    foreach ($cols as $col) {
        echo sprintf("  %-30s %-20s %-10s %-10s %s\n", 
            $col['Field'], 
            $col['Type'], 
            $col['Null'], 
            $col['Key'], 
            $col['Default'] ?? 'NULL'
        );
    }
    
    // Count records
    $count = $pdo->query("SELECT COUNT(*) FROM $table")->fetchColumn();
    echo "  Total records: $count\n";
}

// Check specific issues
echo "\n\n=== CHECKING SPECIFIC ISSUES ===\n\n";

// 1. Check agendamientos with and without usuario_id
echo "1. AGENDAMIENTOS:\n";
$agendamientos_con_usuario = $pdo->query("SELECT COUNT(*) FROM agendamientos WHERE usuario_id IS NOT NULL")->fetchColumn();
$agendamientos_sin_usuario = $pdo->query("SELECT COUNT(*) FROM agendamientos WHERE usuario_id IS NULL")->fetchColumn();
echo "   - Con usuario_id: $agendamientos_con_usuario\n";
echo "   - Sin usuario_id: $agendamientos_sin_usuario\n";

// 2. Check preinscripciones with and without usuario_id
echo "\n2. PREINSCRIPCIONES:\n";
$preinscripciones_con_usuario = $pdo->query("SELECT COUNT(*) FROM preinscripciones WHERE usuario_id IS NOT NULL")->fetchColumn();
$preinscripciones_sin_usuario = $pdo->query("SELECT COUNT(*) FROM preinscripciones WHERE usuario_id IS NULL")->fetchColumn();
echo "   - Con usuario_id: $preinscripciones_con_usuario\n";
echo "   - Sin usuario_id: $preinscripciones_sin_usuario\n";

// 3. Check usuarios
echo "\n3. USUARIOS:\n";
$usuarios = $pdo->query("SELECT id, username, email, rol FROM usuarios")->fetchAll();
foreach ($usuarios as $user) {
    echo "   - ID: {$user['id']}, Username: {$user['username']}, Email: {$user['email']}, Rol: {$user['rol']}\n";
}

// 4. Check old requests without usuario_id
echo "\n4. OLD REQUESTS WITHOUT usuario_id:\n";
echo "   Agendamientos sin usuario_id:\n";
$old_agendamientos = $pdo->query("SELECT id, email_acudiente, nombre_estudiante, fecha_solicitud FROM agendamientos WHERE usuario_id IS NULL LIMIT 5")->fetchAll();
foreach ($old_agendamientos as $ag) {
    echo "     - ID: {$ag['id']}, Email: {$ag['email_acudiente']}, Estudiante: {$ag['nombre_estudiante']}, Fecha: {$ag['fecha_solicitud']}\n";
}

echo "\n   Preinscripciones sin usuario_id:\n";
$old_preinscripciones = $pdo->query("SELECT id, email_acudiente, nombre_estudiante, fecha_solicitud FROM preinscripciones WHERE usuario_id IS NULL LIMIT 5")->fetchAll();
foreach ($old_preinscripciones as $pre) {
    echo "     - ID: {$pre['id']}, Email: {$pre['email_acudiente']}, Estudiante: {$pre['nombre_estudiante']}, Fecha: {$pre['fecha_solicitud']}\n";
}

// 5. Check if emails match between old requests and users
echo "\n5. MATCHING EMAILS BETWEEN OLD REQUESTS AND USERS:\n";
$matching_agendamientos = $pdo->query("
    SELECT a.id, a.email_acudiente, u.id as user_id, u.email as user_email
    FROM agendamientos a
    JOIN usuarios u ON a.email_acudiente = u.email
    WHERE a.usuario_id IS NULL
")->fetchAll();
echo "   Agendamientos que deberían tener usuario_id: " . count($matching_agendamientos) . "\n";
foreach ($matching_agendamientos as $match) {
    echo "     - Agendamiento ID: {$match['id']}, Email: {$match['email_acudiente']}, User ID: {$match['user_id']}\n";
}

$matching_preinscripciones = $pdo->query("
    SELECT p.id, p.email_acudiente, u.id as user_id, u.email as user_email
    FROM preinscripciones p
    JOIN usuarios u ON p.email_acudiente = u.email
    WHERE p.usuario_id IS NULL
")->fetchAll();
echo "\n   Preinscripciones que deberían tener usuario_id: " . count($matching_preinscripciones) . "\n";
foreach ($matching_preinscripciones as $match) {
    echo "     - Preinscripción ID: {$match['id']}, Email: {$match['email_acudiente']}, User ID: {$match['user_id']}\n";
}

echo "\n\n=== DONE ===\n";
?>
