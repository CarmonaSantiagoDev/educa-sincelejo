<?php
/**
 * ASIGNACIÓN DE USUARIO_ID A REGISTROS ANTIGUOS
 * Este script asigna usuario_id a registros de agendamientos y preinscripciones
 * que no tienen usuario_id asignado, basándose en el email_acudiente.
 */

require_once 'config/database.php';
require_once 'includes/functions.php';

echo "🔗 ASIGNACIÓN DE USUARIO_ID A REGISTROS ANTIGUOS\n";
echo str_repeat("=", 55) . "\n\n";

try {
    $pdo = getConnection();

    // 1. Obtener todos los registros sin usuario_id
    echo "1. 📊 ANALIZANDO REGISTROS SIN USUARIO_ID\n";
    echo str_repeat("-", 40) . "\n";

    // Agendamientos sin usuario_id
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM agendamientos WHERE usuario_id IS NULL");
    $ag_sin_usuario = $stmt->fetch()['total'];

    // Preinscripciones sin usuario_id
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM preinscripciones WHERE usuario_id IS NULL");
    $pre_sin_usuario = $stmt->fetch()['total'];

    echo "✓ Agendamientos sin usuario_id: $ag_sin_usuario\n";
    echo "✓ Preinscripciones sin usuario_id: $pre_sin_usuario\n\n";

    if ($ag_sin_usuario == 0 && $pre_sin_usuario == 0) {
        echo "✅ No hay registros sin usuario_id. El sistema está actualizado.\n";
        exit(0);
    }

    // 2. Asignar usuario_id a agendamientos
    echo "2. 🔧 ASIGNANDO USUARIO_ID A AGENDAMIENTOS\n";
    echo str_repeat("-", 40) . "\n";

    $agendamientos_actualizados = 0;
    $agendamientos_sin_usuario = 0;

    // Obtener agendamientos sin usuario_id
    $stmt = $pdo->query("
        SELECT a.id, a.email_acudiente, u.id as usuario_id
        FROM agendamientos a
        LEFT JOIN usuarios u ON u.email = a.email_acudiente AND u.rol = 'visitante'
        WHERE a.usuario_id IS NULL
        ORDER BY a.fecha_solicitud DESC
    ");

    $agendamientos = $stmt->fetchAll();

    foreach ($agendamientos as $ag) {
        if ($ag['usuario_id']) {
            // Encontramos usuario correspondiente
            $updateStmt = $pdo->prepare("UPDATE agendamientos SET usuario_id = ? WHERE id = ?");
            $updateStmt->execute([$ag['usuario_id'], $ag['id']]);
            $agendamientos_actualizados++;
            echo "✓ Agendamiento ID {$ag['id']}: asignado usuario_id {$ag['usuario_id']}\n";
        } else {
            // No encontramos usuario, marcar como problema
            $agendamientos_sin_usuario++;
            echo "⚠️ Agendamiento ID {$ag['id']}: no se encontró usuario para email {$ag['email_acudiente']}\n";
        }
    }

    // 3. Asignar usuario_id a preinscripciones
    echo "\n3. 🔧 ASIGNANDO USUARIO_ID A PREINSCRIPCIONES\n";
    echo str_repeat("-", 40) . "\n";

    $preinscripciones_actualizadas = 0;
    $preinscripciones_sin_usuario = 0;

    // Obtener preinscripciones sin usuario_id
    $stmt = $pdo->query("
        SELECT p.id, p.email_acudiente, u.id as usuario_id
        FROM preinscripciones p
        LEFT JOIN usuarios u ON u.email = p.email_acudiente AND u.rol = 'visitante'
        WHERE p.usuario_id IS NULL
        ORDER BY p.fecha_solicitud DESC
    ");

    $preinscripciones = $stmt->fetchAll();

    foreach ($preinscripciones as $pre) {
        if ($pre['usuario_id']) {
            // Encontramos usuario correspondiente
            $updateStmt = $pdo->prepare("UPDATE preinscripciones SET usuario_id = ? WHERE id = ?");
            $updateStmt->execute([$pre['usuario_id'], $pre['id']]);
            $preinscripciones_actualizadas++;
            echo "✓ Preinscripción ID {$pre['id']}: asignado usuario_id {$pre['usuario_id']}\n";
        } else {
            // No encontramos usuario, marcar como problema
            $preinscripciones_sin_usuario++;
            echo "⚠️ Preinscripción ID {$pre['id']}: no se encontró usuario para email {$pre['email_acudiente']}\n";
        }
    }

    // 4. Verificación final
    echo "\n4. ✅ VERIFICACIÓN FINAL\n";
    echo str_repeat("-", 40) . "\n";

    // Verificar agendamientos
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM agendamientos WHERE usuario_id IS NULL");
    $ag_sin_usuario_final = $stmt->fetch()['total'];

    // Verificar preinscripciones
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM preinscripciones WHERE usuario_id IS NULL");
    $pre_sin_usuario_final = $stmt->fetch()['total'];

    echo "✓ Agendamientos sin usuario_id (antes): $ag_sin_usuario → (después): $ag_sin_usuario_final\n";
    echo "✓ Preinscripciones sin usuario_id (antes): $pre_sin_usuario → (después): $pre_sin_usuario_final\n";

    // 5. Estadísticas finales
    echo "\n5. 📊 ESTADÍSTICAS FINALES\n";
    echo str_repeat("-", 40) . "\n";

    echo "✅ Agendamientos actualizados: $agendamientos_actualizados\n";
    echo "✅ Preinscripciones actualizadas: $preinscripciones_actualizadas\n";

    if ($agendamientos_sin_usuario > 0 || $preinscripciones_sin_usuario > 0) {
        echo "\n⚠️ REGISTROS QUE NECESITAN ATENCIÓN MANUAL:\n";
        echo "Agendamientos sin usuario correspondiente: $agendamientos_sin_usuario\n";
        echo "Preinscripciones sin usuario correspondiente: $preinscripciones_sin_usuario\n";
        echo "\nEstos registros pertenecen a emails que no tienen cuenta de usuario.\n";
        echo "Posibles soluciones:\n";
        echo "1. Crear cuentas de usuario para estos emails\n";
        echo "2. Migrar estos registros a usuarios existentes\n";
        echo "3. Mantenerlos sin usuario_id (seguirán siendo visibles por email)\n";
    }

    // 6. Verificar que "Mis Solicitudes" funciona
    echo "\n6. 🧪 PRUEBA DE FUNCIONAMIENTO\n";
    echo str_repeat("-", 40) . "\n";

    // Obtener un usuario de prueba para verificar
    $stmt = $pdo->query("SELECT id, email, nombre FROM usuarios WHERE rol = 'visitante' ORDER BY id DESC LIMIT 1");
    $usuario_prueba = $stmt->fetch();

    if ($usuario_prueba) {
        $usuario_id = $usuario_prueba['id'];
        $usuario_email = $usuario_prueba['email'];

        // Contar solicitudes del usuario
        $stmt = $pdo->prepare("
            SELECT COUNT(*) as total FROM (
                SELECT a.id FROM agendamientos a WHERE a.usuario_id = ? OR (a.usuario_id IS NULL AND a.email_acudiente = ?)
                UNION ALL
                SELECT p.id FROM preinscripciones p WHERE p.usuario_id = ? OR (p.usuario_id IS NULL AND p.email_acudiente = ?)
            ) as solicitudes
        ");
        $stmt->execute([$usuario_id, $usuario_email, $usuario_id, $usuario_email]);
        $total_solicitudes = $stmt->fetch()['total'];

        echo "✓ Usuario de prueba: {$usuario_prueba['nombre']} ({$usuario_prueba['email']})\n";
        echo "✓ Solicitudes encontradas: $total_solicitudes\n";

        if ($total_solicitudes > 0) {
            echo "✅ ¡Las solicitudes antiguas ahora son visibles en 'Mis Solicitudes'!\n";
        } else {
            echo "ℹ️ El usuario de prueba no tiene solicitudes.\n";
        }
    }

    echo "\n🎉 PROCESO COMPLETADO EXITOSAMENTE\n";
    echo "Los usuarios ahora pueden ver todas sus solicitudes (antiguas y nuevas) en 'Mis Solicitudes'.\n";

} catch (Exception $e) {
    echo "❌ ERROR: " . $e->getMessage() . "\n";
    exit(1);
}
?>