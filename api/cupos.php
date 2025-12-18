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
            handleGetCupos();
            break;
        case 'POST':
            handleCreateCupo();
            break;
        case 'PUT':
            handleUpdateCupo();
            break;
        default:
            jsonResponse(['success' => false, 'message' => 'Método no permitido'], 405);
    }
} catch (Exception $e) {
    jsonResponse(['success' => false, 'message' => 'Error interno: ' . $e->getMessage()], 500);
}

function handleGetCupos() {
    // Si se solicita cupos de un colegio específico
    if (isset($_GET['colegio_id'])) {
        $colegioId = (int)$_GET['colegio_id'];
        $etapa = isset($_GET['etapa']) ? cleanInput($_GET['etapa']) : null;
        $grado = isset($_GET['grado']) ? cleanInput($_GET['grado']) : null;
        // Obtener información del colegio
        $colegio = getRow("SELECT id, nombre, tipo, direccion FROM colegios WHERE id = ? AND activo = 1", [$colegioId]);
        if (!$colegio) {
            jsonResponse(['success' => false, 'message' => 'Colegio no encontrado'], 404);
        }
        // Obtener cupos filtrando por etapa y grado
        $where = "colegio_id = ?";
        $params = [$colegioId];
        if ($etapa) {
            $where .= " AND etapa = ?";
            $params[] = $etapa;
        }
        if ($grado) {
            $where .= " AND grado = ?";
            $params[] = $grado;
        }
        $cupos = getRows("SELECT * FROM cupos WHERE $where", $params);
        
        // Calcular cupos disponibles automáticamente para cada cupo
        foreach ($cupos as &$cupo) {
            // Contar preinscripciones aprobadas para este grado
            $sql_aprobadas = "SELECT COUNT(*) as aprobadas FROM preinscripciones WHERE colegio_id = ? AND grado = ? AND estado = 'aprobada'";
            $resultado = getRow($sql_aprobadas, [$colegioId, $cupo['grado']]);
            $ocupados = intval($resultado['aprobadas'] ?? 0);
            
            // Calcular disponibles automáticamente
            $disponibles = max(0, $cupo['cupos_total'] - $ocupados);
            
            // Actualizar los valores en el array
            $cupo['cupos_disponibles'] = $disponibles;
            $cupo['cupos_ocupados'] = $ocupados;
        }
        
        jsonResponse([
            'success' => true, 
            'cupos' => $cupos, 
            'colegio' => $colegio
        ]);
    }
    
    // Obtener todos los cupos (acceso público)
    $sql = "SELECT c.*, co.nombre as colegio_nombre, co.tipo as colegio_tipo 
            FROM cupos c 
            JOIN colegios co ON c.colegio_id = co.id 
            WHERE co.activo = 1 
            ORDER BY co.nombre, c.grado";
    
    $cupos = getRows($sql);
    
    // Calcular cupos disponibles automáticamente para cada cupo
    foreach ($cupos as &$cupo) {
        // Contar preinscripciones aprobadas para este grado
        $sql_aprobadas = "SELECT COUNT(*) as aprobadas FROM preinscripciones WHERE colegio_id = ? AND grado = ? AND estado = 'aprobada'";
        $resultado = getRow($sql_aprobadas, [$cupo['colegio_id'], $cupo['grado']]);
        $ocupados = intval($resultado['aprobadas'] ?? 0);
        
        // Calcular disponibles automáticamente
        $disponibles = max(0, $cupo['cupos_total'] - $ocupados);
        
        // Actualizar los valores en el array
        $cupo['cupos_disponibles'] = $disponibles;
        $cupo['cupos_ocupados'] = $ocupados;
    }
    
    jsonResponse(['success' => true, 'cupos' => $cupos]);
}

function handleCreateCupo() {
    // Verificar si el usuario está autenticado y tiene permisos
    session_start();
    if (!isAuthenticated()) {
        jsonResponse(['success' => false, 'message' => 'No autorizado'], 401);
    }
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    // Validar datos requeridos
    $required = ['colegio_id', 'grado', 'cupos_disponibles', 'cupos_ocupados', 'cupos_total'];
    foreach ($required as $field) {
        if (!isset($data[$field])) {
            jsonResponse(['success' => false, 'message' => "El campo $field es requerido"], 400);
        }
    }
    
    $colegioId = (int)$data['colegio_id'];
    $grado = cleanInput($data['grado']);
    
    // Validar grado
    $grados_validos = ['Transición','1','2','3','4','5','6','7','8','9','10','11'];
    if (!in_array($grado, $grados_validos)) {
        jsonResponse(['success' => false, 'message' => 'Grado inválido'], 400);
    }
    
    // Verificar si el colegio existe
    $colegio = getRow("SELECT id FROM colegios WHERE id = ? AND activo = 1", [$colegioId]);
    if (!$colegio) {
        jsonResponse(['success' => false, 'message' => 'Colegio no encontrado'], 404);
    }
    
    // Verificar si ya existe un cupo para este colegio y grado
    $existing = getRow("SELECT id FROM cupos WHERE colegio_id = ? AND grado = ?", [$colegioId, $grado]);
    if ($existing) {
        jsonResponse(['success' => false, 'message' => 'Ya existe un cupo para este colegio y grado'], 409);
    }
    
    $cuposDisponibles = (int)$data['cupos_disponibles'];
    $cuposOcupados = (int)$data['cupos_ocupados'];
    $cuposTotal = (int)$data['cupos_total'];
    
    // Validar que los números sean coherentes
    if ($cuposDisponibles + $cuposOcupados > $cuposTotal) {
        jsonResponse(['success' => false, 'message' => 'La suma de cupos disponibles y ocupados no puede ser mayor al total'], 400);
    }
    
    $sql = "INSERT INTO cupos (colegio_id, grado, cupos_disponibles, cupos_ocupados, cupos_total) VALUES (?, ?, ?, ?, ?)";
    $params = [$colegioId, $grado, $cuposDisponibles, $cuposOcupados, $cuposTotal];
    
    $cupoId = insertAndGetId($sql, $params);
    
    if ($cupoId) {
        jsonResponse(['success' => true, 'message' => 'Cupo creado exitosamente', 'id' => $cupoId]);
    } else {
        jsonResponse(['success' => false, 'message' => 'Error al crear el cupo'], 500);
    }
}

