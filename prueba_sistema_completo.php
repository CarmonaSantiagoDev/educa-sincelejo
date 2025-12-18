<?php
/**
 * PRUEBA DEL SISTEMA COMPLETO DE REGISTRO Y POBLACIÓN DE DATOS
 */

require_once 'config/database.php';
require_once 'includes/functions.php';

echo "=== PRUEBA DEL SISTEMA DE REGISTRO AUTOMÁTICO ===\n\n";

// Simular registro de un usuario nuevo
$test_user = [
    'nombre' => 'Usuario Test Automático',
    'email' => 'test_automatico_' . time() . '@example.com',
    'password' => '123456'
];

echo "1. REGISTRANDO USUARIO DE PRUEBA:\n";
echo "Nombre: {$test_user['nombre']}\n";
echo "Email: {$test_user['email']}\n\n";

try {
    $pdo = getConnection();

    // Verificar que no existe
    $stmt = $pdo->prepare("SELECT id FROM usuarios WHERE email = ?");
    $stmt->execute([$test_user['email']]);
    if ($stmt->fetch()) {
        throw new Exception("El usuario de prueba ya existe");
    }

    // Crear el usuario (simulando el proceso de registro)
    $hashedPassword = password_hash($test_user['password'], PASSWORD_DEFAULT);
    $username = strtolower(str_replace(' ', '', $test_user['nombre'])) . '_' . time();

    $sql = "INSERT INTO usuarios (username, password, email, nombre, rol, activo, created_at)
            VALUES (?, ?, ?, ?, 'visitante', 1, NOW())";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([$username, $hashedPassword, $test_user['email'], $test_user['nombre']]);

    $userId = $pdo->lastInsertId();

    echo "✓ Usuario creado exitosamente (ID: $userId)\n\n";

    // 2. Poblar datos de prueba automáticamente
    echo "2. POBLANDO DATOS DE PRUEBA AUTOMÁTICAMENTE:\n";

    require_once 'poblador_datos_prueba.php';
    poblarDatosPruebaUsuario($userId, $test_user['email'], $test_user['nombre']);

    // 3. Verificar que las notificaciones funcionan
    echo "3. VERIFICANDO FUNCIONAMIENTO DE NOTIFICACIONES:\n";

    // Simular sesión
    $_SESSION['usuario_id'] = $userId;
    $_SESSION['email'] = $test_user['email'];

    // Obtener notificaciones
    $sql = "
        SELECT
            'agendamiento' as tipo,
            a.id,
            a.estado,
            a.fecha_solicitud as fecha,
            a.mensaje_confirmacion as mensaje,
            c.nombre as colegio,
            a.nombre_estudiante as estudiante
        FROM agendamientos a
        JOIN colegios c ON a.colegio_id = c.id
        WHERE a.usuario_id = ?

        UNION ALL

        SELECT
            'preinscripcion' as tipo,
            p.id,
            p.estado,
            p.fecha_solicitud as fecha,
            p.mensaje_aprobacion as mensaje,
            c.nombre as colegio,
            p.nombre_estudiante as estudiante
        FROM preinscripciones p
        JOIN colegios c ON p.colegio_id = c.id
        WHERE p.usuario_id = ?

        ORDER BY fecha DESC
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([$userId, $userId]);
    $notificaciones = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo "✓ Notificaciones encontradas: " . count($notificaciones) . "\n\n";

    if (count($notificaciones) > 0) {
        echo "DETALLE DE NOTIFICACIONES:\n";
        foreach ($notificaciones as $i => $notif) {
            echo ($i+1) . ". [{$notif['tipo']}] {$notif['estado']} - {$notif['colegio']} - {$notif['estudiante']}\n";
        }
    }

    // 4. Verificar estadísticas del dashboard
    echo "\n4. VERIFICANDO ESTADÍSTICAS DEL DASHBOARD:\n";

    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM agendamientos WHERE usuario_id = ?");
    $stmt->execute([$userId]);
    $ag = $stmt->fetch();
    echo "✓ Agendamientos: {$ag['total']}\n";

    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM preinscripciones WHERE usuario_id = ?");
    $stmt->execute([$userId]);
    $pre = $stmt->fetch();
    echo "✓ Preinscripciones: {$pre['total']}\n";

    echo "\n=== PRUEBA COMPLETADA EXITOSAMENTE ===\n";
    echo "El usuario {$test_user['nombre']} puede ahora:\n";
    echo "- Ver notificaciones en su dashboard\n";
    echo "- Acceder a estadísticas de agendamientos y preinscripciones\n";
    echo "- Probar todas las funcionalidades del sistema\n\n";

} catch (Exception $e) {
    echo "❌ ERROR EN LA PRUEBA: " . $e->getMessage() . "\n";
}
?>