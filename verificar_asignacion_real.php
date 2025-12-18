<?php
/**
 * VERIFICACIÓN DE REGISTROS REALES SIN USUARIO_ID
 */

require_once 'config/database.php';
require_once 'includes/functions.php';

echo "🔍 VERIFICACIÓN DE REGISTROS REALES SIN USUARIO_ID\n";
echo str_repeat("=", 55) . "\n\n";

try {
    $pdo = getConnection();

    // Buscar emails reales sin usuario_id
    $stmt = $pdo->query('SELECT DISTINCT email_acudiente FROM agendamientos WHERE usuario_id IS NULL AND email_acudiente NOT LIKE "%test%" AND email_acudiente NOT LIKE "%example%"');
    $emails_ag = $stmt->fetchAll(PDO::FETCH_COLUMN);

    $stmt = $pdo->query('SELECT DISTINCT email_acudiente FROM preinscripciones WHERE usuario_id IS NULL AND email_acudiente NOT LIKE "%test%" AND email_acudiente NOT LIKE "%example%"');
    $emails_pre = $stmt->fetchAll(PDO::FETCH_COLUMN);

    $emails_unicos = array_unique(array_merge($emails_ag, $emails_pre));

    echo "📧 Emails reales sin usuario_id asignado: " . count($emails_unicos) . "\n\n";

    if (empty($emails_unicos)) {
        echo "✅ No hay emails reales sin usuario_id asignado.\n";
        echo "Todos los registros antiguos están correctamente vinculados.\n";
        exit(0);
    }

    foreach($emails_unicos as $email) {
        echo "📧 Email: $email\n";

        // Verificar si existe usuario con este email
        $stmt = $pdo->prepare('SELECT id, nombre FROM usuarios WHERE email = ? AND rol = "visitante"');
        $stmt->execute([$email]);
        $usuario = $stmt->fetch();

        if($usuario) {
            echo "   ✅ Usuario encontrado: {$usuario['nombre']} (ID: {$usuario['id']})\n";

            // Contar registros para este email
            $stmt = $pdo->prepare('SELECT COUNT(*) as ag FROM agendamientos WHERE email_acudiente = ? AND usuario_id IS NULL');
            $stmt->execute([$email]);
            $ag_count = $stmt->fetch()['ag'];

            $stmt = $pdo->prepare('SELECT COUNT(*) as pre FROM preinscripciones WHERE email_acudiente = ? AND usuario_id IS NULL');
            $stmt->execute([$email]);
            $pre_count = $stmt->fetch()['pre'];

            echo "   📊 Registros pendientes: {$ag_count} agendamientos, {$pre_count} preinscripciones\n";

            // Asignar usuario_id
            if ($ag_count > 0) {
                $stmt = $pdo->prepare('UPDATE agendamientos SET usuario_id = ? WHERE email_acudiente = ? AND usuario_id IS NULL');
                $stmt->execute([$usuario['id'], $email]);
                echo "   ✅ Asignados {$ag_count} agendamientos\n";
            }

            if ($pre_count > 0) {
                $stmt = $pdo->prepare('UPDATE preinscripciones SET usuario_id = ? WHERE email_acudiente = ? AND usuario_id IS NULL');
                $stmt->execute([$usuario['id'], $email]);
                echo "   ✅ Asignadas {$pre_count} preinscripciones\n";
            }

        } else {
            echo "   ❌ No existe usuario con este email\n";

            // Contar registros huérfanos
            $stmt = $pdo->prepare('SELECT COUNT(*) as ag FROM agendamientos WHERE email_acudiente = ?');
            $stmt->execute([$email]);
            $ag_count = $stmt->fetch()['ag'];

            $stmt = $pdo->prepare('SELECT COUNT(*) as pre FROM preinscripciones WHERE email_acudiente = ?');
            $stmt->execute([$email]);
            $pre_count = $stmt->fetch()['pre'];

            echo "   📊 Registros huérfanos: {$ag_count} agendamientos, {$pre_count} preinscripciones\n";
            echo "   💡 Recomendación: Crear cuenta de usuario para este email\n";
        }

        echo "\n";
    }

    // Verificación final
    echo "🔍 VERIFICACIÓN FINAL\n";
    echo str_repeat("-", 30) . "\n";

    $stmt = $pdo->query('SELECT COUNT(*) as total FROM agendamientos WHERE usuario_id IS NULL AND email_acudiente NOT LIKE "%test%" AND email_acudiente NOT LIKE "%example%"');
    $ag_sin_usuario = $stmt->fetch()['total'];

    $stmt = $pdo->query('SELECT COUNT(*) as total FROM preinscripciones WHERE usuario_id IS NULL AND email_acudiente NOT LIKE "%test%" AND email_acudiente NOT LIKE "%example%"');
    $pre_sin_usuario = $stmt->fetch()['total'];

    echo "✅ Registros reales sin usuario_id: {$ag_sin_usuario} agendamientos, {$pre_sin_usuario} preinscripciones\n";

    if ($ag_sin_usuario == 0 && $pre_sin_usuario == 0) {
        echo "\n🎉 ¡PERFECTO! Todos los registros reales tienen usuario_id asignado.\n";
        echo "'Mis Solicitudes' funcionará correctamente para todos los usuarios.\n";
    } else {
        echo "\n⚠️ Aún quedan registros sin asignar que necesitan atención manual.\n";
    }

} catch (Exception $e) {
    echo "❌ ERROR: " . $e->getMessage() . "\n";
}
?>