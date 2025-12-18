<?php
/**
 * PRUEBA DE LAS NUEVAS PÁGINAS DE DETALLES
 */

require_once 'config/database.php';
require_once 'includes/functions.php';

// Crear un usuario de prueba y datos para probar las páginas
echo "🧪 PRUEBA DE PÁGINAS DE DETALLES\n";
echo str_repeat("=", 40) . "\n\n";

// Crear usuario de prueba
$email = 'test_detalles_' . time() . '@example.com';
$password = password_hash('test123', PASSWORD_DEFAULT);

$sql = "INSERT INTO usuarios (username, password, email, nombre, rol, activo, created_at)
        VALUES (?, ?, ?, ?, 'visitante', 1, NOW())";

$stmt = getConnection()->prepare($sql);
$stmt->execute([$email, $password, $email, 'Usuario Test Detalles']);

// Obtener el ID del usuario insertado
$usuarioId = getConnection()->lastInsertId();
if (!$usuarioId) {
    // Si lastInsertId no funciona, buscar por email
    $stmt = getConnection()->prepare("SELECT id FROM usuarios WHERE email = ?");
    $stmt->execute([$email]);
    $usuario = $stmt->fetch();
    $usuarioId = $usuario['id'];
}

echo "✓ Usuario de prueba creado: $email (ID: $usuarioId)\n";

// Crear agendamiento confirmado
$sql = "INSERT INTO agendamientos (
    nombre_estudiante, documento_estudiante, colegio_id, grado,
    nombre_acudiente, telefono_acudiente, email_acudiente,
    usuario_id, direccion, fecha_visita, hora_visita,
    observaciones, estado, mensaje_confirmacion,
    fecha_solicitud, fecha_revision, admin_revisor_id
) VALUES (
    'María José Test', '123456789', 14, 'Primero',
    'Usuario Test Detalles', '3001234567', ?, ?, 'Calle 10 # 5-20, Sincelejo',
    DATE_ADD(NOW(), INTERVAL 7 DAY), '09:00:00',
    'Agendamiento de prueba para testing', 'confirmado',
    '¡Excelente! Tu agendamiento ha sido confirmado exitosamente.',
    NOW(), NOW(), 1
)";

$stmt = getConnection()->prepare($sql);
$stmt->execute([$email, $usuarioId]);
$agendamientoId = getConnection()->lastInsertId();

// Si lastInsertId no funciona, buscar el último agendamiento del usuario
if (!$agendamientoId) {
    $stmt = getConnection()->prepare("SELECT id FROM agendamientos WHERE usuario_id = ? ORDER BY id DESC LIMIT 1");
    $stmt->execute([$usuarioId]);
    $ag = $stmt->fetch();
    $agendamientoId = $ag['id'];
}

echo "✓ Agendamiento creado (ID: $agendamientoId)\n";

// Crear preinscripción aprobada
$sql = "INSERT INTO preinscripciones (
    nombre_estudiante, documento_estudiante, colegio_id, grado,
    nombre_acudiente, telefono_acudiente, email_acudiente,
    usuario_id, direccion, estado, mensaje_aprobacion,
    fecha_solicitud, fecha_revision, admin_revisor_id
) VALUES (
    'Ana Sofía Test', '456789123', 14, 'Tercero',
    'Usuario Test Detalles', '3023456789', ?, ?, 'Avenida Circunvalar # 12-30, Sincelejo',
    'aprobada', '¡Felicitaciones! La preinscripción ha sido aprobada.',
    NOW(), NOW(), 1
)";

$stmt = getConnection()->prepare($sql);
$stmt->execute([$email, $usuarioId]);
$preinscripcionId = getConnection()->lastInsertId();

// Si lastInsertId no funciona, buscar la última preinscripción del usuario
if (!$preinscripcionId) {
    $stmt = getConnection()->prepare("SELECT id FROM preinscripciones WHERE usuario_id = ? ORDER BY id DESC LIMIT 1");
    $stmt->execute([$usuarioId]);
    $pre = $stmt->fetch();
    $preinscripcionId = $pre['id'];
}

echo "✓ Preinscripción creada (ID: $preinscripcionId)\n\n";

echo "📋 INSTRUCCIONES PARA PROBAR:\n";
echo "1. Inicia sesión con el usuario: $email\n";
echo "2. Ve al dashboard y haz clic en 'Mis Solicitudes'\n";
echo "3. Deberías ver todas las solicitudes del usuario\n";
echo "4. Haz clic en cualquier solicitud para ver detalles\n";
echo "5. Prueba las acciones de aceptar/rechazar\n\n";

echo "🔗 URLs para testing directo:\n";
echo "Dashboard: http://localhost/educa-sincelejo-main/dashboard_visitante.php\n";
echo "Agendamiento: http://localhost/educa-sincelejo-main/ver_agendamiento.php?id=$agendamientoId\n";
echo "Preinscripción: http://localhost/educa-sincelejo-main/ver_preinscripcion.php?id=$preinscripcionId\n\n";

echo "✅ NUEVA FUNCIONALIDAD:\n";
echo "- Las solicitudes ahora son accesibles permanentemente desde 'Mis Solicitudes'\n";
echo "- No dependen solo de las notificaciones\n";
echo "- Las tarjetas son clickeables y llevan a páginas detalladas\n";
echo "- Se pueden tomar acciones (aceptar/rechazar) desde los detalles\n\n";

echo "⚠️  NOTA: Para limpiar los datos de prueba, ejecuta este script nuevamente\n";
echo "    o elimina manualmente el usuario ID: $usuarioId\n";
?>