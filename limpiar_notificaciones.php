<?php
/**
 * SCRIPT PARA MARCAR NOTIFICACIONES EXISTENTES COMO LEÍDAS
 * Esto es necesario porque las notificaciones de prueba creadas anteriormente
 * no deberían aparecer como "nuevas" para usuarios existentes
 */

require_once 'config/database.php';
require_once 'includes/sistema_notificaciones_mejorado.php';

class LimpiadorNotificaciones {

    private $pdo;
    private $sistemaNotif;

    public function __construct() {
        $this->pdo = getConnection();
        $this->sistemaNotif = new SistemaNotificacionesMejorado();
    }

    /**
     * Marcar todas las notificaciones existentes como leídas para todos los usuarios
     */
    public function marcarTodasComoLeidas() {
        echo "🔔 MARCANDO TODAS LAS NOTIFICACIONES EXISTENTES COMO LEÍDAS\n";
        echo str_repeat("=", 60) . "\n\n";

        // Obtener todos los usuarios activos
        $sql = "SELECT id, nombre, email FROM usuarios WHERE activo = 1";
        $usuarios = getRows($sql);

        echo "Procesando " . count($usuarios) . " usuarios...\n\n";

        foreach ($usuarios as $usuario) {
            echo "Procesando usuario: {$usuario['nombre']} (ID: {$usuario['id']})\n";

            // Obtener todas las notificaciones del usuario
            $notificaciones = $this->sistemaNotif->obtenerNotificacionesUsuario($usuario['id'], $usuario['email']);

            $marcadas = 0;
            foreach ($notificaciones as $notif) {
                if (!$notif['leido']) {
                    $this->sistemaNotif->marcarComoLeida($usuario['id'], $notif['tipo_solicitud'], $notif['id']);
                    $marcadas++;
                }
            }

            echo "  ✓ Marcadas como leídas: $marcadas notificaciones\n";
        }

        echo "\n✅ PROCESO COMPLETADO\n";
        echo "Todas las notificaciones existentes han sido marcadas como leídas.\n";
        echo "Los nuevos usuarios tendrán sus notificaciones marcadas como no leídas inicialmente.\n";
    }

    /**
     * Limpiar notificaciones antiguas (más de 90 días)
     */
    public function limpiarNotificacionesAntiguas() {
        echo "\n🧹 LIMPIANDO NOTIFICACIONES ANTIGUAS (>90 días)\n";

        // Eliminar registros de notificaciones_leidas antiguos
        $sql = "DELETE FROM notificaciones_leidas
                WHERE fecha_leida < DATE_SUB(NOW(), INTERVAL 90 DAY)";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();
        $eliminadas = $stmt->rowCount();

        echo "✓ Eliminadas $eliminadas notificaciones leídas antiguas\n";
    }

    /**
     * Verificar estado actual de notificaciones
     */
    public function verificarEstado() {
        echo "\n📊 ESTADO ACTUAL DE NOTIFICACIONES\n";
        echo str_repeat("-", 40) . "\n";

        // Contar notificaciones por usuario
        $sql = "SELECT
            u.nombre,
            COUNT(DISTINCT a.id) as agendamientos,
            COUNT(DISTINCT p.id) as preinscripciones,
            COUNT(DISTINCT nl.id) as leidas
        FROM usuarios u
        LEFT JOIN agendamientos a ON u.id = a.usuario_id AND a.fecha_revision IS NOT NULL
        LEFT JOIN preinscripciones p ON u.id = p.usuario_id AND p.fecha_revision IS NOT NULL
        LEFT JOIN notificaciones_leidas nl ON u.id = nl.usuario_id
        WHERE u.activo = 1
        GROUP BY u.id, u.nombre
        ORDER BY u.nombre";

        $estado = getRows($sql);

        foreach ($estado as $user) {
            $total = $user['agendamientos'] + $user['preinscripciones'];
            echo "👤 {$user['nombre']}: {$total} notificaciones ({$user['leidas']} leídas)\n";
        }
    }
}

// EJECUTAR LIMPIEZA
$limpiador = new LimpiadorNotificaciones();
$limpiador->marcarTodasComoLeidas();
$limpiador->limpiarNotificacionesAntiguas();
$limpiador->verificarEstado();
?>