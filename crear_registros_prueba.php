<?php
require_once 'config/database.php';
$pdo = getConnection();

echo "=== CREANDO REGISTROS DE PRUEBA PARA USUARIOS NUEVOS ===\n\n";

// Usuarios a los que asignar registros
$usuarios = [
    11 => ['nombre' => 'Santiago Carmona', 'email' => 'santiago@gmail.com'],
    12 => ['nombre' => 'Yulisa Corpas', 'email' => 'Yulisa@gmail.com']
];

foreach ($usuarios as $usuario_id => $datos) {
    echo "CREANDO REGISTROS PARA: {$datos['nombre']} (ID: $usuario_id)\n";

    // 1. Crear un agendamiento
    $sql_ag = "INSERT INTO agendamientos (
        nombre_estudiante, documento_estudiante, colegio_id, grado,
        nombre_acudiente, telefono_acudiente, email_acudiente,
        usuario_id, estado, fecha_solicitud, fecha_visita, hora_visita,
        direccion, observaciones
    ) VALUES (
        'Estudiante de Prueba', '123456789', 14, 'Primero',
        '{$datos['nombre']}', '3001234567', '{$datos['email']}',
        $usuario_id, 'pendiente', NOW(), '2025-12-20', '10:00:00',
        'Dirección de prueba', 'Observaciones de prueba'
    )";

    try {
        $pdo->exec($sql_ag);
        $ag_id = $pdo->lastInsertId();
        echo "✓ Agendamiento creado (ID: $ag_id)\n";
    } catch (Exception $e) {
        echo "❌ Error creando agendamiento: " . $e->getMessage() . "\n";
    }

    // 2. Crear una preinscripción
    $sql_pre = "INSERT INTO preinscripciones (
        nombre_estudiante, documento_estudiante, colegio_id, grado,
        nombre_acudiente, telefono_acudiente, email_acudiente,
        usuario_id, estado, fecha_solicitud, direccion
    ) VALUES (
        'Estudiante de Prueba 2', '987654321', 15, 'Segundo',
        '{$datos['nombre']}', '3007654321', '{$datos['email']}',
        $usuario_id, 'pendiente', NOW(), 'Dirección de prueba 2'
    )";

    try {
        $pdo->exec($sql_pre);
        $pre_id = $pdo->lastInsertId();
        echo "✓ Preinscripción creada (ID: $pre_id)\n";
    } catch (Exception $e) {
        echo "❌ Error creando preinscripción: " . $e->getMessage() . "\n";
    }

    // 3. Simular aprobación de la preinscripción
    if (isset($pre_id)) {
        $update_sql = "UPDATE preinscripciones SET
            estado = 'aprobada',
            fecha_revision = NOW(),
            mensaje_aprobacion = '¡Felicitaciones! Tu preinscripción ha sido aprobada. Bienvenido a nuestro colegio.',
            admin_revisor_id = 1
            WHERE id = $pre_id";

        try {
            $pdo->exec($update_sql);
            echo "✓ Preinscripción aprobada\n";
        } catch (Exception $e) {
            echo "❌ Error aprobando preinscripción: " . $e->getMessage() . "\n";
        }
    }

    // 4. Simular confirmación del agendamiento
    if (isset($ag_id)) {
        $update_sql = "UPDATE agendamientos SET
            estado = 'confirmado',
            fecha_revision = NOW(),
            mensaje_confirmacion = 'Tu agendamiento ha sido confirmado. Te esperamos en la fecha programada.',
            admin_revisor_id = 1
            WHERE id = $ag_id";

        try {
            $pdo->exec($update_sql);
            echo "✓ Agendamiento confirmado\n";
        } catch (Exception $e) {
            echo "❌ Error confirmando agendamiento: " . $e->getMessage() . "\n";
        }
    }

    echo "\n";
}

echo "=== VERIFICACIÓN FINAL ===\n";

// Verificar que ahora tienen registros
foreach ($usuarios as $usuario_id => $datos) {
    echo "VERIFICANDO {$datos['nombre']} (ID: $usuario_id):\n";

    $stmt = $pdo->prepare('SELECT COUNT(*) as total FROM agendamientos WHERE usuario_id = ?');
    $stmt->execute([$usuario_id]);
    $ag = $stmt->fetch();
    echo "→ Agendamientos: {$ag['total']}\n";

    $stmt = $pdo->prepare('SELECT COUNT(*) as total FROM preinscripciones WHERE usuario_id = ?');
    $stmt->execute([$usuario_id]);
    $pre = $stmt->fetch();
    echo "→ Preinscripciones: {$pre['total']}\n\n";
}

echo "=== PROCESO COMPLETADO ===\n";
?>