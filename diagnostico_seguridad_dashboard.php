<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

// Buscar automáticamente el usuario Alberth
$usuario_alberth = getRows("SELECT id, nombre, email FROM usuarios WHERE email LIKE '%alberth%' OR nombre LIKE '%alberth%' LIMIT 1");

if (!empty($usuario_alberth)) {
    $user_id_real = $usuario_alberth[0]['id'];
    $user_email_real = $usuario_alberth[0]['email'];
    $user_nombre_real = $usuario_alberth[0]['nombre'];
    echo "<p><strong>Usuario Alberth encontrado:</strong> ID={$user_id_real}, Email={$user_email_real}, Nombre={$user_nombre_real}</p>";
} else {
    // Fallback
    $user_id_real = 1;
    $user_email_real = 'alberth@example.com';
    $user_nombre_real = 'Alberth';
    echo "<p><strong>No se encontró usuario Alberth, usando fallback:</strong> ID={$user_id_real}, Email={$user_email_real}</p>";
}

// Simular sesión de Alberth
$_SESSION['user_id'] = $user_id_real;
$_SESSION['user_email'] = $user_email_real;
$_SESSION['user_role'] = 'visitante';

$user = [
    'id' => $_SESSION['user_id'],
    'nombre' => $user_nombre_real,
    'email' => $_SESSION['user_email']
];

echo "<h1>🔍 DIAGNÓSTICO DE SEGURIDAD - Dashboard Visitante</h1>";
echo "<h2>Usuario actual:</h2>";
echo "<ul>";
echo "<li><strong>ID:</strong> {$user['id']}</li>";
echo "<li><strong>Email:</strong> {$user['email']}</li>";
echo "</ul>";

// Verificar qué registros se obtienen con las consultas actuales
echo "<h2>📊 Registros obtenidos por las consultas SQL:</h2>";

// Agendamientos con usuario_id
$ag_con_usuario = getRows("SELECT a.id, a.nombre_estudiante, a.email_acudiente, a.usuario_id, a.estado,
                          u.nombre as usuario_nombre, u.email as usuario_email
                          FROM agendamientos a
                          LEFT JOIN usuarios u ON a.usuario_id = u.id
                          WHERE a.usuario_id = ?
                          ORDER BY a.fecha_solicitud DESC",
                          [$user['id']]);

echo "<h3>Agendamientos con usuario_id = {$user['id']}:</h3>";
if (empty($ag_con_usuario)) {
    echo "<p>No se encontraron registros</p>";
} else {
    echo "<table border='1'><tr><th>ID</th><th>Estudiante</th><th>Email Acudiente</th><th>Usuario ID</th><th>Usuario Email</th><th>Estado</th></tr>";
    foreach ($ag_con_usuario as $ag) {
        echo "<tr>";
        echo "<td>{$ag['id']}</td>";
        echo "<td>{$ag['nombre_estudiante']}</td>";
        echo "<td>{$ag['email_acudiente']}</td>";
        echo "<td>{$ag['usuario_id']}</td>";
        echo "<td>" . ($ag['usuario_email'] ?? 'N/A') . "</td>";
        echo "<td>{$ag['estado']}</td>";
        echo "</tr>";
    }
    echo "</table>";
}

// Agendamientos con email pero sin usuario_id
$ag_sin_usuario = getRows("SELECT a.id, a.nombre_estudiante, a.email_acudiente, a.usuario_id, a.estado
                          FROM agendamientos a
                          WHERE a.usuario_id IS NULL AND a.email_acudiente = ?
                          ORDER BY a.fecha_solicitud DESC",
                          [$user['email']]);

echo "<h3>Agendamientos con email = '{$user['email']}' y usuario_id IS NULL:</h3>";
if (empty($ag_sin_usuario)) {
    echo "<p>No se encontraron registros</p>";
} else {
    echo "<table border='1'><tr><th>ID</th><th>Estudiante</th><th>Email Acudiente</th><th>Usuario ID</th><th>Estado</th></tr>";
    foreach ($ag_sin_usuario as $ag) {
        echo "<tr>";
        echo "<td>{$ag['id']}</td>";
        echo "<td>{$ag['nombre_estudiante']}</td>";
        echo "<td>{$ag['email_acudiente']}</td>";
        echo "<td>{$ag['usuario_id']}</td>";
        echo "<td>{$ag['estado']}</td>";
        echo "</tr>";
    }
    echo "</table>";
}

// Hacer lo mismo para preinscripciones
$pre_con_usuario = getRows("SELECT p.id, p.nombre_estudiante, p.email_acudiente, p.usuario_id, p.estado,
                           u.nombre as usuario_nombre, u.email as usuario_email
                           FROM preinscripciones p
                           LEFT JOIN usuarios u ON p.usuario_id = u.id
                           WHERE p.usuario_id = ?
                           ORDER BY p.fecha_solicitud DESC",
                           [$user['id']]);

echo "<h3>Preinscripciones con usuario_id = {$user['id']}:</h3>";
if (empty($pre_con_usuario)) {
    echo "<p>No se encontraron registros</p>";
} else {
    echo "<table border='1'><tr><th>ID</th><th>Estudiante</th><th>Email Acudiente</th><th>Usuario ID</th><th>Usuario Email</th><th>Estado</th></tr>";
    foreach ($pre_con_usuario as $pre) {
        echo "<tr>";
        echo "<td>{$pre['id']}</td>";
        echo "<td>{$pre['nombre_estudiante']}</td>";
        echo "<td>{$pre['email_acudiente']}</td>";
        echo "<td>{$pre['usuario_id']}</td>";
        echo "<td>" . ($pre['usuario_email'] ?? 'N/A') . "</td>";
        echo "<td>{$pre['estado']}</td>";
        echo "</tr>";
    }
    echo "</table>";
}

