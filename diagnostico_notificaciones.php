<?php
// Diagnóstico completo del sistema de notificaciones y preinscripciones
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "=== DIAGNÓSTICO COMPLETO: NOTIFICACIONES Y PREINSCRIPCIONES ===\n\n";

require_once 'config/database.php';
require_once 'includes/functions.php';

try {
    $pdo = getConnection();
    echo "✓ Conexión a BD exitosa\n\n";

    // 1. Verificar usuarios
    echo "1. USUARIOS EN EL SISTEMA:\n";
    $usuarios = $pdo->query("SELECT id, nombre, email, rol FROM usuarios LIMIT 5")->fetchAll();
    foreach ($usuarios as $user) {
        echo "   - ID: {$user['id']}, Nombre: {$user['nombre']}, Email: {$user['email']}, Rol: {$user['rol']}\n";
    }
    echo "\n";

    // 2. Verificar preinscripciones
    echo "2. PREINSCRIPCIONES:\n";
    $preinscripciones = $pdo->query("SELECT id, usuario_id, email_acudiente, estado, fecha_revision, fecha_solicitud FROM preinscripciones ORDER BY id DESC LIMIT 10")->fetchAll();
    echo "   Total preinscripciones: " . count($preinscripciones) . "\n";
    foreach ($preinscripciones as $pre) {
        echo "   - ID: {$pre['id']}, Usuario: " . ($pre['usuario_id'] ?? 'NULL') . ", Email: {$pre['email_acudiente']}, Estado: {$pre['estado']}, Revisión: " . ($pre['fecha_revision'] ?? 'NULL') . "\n";
    }
    echo "\n";

    // 3. Verificar agendamientos
    echo "3. AGENDAMIENTOS:\n";
    $agendamientos = $pdo->query("SELECT id, usuario_id, email_acudiente, estado, fecha_revision FROM agendamientos ORDER BY id DESC LIMIT 10")->fetchAll();
    echo "   Total agendamientos: " . count($agendamientos) . "\n";
    foreach ($agendamientos as $ag) {
        echo "   - ID: {$ag['id']}, Usuario: " . ($ag['usuario_id'] ?? 'NULL') . ", Email: {$ag['email_acudiente']}, Estado: {$ag['estado']}, Revisión: " . ($ag['fecha_revision'] ?? 'NULL') . "\n";
    }
    echo "\n";

    // 4. Probar API de notificaciones con usuario específico
    echo "4. PRUEBA API NOTIFICACIONES:\n";
    session_start();
    $_SESSION['user_id'] = 1;
    $_SESSION['user_email'] = 'admin@sincelejo.edu.co';
    $_SESSION['user_role'] = 'visitante';
    $_SERVER['REQUEST_METHOD'] = 'GET';

    ob_start();
    include 'api/notificaciones.php';
    $output = ob_get_clean();

    $data = json_decode($output, true);
    if (json_last_error() === JSON_ERROR_NONE) {
        echo "   ✓ API responde correctamente\n";
        echo "   - Notificaciones: " . count($data['notificaciones'] ?? []) . "\n";
        echo "   - Estadísticas: Total=" . ($data['estadisticas']['total'] ?? 0) . ", Confirmados=" . ($data['estadisticas']['confirmados'] ?? 0) . "\n";

        if (!empty($data['notificaciones'])) {
            echo "   Notificaciones encontradas:\n";
            foreach ($data['notificaciones'] as $notif) {
                echo "     * {$notif['titulo']} - {$notif['estado']} - {$notif['colegio']}\n";
            }
        }
    } else {
        echo "   ✗ Error en API: " . substr($output, 0, 200) . "\n";
    }
    echo "\n";

    // 5. Verificar estadísticas del dashboard
    echo "5. ESTADÍSTICAS DEL DASHBOARD:\n";
    $userId = 1;
    $userEmail = 'admin@sincelejo.edu.co';

    $sql = "SELECT
                (SELECT COUNT(*) FROM agendamientos WHERE (usuario_id = ? OR email_acudiente = ?)) +
                (SELECT COUNT(*) FROM preinscripciones WHERE (usuario_id = ? OR email_acudiente = ?)) as total_solicitudes,
                (SELECT COUNT(*) FROM preinscripciones WHERE (usuario_id = ? OR email_acudiente = ?)) as total_preinscripciones";

    $stats = getRow($sql, [$userId, $userEmail, $userId, $userEmail, $userId, $userEmail]);
    echo "   - Total solicitudes: " . ($stats['total_solicitudes'] ?? 0) . "\n";
    echo "   - Total preinscripciones: " . ($stats['total_preinscripciones'] ?? 0) . "\n";

} catch (Exception $e) {
    echo "✗ Error: " . $e->getMessage() . "\n";
}

echo "\n=== DIAGNÓSTICO COMPLETADO ===\n";
?>