<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';
require_once 'includes/sistema_notificaciones_mejorado.php';

// Simular sesión de Alberth (ajusta según sea necesario)
$_SESSION['user_id'] = 1; // Cambia esto al ID real de Alberth
$_SESSION['user_email'] = 'alberth@example.com'; // Cambia esto al email real
$_SESSION['user_role'] = 'visitante';

$user = [
    'id' => $_SESSION['user_id'],
    'nombre' => 'Alberth',
    'email' => $_SESSION['user_email']
];

$sistemaNotificaciones = new SistemaNotificacionesMejorado();

echo "<h1>🔍 DIAGNÓSTICO: Notificaciones vs Dashboard</h1>";
echo "<h2>Usuario actual:</h2>";
echo "<ul>";
echo "<li><strong>ID:</strong> {$user['id']}</li>";
echo "<li><strong>Email:</strong> {$user['email']}</li>";
echo "</ul>";

// 1. Obtener notificaciones del sistema
echo "<h2>📢 NOTIFICACIONES DEL SISTEMA</h2>";
$notificaciones = $sistemaNotificaciones->obtenerNotificacionesUsuario($user['id'], $user['email']);
$estadisticas = $sistemaNotificaciones->obtenerEstadisticas($user['id'], $user['email']);

echo "<h3>Estadísticas de notificaciones:</h3>";
echo "<ul>";
echo "<li>Total notificaciones: " . ($estadisticas['total'] ?? 0) . "</li>";
echo "<li>Notificaciones leídas: " . ($estadisticas['leidas'] ?? 0) . "</li>";
echo "<li>Notificaciones pendientes: " . ($estadisticas['pendientes'] ?? 0) . "</li>";
echo "</ul>";

echo "<h3>Notificaciones encontradas:</h3>";
if (empty($notificaciones)) {
    echo "<p>No hay notificaciones</p>";
} else {
    echo "<table border='1'><tr><th>ID</th><th>Tipo</th><th>Estado</th><th>Fecha Revisión</th><th>Leído</th></tr>";
    foreach ($notificaciones as $notif) {
        echo "<tr>";
        echo "<td>{$notif['id']}</td>";
        echo "<td>{$notif['tipo']}</td>";
        echo "<td>{$notif['estado']}</td>";
        echo "<td>{$notif['fecha_revision']}</td>";
        echo "<td>" . ($notif['leido'] ? 'Sí' : 'No') . "</td>";
        echo "</tr>";
    }
    echo "</table>";
}

// 2. Obtener registros que se muestran en el dashboard (simulando la lógica)
echo "<h2>📊 REGISTROS QUE SE MUESTRAN EN DASHBOARD</h2>";

// Agendamientos con usuario_id
$ag_con_usuario = getRows("SELECT a.id, a.nombre_estudiante, a.email_acudiente, a.usuario_id, a.estado,
                          a.fecha_revision, c.nombre as colegio_nombre
                          FROM agendamientos a
                          JOIN colegios c ON a.colegio_id = c.id
                          WHERE a.usuario_id = ? AND a.usuario_id IS NOT NULL
                          ORDER BY a.fecha_solicitud DESC",
                          [$user['id']]);

// Agendamientos sin usuario_id
$ag_sin_usuario = getRows("SELECT a.id, a.nombre_estudiante, a.email_acudiente, a.usuario_id, a.estado,
                          a.fecha_revision, c.nombre as colegio_nombre
                          FROM agendamientos a
                          JOIN colegios c ON a.colegio_id = c.id
                          WHERE a.usuario_id IS NULL AND LOWER(a.email_acudiente) = LOWER(?)
                          ORDER BY a.fecha_solicitud DESC",
                          [$user['email']]);

$agendamientos_dashboard = array_merge($ag_con_usuario, $ag_sin_usuario);

// Preinscripciones con usuario_id
$pre_con_usuario = getRows("SELECT p.id, p.nombre_estudiante, p.email_acudiente, p.usuario_id, p.estado,
                           p.fecha_revision, c.nombre as colegio_nombre
                           FROM preinscripciones p
                           JOIN colegios c ON p.colegio_id = c.id
                           WHERE p.usuario_id = ? AND p.usuario_id IS NOT NULL
                           ORDER BY p.fecha_solicitud DESC",
                           [$user['id']]);

// Preinscripciones sin usuario_id
$pre_sin_usuario = getRows("SELECT p.id, p.nombre_estudiante, p.email_acudiente, p.usuario_id, p.estado,
                           p.fecha_revision, c.nombre as colegio_nombre
                           FROM preinscripciones p
                           JOIN colegios c ON p.colegio_id = c.id
                           WHERE p.usuario_id IS NULL AND LOWER(p.email_acudiente) = LOWER(?)
                           ORDER BY p.fecha_solicitud DESC",
                           [$user['email']]);