function handleUpdateCupo() {
    // Verificar si el usuario está autenticado y tiene permisos
    session_start();
    if (!isAuthenticated()) {
        jsonResponse(['success' => false, 'message' => 'No autorizado'], 401);
    }
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($data['id'])) {
        jsonResponse(['success' => false, 'message' => 'ID del cupo es requerido'], 400);
    }
    
    $cupoId = (int)$data['id'];
    
    // Verificar si el cupo existe
    $existing = getRow("SELECT * FROM cupos WHERE id = ?", [$cupoId]);
    if (!$existing) {
        jsonResponse(['success' => false, 'message' => 'Cupo no encontrado'], 404);
    }
    
    // Construir query de actualización
    $updates = [];
    $params = [];
    
    $fields = ['cupos_disponibles', 'cupos_ocupados', 'cupos_total'];
    foreach ($fields as $field) {
        if (isset($data[$field])) {
            $updates[] = "$field = ?";
            $params[] = (int)$data[$field];
        }
    }
    
    if (empty($updates)) {
        jsonResponse(['success' => false, 'message' => 'No hay datos para actualizar'], 400);
    }
    
    // Validar que los números sean coherentes
    $cuposDisponibles = isset($data['cupos_disponibles']) ? (int)$data['cupos_disponibles'] : $existing['cupos_disponibles'];
    $cuposOcupados = isset($data['cupos_ocupados']) ? (int)$data['cupos_ocupados'] : $existing['cupos_ocupados'];
    $cuposTotal = isset($data['cupos_total']) ? (int)$data['cupos_total'] : $existing['cupos_total'];
    
    if ($cuposDisponibles + $cuposOcupados > $cuposTotal) {
        jsonResponse(['success' => false, 'message' => 'La suma de cupos disponibles y ocupados no puede ser mayor al total'], 400);
    }
    
    $params[] = $cupoId;
    $sql = "UPDATE cupos SET " . implode(', ', $updates) . " WHERE id = ?";
    
    $result = executeQuery($sql, $params);
    
    if ($result) {
        jsonResponse(['success' => true, 'message' => 'Cupo actualizado exitosamente']);
    } else {
        jsonResponse(['success' => false, 'message' => 'Error al actualizar el cupo'], 500);
    }
}

// Función para obtener estadísticas de cupos
function getCuposStats() {
    $sql = "SELECT 
                COUNT(DISTINCT colegio_id) as total_colegios,
                SUM(cupos_disponibles) as total_disponibles,
                SUM(cupos_ocupados) as total_ocupados,
                SUM(cupos_total) as total_cupos
            FROM cupos c 
            JOIN colegios co ON c.colegio_id = co.id 
            WHERE co.activo = 1";
    
    return getRow($sql);
}

// Función para obtener cupos por zona
function getCuposPorZona() {
    $sql = "SELECT 
                co.zona,
                COUNT(DISTINCT co.id) as total_colegios,
                SUM(c.cupos_disponibles) as cupos_disponibles,
                SUM(c.cupos_ocupados) as cupos_ocupados
            FROM cupos c 
            JOIN colegios co ON c.colegio_id = co.id 
            WHERE co.activo = 1 AND co.zona IS NOT NULL
            GROUP BY co.zona
            ORDER BY co.zona";
    
    return getRows($sql);
}

// Función para obtener cupos por grado
function getCuposPorGrado() {
    $sql = "SELECT 
                c.grado,
                COUNT(DISTINCT c.colegio_id) as total_colegios,
                SUM(c.cupos_disponibles) as cupos_disponibles,
                SUM(c.cupos_ocupados) as cupos_ocupados,
                SUM(c.cupos_total) as cupos_total
            FROM cupos c 
            JOIN colegios co ON c.colegio_id = co.id 
            WHERE co.activo = 1
            GROUP BY c.grado
            ORDER BY c.grado";
    
    return getRows($sql);
}
?> 