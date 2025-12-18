<?php
require_once 'config/database.php';

$pdo = getConnection();

echo "=== DIAGNÓSTICO ESPECÍFICO: ALBERTH ===\n";

// 1. Buscar usuario Alberth
$alberth_users = $pdo->query("SELECT id, nombre, email, username, rol FROM usuarios WHERE nombre LIKE '%Alberth%' OR email LIKE '%alberth%'")->fetchAll();
echo "USUARIOS ENCONTRADOS (" . count($alberth_users) . "):\n";
foreach ($alberth_users as $u) {
    echo "- ID: {$u['id']}, Nombre: {$u['nombre']}, Email: {$u['email']}\n";
}

// 2. Buscar solicitudes de Alberth (por nombre de estudiante)
$alberth_requests = $pdo->query("SELECT id, nombre_estudiante, email_acudiente, usuario_id, fecha_solicitud FROM agendamientos WHERE nombre_estudiante LIKE '%Alberth%'")->fetchAll();
echo "\nSOLICITUDES ENCONTRADAS POR NOMBRE DE ESTUDIANTE (" . count($alberth_requests) . "):\n";
foreach ($alberth_requests as $r) {
    echo "- ID: {$r['id']}, Estudiante: {$r['nombre_estudiante']}, Email Acudiente: {$r['email_acudiente']}, Usuario ID: " . ($r['usuario_id'] ?? 'NULL') . "\n";
}

echo "\n---------------------------------------------------\n";

echo "=== ANÁLISIS DE PURGA DE DATOS ===\n";

// 1. Usuarios Test / Basura
$test_users = $pdo->query("SELECT COUNT(*) FROM usuarios WHERE email LIKE '%test%' OR email LIKE '%example%' OR username LIKE '%test%'")->fetchColumn();
echo "1. Usuarios potenciales de prueba/basura ('test', 'example'): $test_users\n";

// 2. Agendamientos huérfanos (sin usuario y sin email válido en usuarios)
$orphans = $pdo->query("
    SELECT COUNT(*) 
    FROM agendamientos a 
    LEFT JOIN usuarios u ON a.usuario_id = u.id 
    WHERE a.usuario_id IS NULL 
    AND NOT EXISTS (SELECT 1 FROM usuarios u2 WHERE LOWER(u2.email) = LOWER(a.email_acudiente))
")->fetchColumn();
echo "2. Agendamientos totalmente huérfanos (sin usuario_id y sin coincidencia de email): $orphans\n";

// 3. Preinscripciones huérfanas
$orphans_pre = $pdo->query("
    SELECT COUNT(*) 
    FROM preinscripciones p
    LEFT JOIN usuarios u ON p.usuario_id = u.id 
    WHERE p.usuario_id IS NULL 
    AND NOT EXISTS (SELECT 1 FROM usuarios u2 WHERE LOWER(u2.email) = LOWER(p.email_acudiente))
")->fetchColumn();
echo "3. Preinscripciones totalmente huérfanas: $orphans_pre\n";

// 4. Colegios sin actividad (sin solicitudes ni cupos configurados)
$unused_schools = $pdo->query("
    SELECT COUNT(*) 
    FROM colegios c
    LEFT JOIN agendamientos a ON c.id = a.colegio_id
    LEFT JOIN preinscripciones p ON c.id = p.colegio_id
    WHERE a.id IS NULL AND p.id IS NULL
")->fetchColumn();
echo "4. Colegios sin ninguna solicitud asociada: $unused_schools\n";

?>