$preinscripciones_dashboard = array_merge($pre_con_usuario, $pre_sin_usuario);

// Combinar
$solicitudes_dashboard = array_merge($agendamientos_dashboard, $preinscripciones_dashboard);

// Filtrar por seguridad (simulando la lógica del dashboard)
$solicitudes_filtradas = [];
foreach ($solicitudes_dashboard as $solicitud) {
    $es_valido = false;

    if ($solicitud['usuario_id'] !== null) {
        if ($solicitud['usuario_id'] == $user['id']) {
            $es_valido = true;
        }
    } elseif (strtolower($solicitud['email_acudiente']) === strtolower($user['email'])) {
        $es_valido = true;
    }

    if ($es_valido) {
        $solicitudes_filtradas[] = $solicitud;
    }
}

echo "<h3>Registros en dashboard después del filtrado:</h3>";
if (empty($solicitudes_filtradas)) {
    echo "<p>No hay registros en el dashboard</p>";
} else {
    echo "<table border='1'><tr><th>ID</th><th>Tipo</th><th>Estado</th><th>Fecha Revisión</th><th>Usuario ID</th><th>Email</th></tr>";
    foreach ($solicitudes_filtradas as $sol) {
        $tipo = isset($sol['colegio_nombre']) && strpos($sol['colegio_nombre'], 'agendamiento') !== false ? 'agendamiento' : 'preinscripcion';
        echo "<tr>";
        echo "<td>{$sol['id']}</td>";
        echo "<td>{$tipo}</td>";
        echo "<td>{$sol['estado']}</td>";
        echo "<td>" . ($sol['fecha_revision'] ?? 'NULL') . "</td>";
        echo "<td>" . ($sol['usuario_id'] ?? 'NULL') . "</td>";
        echo "<td>{$sol['email_acudiente']}</td>";
        echo "</tr>";
    }
    echo "</table>";
}

// 3. COMPARACIÓN
echo "<h2>🔍 ANÁLISIS DE DIFERENCIAS</h2>";

// Notificaciones que NO aparecen en dashboard
$notif_ids = array_column($notificaciones, 'id');
$dashboard_ids = array_column($solicitudes_filtradas, 'id');

$notif_no_dashboard = [];
foreach ($notificaciones as $notif) {
    if (!in_array($notif['id'], $dashboard_ids)) {
        $notif_no_dashboard[] = $notif;
    }
}

echo "<h3>Notificaciones que NO aparecen en dashboard:</h3>";
if (empty($notif_no_dashboard)) {
    echo "<p>✅ Todas las notificaciones aparecen en el dashboard</p>";
} else {
    echo "<p>❌ " . count($notif_no_dashboard) . " notificaciones no aparecen en dashboard:</p>";
    echo "<table border='1'><tr><th>ID</th><th>Tipo</th><th>Estado</th><th>Fecha Revisión</th></tr>";
    foreach ($notif_no_dashboard as $notif) {
        echo "<tr><td>{$notif['id']}</td><td>{$notif['tipo']}</td><td>{$notif['estado']}</td><td>{$notif['fecha_revision']}</td></tr>";
    }
    echo "</table>";
}

// Registros de dashboard que NO están en notificaciones
$dashboard_no_notif = [];
foreach ($solicitudes_filtradas as $sol) {
    if (!in_array($sol['id'], $notif_ids)) {
        $dashboard_no_notif[] = $sol;
    }
}

echo "<h3>Registros de dashboard que NO generan notificaciones:</h3>";
if (empty($dashboard_no_notif)) {
    echo "<p>✅ Todos los registros del dashboard generan notificaciones</p>";
} else {
    echo "<p>ℹ️ " . count($dashboard_no_notif) . " registros no generan notificaciones (normal para registros sin revisar):</p>";
    echo "<table border='1'><tr><th>ID</th><th>Tipo</th><th>Estado</th><th>Fecha Revisión</th></tr>";
    foreach ($dashboard_no_notif as $sol) {
        $tipo = isset($sol['fecha_visita']) ? 'agendamiento' : 'preinscripcion';
        echo "<tr><td>{$sol['id']}</td><td>{$tipo}</td><td>{$sol['estado']}</td><td>" . ($sol['fecha_revision'] ?? 'NULL') . "</td></tr>";
    }
    echo "</table>";
}

echo "<h2>✅ FIN DEL DIAGNÓSTICO</h2>";
?>