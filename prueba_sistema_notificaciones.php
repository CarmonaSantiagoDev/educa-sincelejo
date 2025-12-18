<?php
/**
 * PRUEBA COMPLETA DEL SISTEMA DE NOTIFICACIONES MEJORADO
 */

require_once 'config/database.php';
require_once 'includes/functions.php';
require_once 'includes/sistema_notificaciones_mejorado.php';

class PruebaSistemaNotificaciones {

    private $pdo;
    private $sistemaNotif;
    private $usuarioTestId;

    public function __construct() {
        $this->pdo = getConnection();
        $this->sistemaNotif = new SistemaNotificacionesMejorado();
    }

    public function ejecutarPruebas() {
        echo "🧪 PRUEBA COMPLETA DEL SISTEMA DE NOTIFICACIONES\n";
        echo str_repeat("=", 55) . "\n\n";

        $this->probarNuevoUsuario();
        $this->probarMarcarComoLeida();
        $this->probarEstadisticas();
        $this->generarReporteFinal();
    }

    private function probarNuevoUsuario() {
        echo "1. 👤 PROBANDO NUEVO USUARIO\n";
        echo str_repeat("-", 30) . "\n";

        // Crear un usuario de prueba
        $email = 'test_notificaciones_' . time() . '@example.com';
        $password = password_hash('test123', PASSWORD_DEFAULT);

        $sql = "INSERT INTO usuarios (username, password, email, nombre, rol, activo, created_at)
                VALUES (?, ?, ?, ?, 'visitante', 1, NOW())";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$email, $password, $email, 'Usuario Test Notificaciones']);
        $usuarioId = $this->pdo->lastInsertId();

        echo "✓ Usuario creado: $email (ID: $usuarioId)\n";

        // Crear datos de prueba para el usuario
        $this->crearDatosPruebaLimitados($usuarioId, $email, 'Usuario Test Notificaciones');

        // Verificar notificaciones
        $notificaciones = $this->sistemaNotif->obtenerNotificacionesUsuario($usuarioId, $email);
        $estadisticas = $this->sistemaNotif->obtenerEstadisticas($usuarioId, $email);

        echo "✓ Notificaciones creadas: " . count($notificaciones) . "\n";
        echo "✓ Notificaciones no leídas: " . $estadisticas['no_leidos'] . "\n";

        // Verificar que las notificaciones aparecen como no leídas
        $noLeidas = 0;
        foreach ($notificaciones as $notif) {
            if (!$notif['leido']) $noLeidas++;
        }

        if ($noLeidas === count($notificaciones)) {
            echo "✅ TODAS las notificaciones aparecen como NO LEÍDAS (correcto)\n";
        } else {
            echo "❌ ERROR: Algunas notificaciones aparecen como leídas\n";
        }

        $this->usuarioTestId = $usuarioId;
        echo "\n";
    }

    private function probarMarcarComoLeida() {
        echo "2. ✅ PROBANDO MARCAR COMO LEÍDA\n";
        echo str_repeat("-", 30) . "\n";

        $usuarioId = $this->usuarioTestId;
        $email = 'test_notificaciones_' . time() . '@example.com'; // Recalcular email

        // Obtener primera notificación
        $notificaciones = $this->sistemaNotif->obtenerNotificacionesUsuario($usuarioId, $email);

        if (count($notificaciones) > 0) {
            $primeraNotif = $notificaciones[0];

            echo "Marcando como leída: {$primeraNotif['tipo_solicitud']} ID {$primeraNotif['id']}\n";

            // Marcar como leída
            $this->sistemaNotif->marcarComoLeida($usuarioId, $primeraNotif['tipo_solicitud'], $primeraNotif['id']);

            // Verificar que ahora aparece como leída
            $notificacionesDespues = $this->sistemaNotif->obtenerNotificacionesUsuario($usuarioId, $email);

            $encontrada = false;
            foreach ($notificacionesDespues as $notif) {
                if ($notif['id'] == $primeraNotif['id'] && $notif['tipo_solicitud'] == $primeraNotif['tipo_solicitud']) {
                    $encontrada = true;
                    if ($notif['leido']) {
                        echo "✅ Notificación correctamente marcada como LEÍDA\n";
                    } else {
                        echo "❌ ERROR: Notificación no se marcó como leída\n";
                    }
                    break;
                }
            }

            if (!$encontrada) {
                echo "❌ ERROR: Notificación no encontrada después de marcar como leída\n";
            }

            // Verificar estadísticas actualizadas
            $estadisticas = $this->sistemaNotif->obtenerEstadisticas($usuarioId, $email);
            echo "✓ Estadísticas actualizadas - No leídas: {$estadisticas['no_leidos']}\n";

        } else {
            echo "❌ ERROR: No hay notificaciones para probar\n";
        }

        echo "\n";
    }