$pre_sin_usuario = getRows("SELECT p.id, p.nombre_estudiante, p.email_acudiente, p.usuario_id, p.estado
                           FROM preinscripciones p
                           WHERE p.usuario_id IS NULL AND p.email_acudiente = ?
                           ORDER BY p.fecha_solicitud DESC",
                           [$user['email']]);

echo "<h3>Preinscripciones con email = '{$user['email']}' y usuario_id IS NULL:</h3>";
if (empty($pre_sin_usuario)) {
    echo "<p>No se encontraron registros</p>";
} else {
    echo "<table border='1'><tr><th>ID</th><th>Estudiante</th><th>Email Acudiente</th><th>Usuario ID</th><th>Estado</th></tr>";
    foreach ($pre_sin_usuario as $pre) {
        echo "<tr>";
        echo "<td>{$pre['id']}</td>";
        echo "<td>{$pre['nombre_estudiante']}</td>";
        echo "<td>{$pre['email_acudiente']}</td>";
        echo "<td>{$pre['usuario_id']}</td>";
        echo "<td>{$pre['estado']}</td>";
        echo "</tr>";
    }
    echo "</table>";
}

// Verificar si hay registros de otros usuarios que podrían estar apareciendo
echo "<h2>🚨 VERIFICACIÓN DE BRECHA DE SEGURIDAD:</h2>";

$otros_ag = getRows("SELECT a.id, a.nombre_estudiante, a.email_acudiente, a.usuario_id, a.estado,
                    u.nombre as usuario_nombre, u.email as usuario_email
                    FROM agendamientos a
                    LEFT JOIN usuarios u ON a.usuario_id = u.id
                    WHERE a.usuario_id IS NOT NULL AND a.usuario_id != ?
                    ORDER BY a.usuario_id, a.fecha_solicitud DESC
                    LIMIT 20",
                    [$user['id']]);

echo "<h3>Agendamientos de OTROS usuarios (muestra primeros 20):</h3>";
if (empty($otros_ag)) {
    echo "<p>No se encontraron registros de otros usuarios</p>";
} else {
    echo "<p><strong>¡ALERTA! Se encontraron registros de otros usuarios:</strong></p>";
    echo "<table border='1'><tr><th>ID</th><th>Estudiante</th><th>Email Acudiente</th><th>Usuario ID</th><th>Usuario Email</th><th>Estado</th></tr>";
    foreach ($otros_ag as $ag) {
        echo "<tr>";
        echo "<td>{$ag['id']}</td>";
        echo "<td>{$ag['nombre_estudiante']}</td>";
        echo "<td>{$ag['email_acudiente']}</td>";
        echo "<td>{$ag['usuario_id']}</td>";
        echo "<td>" . ($ag['usuario_email'] ?? 'N/A') . "</td>";
        echo "<td>{$ag['estado']}</td>";
        echo "</tr>";
    }
    echo "</table>";
}

$otros_pre = getRows("SELECT p.id, p.nombre_estudiante, p.email_acudiente, p.usuario_id, p.estado,
                     u.nombre as usuario_nombre, u.email as usuario_email
                     FROM preinscripciones p
                     LEFT JOIN usuarios u ON p.usuario_id = u.id
                     WHERE p.usuario_id IS NOT NULL AND p.usuario_id != ?
                     ORDER BY p.usuario_id, p.fecha_solicitud DESC
                     LIMIT 20",
                     [$user['id']]);

echo "<h3>Preinscripciones de OTROS usuarios (muestra primeros 20):</h3>";
if (empty($otros_pre)) {
    echo "<p>No se encontraron registros de otros usuarios</p>";
} else {
    echo "<p><strong>¡ALERTA! Se encontraron registros de otros usuarios:</strong></p>";
    echo "<table border='1'><tr><th>ID</th><th>Estudiante</th><th>Email Acudiente</th><th>Usuario ID</th><th>Usuario Email</th><th>Estado</th></tr>";
    foreach ($otros_pre as $pre) {
        echo "<tr>";
        echo "<td>{$pre['id']}</td>";
        echo "<td>{$pre['nombre_estudiante']}</td>";
        echo "<td>{$pre['email_acudiente']}</td>";
        echo "<td>{$pre['usuario_id']}</td>";
        echo "<td>" . ($pre['usuario_email'] ?? 'N/A') . "</td>";
        echo "<td>{$pre['estado']}</td>";
        echo "</tr>";
    }
    echo "</table>";
}

echo "<h2>🔍 Usuarios en la tabla usuarios:</h2>";
$usuarios = getRows("SELECT id, nombre, email, rol FROM usuarios ORDER BY id");
echo "<table border='1'><tr><th>ID</th><th>Nombre</th><th>Email</th><th>Rol</th></tr>";
foreach ($usuarios as $u) {
    echo "<tr>";
    echo "<td>{$u['id']}</td>";
    echo "<td>{$u['nombre']}</td>";
    echo "<td>{$u['email']}</td>";
    echo "<td>{$u['rol']}</td>";
    echo "</tr>";
}
echo "</table>";

echo "<h2>✅ Fin del Diagnóstico</h2>";
?>