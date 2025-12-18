<?php
// Simular creación de una preinscripción de prueba
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

try {
    $pdo = getConnection();

    echo "=== CREANDO PREINSCRIPCIÓN DE PRUEBA PARA SIMULAR APROBACIÓN ===\n";

    // Crear preinscripción para el usuario 14
    $sql = "INSERT INTO preinscripciones (
        nombre_estudiante, documento_estudiante, colegio_id, grado,
        nombre_acudiente, telefono_acudiente, email_acudiente,
        usuario_id, estado, fecha_solicitud
    ) VALUES (
        'Test Estudiante', '123456789', 14, 'Primero',
        'Test Acudiente', '3001234567', 'sharithnagera2025@gmail.com',
        14, 'pendiente', NOW()
    )";

    $pdo->exec($sql);
    $preinscripcion_id = $pdo->lastInsertId();

    echo "✓ Preinscripción creada con ID: $preinscripcion_id\n";
    echo "  Estudiante: Test Estudiante\n";
    echo "  Usuario ID: 14\n";
    echo "  Estado inicial: pendiente\n\n";

    // Ahora simular que el admin la aprueba
    echo "SIMULANDO APROBACIÓN POR ADMIN:\n";

    $update_sql = "UPDATE preinscripciones SET
        estado = 'aprobado',
        fecha_revision = CURRENT_TIMESTAMP,
        mensaje_aprobacion = '¡Felicitaciones! Tu preinscripción ha sido aprobada. Te esperamos en nuestro colegio.',
        admin_revisor_id = 1
        WHERE id = ?";

    $stmt = $pdo->prepare($update_sql);
    $stmt->execute([$preinscripcion_id]);

    echo "✓ Preinscripción ID $preinscripcion_id actualizada a 'aprobado'\n\n";

    // Verificar que ahora aparece en notificaciones
    echo "VERIFICANDO QUE APARECE EN NOTIFICACIONES:\n";

    session_start();
    $_SESSION['usuario_id'] = 14;
    $_SESSION['email'] = 'sharithnagera2025@gmail.com';

    $sql_notif = "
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
        WHERE p.usuario_id = ? AND p.estado IN ('aprobado', 'rechazado')
        ORDER BY p.fecha_revision DESC
        LIMIT 5
    ";

    $stmt = $pdo->prepare($sql_notif);
    $stmt->execute([14]);
    $notificaciones = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo "Notificaciones de aprobación encontradas: " . count($notificaciones) . "\n";

    foreach ($notificaciones as $notif) {
        echo "- [{$notif['tipo']}] {$notif['estado']} - {$notif['colegio']} - {$notif['estudiante']}\n";
        echo "  Mensaje: {$notif['mensaje']}\n\n";
    }

    echo "=== SIMULACIÓN COMPLETADA ===\n";

} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}
?>