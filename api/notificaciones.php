<?php
/**
 * API para obtener notificaciones de agendamientos
 * Sistema mejorado con notificaciones leídas
 */

// Construir rutas absolutas para evitar problemas de inclusión
$rootPath = dirname(__DIR__);
require_once $rootPath . '/config/database.php';
require_once $rootPath . '/includes/functions.php';
require_once $rootPath . '/includes/sistema_notificaciones_mejorado.php';

session_start();

// Verificar autenticación
if (!isAuthenticated() || $_SESSION['user_role'] !== 'visitante') {
    jsonResponse(['success' => false, 'message' => 'No autorizado'], 401);
}

$userEmail = $_SESSION['user_email'];
$userId = $_SESSION['user_id'];
$method = $_SERVER['REQUEST_METHOD'];

$sistemaNotificaciones = new SistemaNotificacionesMejorado();

switch ($method) {
    case 'GET':
        handleGetNotificaciones();
        break;

    case 'POST':
        handleMarcarLeida();
        break;

    default:
        jsonResponse(['success' => false, 'message' => 'Método no permitido'], 405);
        break;
}

function handleGetNotificaciones() {
    global $userId, $userEmail, $sistemaNotificaciones;

    try {
        $notificaciones = $sistemaNotificaciones->obtenerNotificacionesUsuario($userId, $userEmail);
        $estadisticas = $sistemaNotificaciones->obtenerEstadisticas($userId, $userEmail);

        jsonResponse([
            'success' => true,
            'notificaciones' => $notificaciones,
            'estadisticas' => $estadisticas
        ]);

    } catch (Exception $e) {
        error_log("Error en handleGetNotificaciones: " . $e->getMessage());
        jsonResponse(['success' => false, 'message' => 'Error al obtener notificaciones'], 500);
    }
}

function handleMarcarLeida() {
    global $userId, $sistemaNotificaciones;

    try {
        $input = json_decode(file_get_contents('php://input'), true);

        if (!$input || !isset($input['tipo']) || !isset($input['registro_id'])) {
            jsonResponse(['success' => false, 'message' => 'Datos incompletos'], 400);
        }

        $tipo = $input['tipo'];
        $registroId = (int)$input['registro_id'];

        if (!in_array($tipo, ['agendamiento', 'preinscripcion'])) {
            jsonResponse(['success' => false, 'message' => 'Tipo de notificación inválido'], 400);
        }

        $sistemaNotificaciones->marcarComoLeida($userId, $tipo, $registroId);

        jsonResponse([
            'success' => true,
            'message' => 'Notificación marcada como leída'
        ]);

    } catch (Exception $e) {
        error_log("Error en handleMarcarLeida: " . $e->getMessage());
        jsonResponse(['success' => false, 'message' => 'Error al marcar notificación como leída'], 500);
    }
}
?>