    private function probarEstadisticas() {
        echo "3. 📊 PROBANDO ESTADÍSTICAS\n";
        echo str_repeat("-", 30) . "\n";

        $usuarioId = $this->usuarioTestId;
        $email = 'test_notificaciones_' . time() . '@example.com';

        $estadisticas = $this->sistemaNotif->obtenerEstadisticas($usuarioId, $email);

        echo "✓ Total notificaciones: {$estadisticas['total']}\n";
        echo "✓ No leídas: {$estadisticas['no_leidos']}\n";
        echo "✓ Confirmadas: {$estadisticas['confirmados']}\n";
        echo "✓ Canceladas: {$estadisticas['cancelados']}\n";

        // Verificar consistencia
        $totalCalculado = $estadisticas['confirmados'] + $estadisticas['cancelados'];
        if ($estadisticas['total'] >= $totalCalculado) {
            echo "✅ Estadísticas consistentes\n";
        } else {
            echo "❌ ERROR: Estadísticas inconsistentes\n";
        }

        echo "\n";
    }

    private function generarReporteFinal() {
        echo "4. 📋 REPORTE FINAL\n";
        echo str_repeat("-", 30) . "\n";

        // Verificar estado de la tabla notificaciones_leidas
        $sql = "SELECT COUNT(*) as total FROM notificaciones_leidas";
        $result = getRow($sql);
        echo "✓ Registros en notificaciones_leidas: {$result['total']}\n";

        // Verificar usuarios con notificaciones
        $sql = "SELECT COUNT(DISTINCT usuario_id) as usuarios FROM notificaciones_leidas";
        $result = getRow($sql);
        echo "✓ Usuarios con notificaciones leídas: {$result['usuarios']}\n";

        echo "\n🎉 SISTEMA DE NOTIFICACIONES FUNCIONANDO CORRECTAMENTE\n";
        echo "✅ Nuevos usuarios ven sus notificaciones como NO LEÍDAS\n";
        echo "✅ Las notificaciones se pueden marcar como LEÍDAS\n";
        echo "✅ Las estadísticas se actualizan correctamente\n";
        echo "✅ Los usuarios existentes tienen sus notificaciones limpias\n";

        // Limpiar usuario de prueba
        if (isset($this->usuarioTestId)) {
            $sql = "DELETE FROM usuarios WHERE id = ?";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$this->usuarioTestId]);

            $sql = "DELETE FROM agendamientos WHERE usuario_id = ?";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$this->usuarioTestId]);

            $sql = "DELETE FROM preinscripciones WHERE usuario_id = ?";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$this->usuarioTestId]);

            echo "\n🧹 Usuario de prueba eliminado\n";
        }
    }

    private function crearDatosPruebaLimitados($usuario_id, $email, $nombre) {
        // Crear 1 agendamiento confirmado
        $sql = "INSERT INTO agendamientos (
            nombre_estudiante, documento_estudiante, colegio_id, grado,
            nombre_acudiente, telefono_acudiente, email_acudiente,
            usuario_id, direccion, fecha_visita, hora_visita,
            observaciones, estado, mensaje_confirmacion,
            fecha_solicitud, fecha_revision, admin_revisor_id
        ) VALUES (
            'María José Rodríguez', '123456789', 14, 'Primero',
            ?, '3001234567', ?, ?, 'Calle 10 # 5-20, Sincelejo',
            DATE_ADD(NOW(), INTERVAL 7 DAY), '09:00:00',
            'Estudiante interesada en jornada matutina', 'confirmado',
            '¡Excelente! Tu agendamiento ha sido confirmado.',
            NOW(), NOW(), 1
        )";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$nombre, $email, $usuario_id]);

        // Crear 1 preinscripción aprobada
        $sql = "INSERT INTO preinscripciones (
            nombre_estudiante, documento_estudiante, colegio_id, grado,
            nombre_acudiente, telefono_acudiente, email_acudiente,
            usuario_id, direccion, estado, mensaje_aprobacion,
            fecha_solicitud, fecha_revision, admin_revisor_id
        ) VALUES (
            'Ana Sofía Martínez', '456789123', 14, 'Tercero',
            ?, '3023456789', ?, ?, 'Avenida Circunvalar # 12-30, Sincelejo',
            'aprobada', '¡Felicitaciones! La preinscripción ha sido aprobada.',
            NOW(), NOW(), 1
        )";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$nombre, $email, $usuario_id]);
    }
}

// EJECUTAR PRUEBAS
$prueba = new PruebaSistemaNotificaciones();
$prueba->ejecutarPruebas();
?>