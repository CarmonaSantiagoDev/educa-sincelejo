<?php
require_once 'config/database.php';
$pdo = getConnection();

echo "=== DATOS DE YULISA ===\n";
// Buscar usuario
$usuarios = $pdo->query("SELECT * FROM usuarios WHERE nombre LIKE '%Yulisa%' OR email LIKE '%Yulisa%'")->fetchAll();

if (empty($usuarios)) {
    echo "No se encontró ningún usuario con nombre o email 'Yulisa'.\n";
} else {
    foreach ($usuarios as $u) {
        echo "ID: {$u['id']}, Nombre: {$u['nombre']}, Email: {$u['email']}\n";
        
        // Buscar Solicitudes
        echo "-- Solicitudes de {$u['nombre']} --\n";
        
        // Agendamientos
        $ag = $pdo->prepare("SELECT id, nombre_estudiante, estado, fecha_visita FROM agendamientos WHERE usuario_id = ? OR email_acudiente = ?");
        $ag->execute([$u['id'], $u['email']]);
        $ag_rows = $ag->fetchAll();
        echo "Agendamientos (" . count($ag_rows) . "):\n";
        foreach ($ag_rows as $row) {
            echo "  [{$row['id']}] Estudiante: '{$row['nombre_estudiante']}' | Estado: {$row['estado']} | Visita: {$row['fecha_visita']}\n";
        }

        // Preinscripciones
        $pre = $pdo->prepare("SELECT id, nombre_estudiante, estado, fecha_revision FROM preinscripciones WHERE usuario_id = ? OR email_acudiente = ?");
        $pre->execute([$u['id'], $u['email']]);
        $pre_rows = $pre->fetchAll();
        echo "Preinscripciones (" . count($pre_rows) . "):\n";
        foreach ($pre_rows as $row) {
            echo "  [{$row['id']}] Estudiante: '{$row['nombre_estudiante']}' | Estado: {$row['estado']} | Revisión: {$row['fecha_revision']}\n";
        }
        echo "\n";
    }
}
?>
