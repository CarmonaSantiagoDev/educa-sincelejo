<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

echo "<h1>🔍 Diagnóstico de Estados en Dashboard</h1>";

// Verificar estados únicos en agendamientos
echo "<h2>📊 Estados en Agendamientos</h2>";
$estados_ag = getRows("SELECT DISTINCT estado, COUNT(*) as cantidad FROM agendamientos GROUP BY estado ORDER BY estado");
echo "<ul>";
foreach ($estados_ag as $estado) {
    echo "<li><strong>{$estado['estado']}</strong>: {$estado['cantidad']} registros</li>";
}
echo "</ul>";

echo "<h2>📊 Estados en Preinscripciones</h2>";
$estados_pre = getRows("SELECT DISTINCT estado, COUNT(*) as cantidad FROM preinscripciones GROUP BY estado ORDER BY estado");
echo "<ul>";
foreach ($estados_pre as $estado) {
    echo "<li><strong>{$estado['estado']}</strong>: {$estado['cantidad']} registros</li>";
}
echo "</ul>";

// Verificar registros de usuario específico (Alberth)
echo "<h2>👤 Registros de Usuario Alberth</h2>";

// Buscar emails que contengan "alberth"
$emails_alberth = getRows("SELECT DISTINCT email_acudiente FROM agendamientos WHERE email_acudiente LIKE '%alberth%' UNION SELECT DISTINCT email_acudiente FROM preinscripciones WHERE email_acudiente LIKE '%alberth%'");
if (!empty($emails_alberth)) {
    echo "<p>Emails encontrados con 'alberth':</p><ul>";
    foreach ($emails_alberth as $email_row) {
        echo "<li>{$email_row['email_acudiente']}</li>";
    }
    echo "</ul>";
    $user_email = $emails_alberth[0]['email_acudiente']; // Usar el primer email encontrado
} else {
    $user_email = 'alberth@example.com'; // Fallback
    echo "<p>No se encontraron emails con 'alberth', usando fallback: {$user_email}</p>";
}

echo "<h3>Agendamientos de Alberth:</h3>";
$ag_alberth = getRows("SELECT id, estado, usuario_id, email_acudiente FROM agendamientos WHERE email_acudiente = ? OR usuario_id = (SELECT id FROM usuarios WHERE email = ?)", [$user_email, $user_email]);
if (empty($ag_alberth)) {
    echo "<p>No se encontraron agendamientos para Alberth</p>";
} else {
    echo "<ul>";
    foreach ($ag_alberth as $ag) {
        echo "<li>ID: {$ag['id']}, Estado: <strong>{$ag['estado']}</strong>, Usuario_ID: " . ($ag['usuario_id'] ?? 'NULL') . ", Email: {$ag['email_acudiente']}</li>";
    }
    echo "</ul>";
}

echo "<h3>Preinscripciones de Alberth:</h3>";
$pre_alberth = getRows("SELECT id, estado, usuario_id, email_acudiente FROM preinscripciones WHERE email_acudiente = ? OR usuario_id = (SELECT id FROM usuarios WHERE email = ?)", [$user_email, $user_email]);
if (empty($pre_alberth)) {
    echo "<p>No se encontraron preinscripciones para Alberth</p>";
} else {
    echo "<ul>";
    foreach ($pre_alberth as $pre) {
        echo "<li>ID: {$pre['id']}, Estado: <strong>{$pre['estado']}</strong>, Usuario_ID: " . ($pre['usuario_id'] ?? 'NULL') . ", Email: {$pre['email_acudiente']}</li>";
    }
    echo "</ul>";
}

echo "<h2>🔍 Verificación de Estados Desconocidos</h2>";
$estados_conocidos_ag = ['pendiente', 'confirmado', 'cancelado', 'aprobada', 'rechazada', 'aceptado_usuario', 'rechazado_usuario', 'aceptada'];
$estados_conocidos_pre = ['pendiente', 'aprobada', 'rechazada', 'confirmada', 'cancelada', 'aceptada_usuario', 'rechazada_usuario', 'aceptada'];

$ag_desconocidos = getRows("SELECT estado, COUNT(*) as cantidad FROM agendamientos WHERE estado NOT IN ('" . implode("','", $estados_conocidos_ag) . "') GROUP BY estado");
if (!empty($ag_desconocidos)) {
    echo "<h3>Estados desconocidos en agendamientos:</h3><ul>";
    foreach ($ag_desconocidos as $estado) {
        echo "<li><strong>{$estado['estado']}</strong>: {$estado['cantidad']} registros</li>";
    }
    echo "</ul>";
} else {
    echo "<p>✅ No hay estados desconocidos en agendamientos</p>";
}

$pre_desconocidos = getRows("SELECT estado, COUNT(*) as cantidad FROM preinscripciones WHERE estado NOT IN ('" . implode("','", $estados_conocidos_pre) . "') GROUP BY estado");
if (!empty($pre_desconocidos)) {
    echo "<h3>Estados desconocidos en preinscripciones:</h3><ul>";
    foreach ($pre_desconocidos as $estado) {
        echo "<li><strong>{$estado['estado']}</strong>: {$estado['cantidad']} registros</li>";
    }
    echo "</ul>";
} else {
    echo "<p>✅ No hay estados desconocidos en preinscripciones</p>";
}

echo "<h2>✅ Fin del Diagnóstico</h2>";
?>