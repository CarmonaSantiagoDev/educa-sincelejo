<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

// Construir rutas absolutas para evitar problemas de inclusión
$rootPath = dirname(__DIR__);
require_once $rootPath . '/config/database.php';
require_once $rootPath . '/includes/functions.php';

$method = $_SERVER['REQUEST_METHOD'];

try {
    switch ($method) {
        case 'GET':
            handleGetColegios();
            break;
        case 'POST':
            handleCreateColegio();
            break;
        case 'PUT':
            handleUpdateColegio();
            break;
        case 'DELETE':
            handleDeleteColegio();
            break;
        default:
            jsonResponse(['success' => false, 'message' => 'Método no permitido'], 405);
    }
} catch (Exception $e) {
    jsonResponse(['success' => false, 'message' => 'Error interno: ' . $e->getMessage()], 500);
}

function handleGetColegios() {
    $filtros = [];
    
    // Obtener parámetros de filtro
    if (isset($_GET['tipo']) && !empty($_GET['tipo'])) {
        $filtros['tipo'] = cleanInput($_GET['tipo']);
    }
    if (isset($_GET['jornada']) && !empty($_GET['jornada'])) {
        $filtros['jornada'] = cleanInput($_GET['jornada']);
    }
    if (isset($_GET['zona']) && !empty($_GET['zona'])) {
        $filtros['zona'] = cleanInput($_GET['zona']);
    }
    
    // Si se solicita un colegio específico
    if (isset($_GET['id'])) {
        $colegioId = (int)$_GET['id'];
        $sql = "SELECT c.*, 
                (SELECT AVG(calificacion) FROM calificaciones WHERE colegio_id = c.id) as promedio_calificacion,
                (SELECT COUNT(*) FROM calificaciones WHERE colegio_id = c.id) as total_calificaciones
                FROM colegios c WHERE c.id = ? AND c.activo = 1";
        
        $colegio = getRow($sql, [$colegioId]);
        
        if ($colegio) {
            jsonResponse(['success' => true, 'colegio' => $colegio]);
        } else {
            jsonResponse(['success' => false, 'message' => 'Colegio no encontrado'], 404);
        }
    }
    
    // Obtener colegios con filtros
    // Si no se especifica 'todos', solo mostrar colegios destacados (para página principal)
    if (!isset($_GET['todos'])) {
        $filtros['destacado'] = true;
    }
    
    $colegios = getColegios($filtros);
    jsonResponse(['success' => true, 'colegios' => $colegios]);
}

function handleCreateColegio() {
    // Verificar si el usuario está autenticado y tiene permisos
    session_start();
    if (!isAuthenticated() || !hasRole('admin_secretaria')) {
        jsonResponse(['success' => false, 'message' => 'No tienes permisos para crear colegios'], 403);
    }
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    // Validar datos requeridos
    $required = ['nombre', 'tipo', 'direccion', 'jornada', 'calendario'];
    foreach ($required as $field) {
        if (!isset($data[$field]) || empty($data[$field])) {
            jsonResponse(['success' => false, 'message' => "El campo $field es requerido"], 400);
        }
    }
    
    // Validar tipo de colegio
    if (!in_array($data['tipo'], ['publico', 'privado'])) {
        jsonResponse(['success' => false, 'message' => 'Tipo de colegio inválido'], 400);
    }
    
    // Validar jornada
    if (!in_array($data['jornada'], ['mañana', 'tarde', 'completa'])) {
        jsonResponse(['success' => false, 'message' => 'Jornada inválida'], 400);
    }
    
    // Validar calendario
    if (!in_array($data['calendario'], ['A', 'B'])) {
        jsonResponse(['success' => false, 'message' => 'Calendario inválido'], 400);
    }
    
    $sql = "INSERT INTO colegios (nombre, tipo, direccion, telefono, email, zona, jornada, calendario, niveles_educativos, descripcion) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    
    $params = [
        cleanInput($data['nombre']),
        $data['tipo'],
        cleanInput($data['direccion']),
        isset($data['telefono']) ? cleanInput($data['telefono']) : null,
        isset($data['email']) ? cleanInput($data['email']) : null,
        isset($data['zona']) ? cleanInput($data['zona']) : null,
        $data['jornada'],
        $data['calendario'],
        isset($data['niveles_educativos']) ? json_encode($data['niveles_educativos']) : null,
        isset($data['descripcion']) ? cleanInput($data['descripcion']) : null
    ];
    
    $colegioId = insertAndGetId($sql, $params);
    
    if ($colegioId) {
        jsonResponse(['success' => true, 'message' => 'Colegio creado exitosamente', 'id' => $colegioId]);
    } else {
        jsonResponse(['success' => false, 'message' => 'Error al crear el colegio'], 500);
    }
}

function handleUpdateColegio() {
    // Verificar si el usuario está autenticado y tiene permisos
    session_start();
    if (!isAuthenticated() || !hasRole('admin_secretaria')) {
        jsonResponse(['success' => false, 'message' => 'No tienes permisos para actualizar colegios'], 403);
    }
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($data['id'])) {
        jsonResponse(['success' => false, 'message' => 'ID del colegio es requerido'], 400);
    }
    
    $colegioId = (int)$data['id'];
    
    // Verificar si el colegio existe
    $existing = getRow("SELECT id FROM colegios WHERE id = ?", [$colegioId]);
    if (!$existing) {
        jsonResponse(['success' => false, 'message' => 'Colegio no encontrado'], 404);
    }
    
    // Construir query de actualización
    $updates = [];
    $params = [];
    
    $fields = ['nombre', 'tipo', 'direccion', 'telefono', 'email', 'zona', 'jornada', 'calendario', 'descripcion'];
    foreach ($fields as $field) {
        if (isset($data[$field])) {
            $updates[] = "$field = ?";
            $params[] = cleanInput($data[$field]);
        }
    }
    
    if (isset($data['niveles_educativos'])) {
        $updates[] = "niveles_educativos = ?";
        $params[] = json_encode($data['niveles_educativos']);
    }
    
    if (empty($updates)) {
        jsonResponse(['success' => false, 'message' => 'No hay datos para actualizar'], 400);
    }
    
    $params[] = $colegioId;
    $sql = "UPDATE colegios SET " . implode(', ', $updates) . " WHERE id = ?";
    
    $result = executeQuery($sql, $params);
    
    if ($result) {
        jsonResponse(['success' => true, 'message' => 'Colegio actualizado exitosamente']);
    } else {
        jsonResponse(['success' => false, 'message' => 'Error al actualizar el colegio'], 500);
    }
}

function handleDeleteColegio() {
    // Verificar si el usuario está autenticado y tiene permisos
    session_start();
    if (!isAuthenticated() || !hasRole('admin_secretaria')) {
        jsonResponse(['success' => false, 'message' => 'No tienes permisos para eliminar colegios'], 403);
    }
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($data['id'])) {
        jsonResponse(['success' => false, 'message' => 'ID del colegio es requerido'], 400);
    }
    
    $colegioId = (int)$data['id'];
    
    // Soft delete - marcar como inactivo
    $sql = "UPDATE colegios SET activo = 0 WHERE id = ?";
    $result = executeQuery($sql, [$colegioId]);
    
    if ($result) {
        jsonResponse(['success' => true, 'message' => 'Colegio eliminado exitosamente']);
    } else {
        jsonResponse(['success' => false, 'message' => 'Error al eliminar el colegio'], 500);
    }
}
?> 