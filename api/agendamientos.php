<?php
// Construir rutas absolutas para evitar problemas de inclusión
$rootPath = dirname(__DIR__);
require_once $rootPath . '/config/database.php';
require_once $rootPath . '/includes/functions.php';

// Configurar headers para CORS y JSON
header('Content-Type: application/json; charset=UTF-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Manejar preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Función para enviar respuesta JSON (evitar redeclaración si ya existe)
if (!function_exists('jsonResponse')) {
    function jsonResponse($data, $statusCode = 200) {
        http_response_code($statusCode);
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit();
    }
}

// Función para crear agendamiento (en tabla preinscripciones)
function crearAgendamiento($datos) {
    try {
        $sql = "INSERT INTO agendamientos (
            nombre_estudiante, 
            documento_estudiante, 
            colegio_id, 
            grado, 
            nombre_acudiente, 
            telefono_acudiente, 
            email_acudiente, 
            direccion, 
            fecha_visita,
            hora_visita,
            observaciones,
            estado,
            fecha_solicitud,
            usuario_id,
            documentos
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pendiente', NOW(), ?, ?)";
        
        $params = [
            $datos['nombre_estudiante'],
            $datos['documento_estudiante'],
            $datos['colegio_id'],
            $datos['grado'],
            $datos['nombre_acudiente'],
            $datos['telefono_acudiente'],
            $datos['email_acudiente'],
            $datos['direccion'],
            $datos['fecha_visita'],
            $datos['hora_visita'],
            $datos['observaciones'] ?? '',
            $datos['usuario_id'] ?? null,
            $datos['documentos'] ?? null // JSON string
        ];
        
        return insertAndGetId($sql, $params);
    } catch (Exception $e) {
        error_log("Error en crearAgendamiento: " . $e->getMessage());
        return false;
    }
}

// Función para obtener estadísticas de agendamientos
function getAgendamientosStats() {
    $sql = "SELECT
                COUNT(*) as total_agendamientos,
                COUNT(CASE WHEN estado = 'pendiente' THEN 1 END) as pendientes,
                COUNT(CASE WHEN estado = 'aprobada' OR estado = 'confirmado' THEN 1 END) as confirmados,
                COUNT(CASE WHEN estado = 'rechazada' OR estado = 'cancelado' THEN 1 END) as cancelados
            FROM agendamientos";
    return getRow($sql, []);
}

// Función para obtener estadísticas de agendamientos por colegio
function getAgendamientosStatsPorColegio($colegioId) {
    $sql = "SELECT
                COUNT(*) as total_agendamientos,
                COUNT(CASE WHEN estado = 'pendiente' THEN 1 END) as pendientes,
                COUNT(CASE WHEN estado = 'aprobada' OR estado = 'confirmado' THEN 1 END) as confirmados,
                COUNT(CASE WHEN estado = 'rechazada' OR estado = 'cancelado' THEN 1 END) as cancelados
            FROM agendamientos
            WHERE colegio_id = ?";
    return getRow($sql, [$colegioId]);
}

// Función para manejar la creación de agendamiento
function handleCreateAgendamiento() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    // Validar datos requeridos
    $requiredFields = [
        'nombre_estudiante', 'documento_estudiante', 'colegio_id', 'grado',
        'nombre_acudiente', 'telefono_acudiente', 'email_acudiente', 'direccion',
        'fecha_visita', 'hora_visita'
    ];
    
    foreach ($requiredFields as $field) {
        if (!isset($_POST[$field]) || empty($_POST[$field])) {
            jsonResponse(['success' => false, 'message' => "El campo '$field' es requerido."], 400);
        }
    }
    
    // Validar formato de email
    if (!filter_var($_POST['email_acudiente'], FILTER_VALIDATE_EMAIL)) {
        jsonResponse(['success' => false, 'message' => 'El formato del email no es válido.'], 400);
    }
    
    // Validar que el colegio existe
    $colegio = getRow("SELECT id FROM colegios WHERE id = ?", [$_POST['colegio_id']]);
    if (!$colegio) {
        jsonResponse(['success' => false, 'message' => 'El colegio seleccionado no existe.'], 400);
    }
    
    // Validar fecha de visita (debe ser futura)
    $fechaVisita = $_POST['fecha_visita'] . ' ' . $_POST['hora_visita'];
    if (strtotime($fechaVisita) <= time()) {
        jsonResponse(['success' => false, 'message' => 'La fecha y hora de visita debe ser futura.'], 400);
    }
    
    // Verificar límite de agendamientos en 24 horas (usando agendamientos)
    // IMPORTANTE: Usar LOWER() para comparación case-insensitive
    $sql24h = "SELECT COUNT(*) as total_24h FROM agendamientos WHERE LOWER(email_acudiente) = LOWER(?) AND fecha_solicitud >= DATE_SUB(NOW(), INTERVAL 24 HOUR)";
    $stats24h = getRow($sql24h, [$_POST['email_acudiente']]);
    
    if ($stats24h['total_24h'] >= 2) {
        jsonResponse(['success' => false, 'message' => 'Has alcanzado el límite de 2 agendamientos en 24 horas.'], 400);
    }
    
    // Verificar si ya existe un agendamiento para el mismo estudiante en el mismo colegio
    $sqlDuplicate = "SELECT id FROM agendamientos WHERE documento_estudiante = ? AND colegio_id = ? AND (estado = 'pendiente' OR estado = 'aprobada' OR estado = 'confirmado')";
    $existing = getRow($sqlDuplicate, [$_POST['documento_estudiante'], $_POST['colegio_id']]);
    
    if ($existing) {
        jsonResponse(['success' => false, 'message' => 'Ya existe un agendamiento activo para este estudiante en este colegio.'], 400);
    }

    // Manejo de archivos (documentos)
    $documentosPaths = [];
    if (isset($_FILES['documentos']) && !empty($_FILES['documentos']['name'][0])) {
        $uploadDir = '../uploads/documentos/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $totalFiles = count($_FILES['documentos']['name']);
        for ($i = 0; $i < $totalFiles; $i++) {
            if ($_FILES['documentos']['error'][$i] === UPLOAD_ERR_OK) {
                $tmpName = $_FILES['documentos']['tmp_name'][$i];
                $name = basename($_FILES['documentos']['name'][$i]);
                // Sanitizar nombre de archivo
                $name = preg_replace('/[^a-zA-Z0-9._-]/', '', $name);
                $newName = uniqid() . '_' . $name;
                $targetPath = $uploadDir . $newName;

                if (move_uploaded_file($tmpName, $targetPath)) {
                    // Guardar ruta relativa
                    $documentosPaths[] = 'uploads/documentos/' . $newName;
                } else {
                     error_log("Error al mover archivo subido: " . $name);
                }
            } else {
                error_log("Error en upload de archivo: " . $_FILES['documentos']['error'][$i]);
            }
        }
    }
    
    // Preparar datos para inserción
    $datos = [
        'nombre_estudiante' => trim($_POST['nombre_estudiante']),
        'documento_estudiante' => trim($_POST['documento_estudiante']),
        'colegio_id' => (int)$_POST['colegio_id'],
        'grado' => trim($_POST['grado']),
        'nombre_acudiente' => trim($_POST['nombre_acudiente']),
        'telefono_acudiente' => trim($_POST['telefono_acudiente']),
        'email_acudiente' => trim($_POST['email_acudiente']),
        'direccion' => trim($_POST['direccion']),
        'fecha_visita' => $_POST['fecha_visita'],
        'hora_visita' => $_POST['hora_visita'],
        'observaciones' => trim($_POST['observaciones'] ?? ''),
        'usuario_id' => $_SESSION['user_id'] ?? null,
        'documentos' => !empty($documentosPaths) ? json_encode($documentosPaths) : null
    ];
    
    try {
        $agendamientoId = crearAgendamiento($datos);
        if ($agendamientoId && $agendamientoId > 0) {
            error_log("Agendamiento creado exitosamente con ID: " . $agendamientoId);
            
            // Obtener estadísticas actualizadas
            $statsGlobal = getAgendamientosStats();
            $statsColegio = getAgendamientosStatsPorColegio((int)$datos['colegio_id']);
            
            jsonResponse([
                'success' => true,
                'message' => 'Agendamiento enviado exitosamente. Te contactaremos pronto.',
                'id' => $agendamientoId,
                'stats' => [
                    'global' => $statsGlobal,
                    'colegio' => $statsColegio
                ]
            ]);
        } else {
            error_log("Error: crearAgendamiento retornó falso o inválido.");
            jsonResponse(['success' => false, 'message' => 'Error al crear el agendamiento. Por favor, verifica los datos e intenta nuevamente.'], 500);
        }
    } catch (Exception $e) {
        error_log("Excepción en handleCreateAgendamiento: " . $e->getMessage());
        jsonResponse(['success' => false, 'message' => 'Error interno del servidor. Por favor, intenta nuevamente.'], 500);
    }
}

// Función para manejar la obtención de agendamientos
function handleGetAgendamientos() {
    session_start();
    
    // Verificar autenticación
    if (!isset($_SESSION['user_id'])) {
        jsonResponse(['success' => false, 'message' => 'No autorizado'], 401);
    }
    
    // Si se solicitan estadísticas, devolver solo estadísticas
    if (isset($_GET['stats']) && $_GET['stats'] == 1) {
        $statsGlobal = getAgendamientosStats();
        $statsColegio = null;
        if (isset($_GET['colegio_id']) && !empty($_GET['colegio_id'])) {
            $statsColegio = getAgendamientosStatsPorColegio((int)$_GET['colegio_id']);
        }
        jsonResponse([
            'success' => true,
            'stats' => [
                'global' => $statsGlobal,
                'colegio' => $statsColegio
            ]
        ]);
        return;
    }
    
    // Filtrar por rol de usuario
    $whereConditions = [];
    $params = [];
    
    if ($_SESSION['user_role'] === 'visitante') {
        // Visitantes solo ven sus propios agendamientos (por email o por ID de usuario)
        // IMPORTANTE: Usar LOWER() para comparación case-insensitive
        $whereConditions[] = "(LOWER(a.email_acudiente) = LOWER(?) OR a.usuario_id = ?)";
        $params[] = $_SESSION['user_email'];
        $params[] = $_SESSION['user_id'];
    } elseif ($_SESSION['user_role'] === 'admin' || $_SESSION['user_role'] === 'admin_colegio' || $_SESSION['user_role'] === 'admin_secretaria') {
        // Admins pueden filtrar por colegio
        if (isset($_GET['colegio_id']) && !empty($_GET['colegio_id'])) {
            $whereConditions[] = "a.colegio_id = ?";
            $params[] = (int)$_GET['colegio_id'];
        }
        // Si es admin de colegio, filtrar solo sus colegios (asumido lógica adicional si fuera necesario, aquí simplificado)
    }
    
    $whereClause = !empty($whereConditions) ? "WHERE " . implode(" AND ", $whereConditions) : "";
    
    $sql = "SELECT a.*, c.nombre as colegio_nombre 
            FROM agendamientos a 
            JOIN colegios c ON a.colegio_id = c.id 
            $whereClause
            ORDER BY a.fecha_solicitud DESC";
    
    try {
        $agendamientos = getRows($sql, $params);
        jsonResponse(['success' => true, 'agendamientos' => $agendamientos]);
    } catch (Exception $e) {
        error_log("Error en handleGetAgendamientos: " . $e->getMessage());
        jsonResponse(['success' => false, 'message' => 'Error al obtener agendamientos'], 500);
    }
}

// Función para manejar la actualización de agendamiento
function handleUpdateAgendamiento() {
    session_start();
    
    // Verificar autenticación y rol de admin
    if (!isset($_SESSION['user_id']) || !in_array($_SESSION['user_role'] ?? '', ['admin', 'admin_colegio', 'admin_secretaria'])) {
        jsonResponse(['success' => false, 'message' => 'No autorizado'], 401);
    }
    
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($input['id']) || !isset($input['estado'])) {
        jsonResponse(['success' => false, 'message' => 'ID y estado son requeridos'], 400);
    }
    
    $agendamientoId = (int)$input['id'];
    $estadoOriginal = $input['estado']; // Estado recibido desde el frontend
    $estado = $estadoOriginal;
    $mensaje = $input['mensaje'] ?? '';

    // Mapeo estados API -> DB
    // Los estados pueden venir como 'confirmado'/'cancelado' del frontend
    // Se convierten a 'aprobada'/'rechazada' para la DB
    if ($estado == 'confirmado') $estado = 'aprobada';
    if ($estado == 'cancelado') $estado = 'rechazada';
    
    // Validar estado
    $estadosValidos = ['pendiente', 'aprobada', 'rechazada', 'aceptado_usuario', 'rechazado_usuario'];
    if (!in_array($estado, $estadosValidos)) {
        jsonResponse(['success' => false, 'message' => 'Estado no válido'], 400);
    }
    
    try {
        $sql = "UPDATE agendamientos SET 
                estado = ?, 
                observaciones = CONCAT(IFNULL(observaciones, ''), '\nNota Admin: ', ?),
                fecha_revision = NOW(),
                admin_revisor_id = ?
                WHERE id = ?";
        
        // Nota: la tabla original no tenía mensaje_confirmacion, lo pongo en observaciones
        
        $result = executeQuery($sql, [$estado, $mensaje, $_SESSION['user_id'], $agendamientoId]);
        
        if ($result) {
            // Enviar notificación por email utilizando el estado original del frontend
            // (confirmado/cancelado) para que el contenido del correo sea coherente
            $notificacionEnviada = false;
            if (function_exists('enviarNotificacionAgendamiento')) {
                $notificacionEnviada = enviarNotificacionAgendamiento($agendamientoId, $estadoOriginal, $mensaje);
            }
            
            jsonResponse([
                'success' => true, 
                'message' => 'Agendamiento actualizado exitosamente',
                'notificacion_enviada' => $notificacionEnviada
            ]);
        } else {
            jsonResponse(['success' => false, 'message' => 'Error al actualizar agendamiento'], 500);
        }
    } catch (Exception $e) {
        error_log("Error en handleUpdateAgendamiento: " . $e->getMessage());
        jsonResponse(['success' => false, 'message' => 'Error interno del servidor'], 500);
    }
}

// Manejar diferentes métodos HTTP
$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'POST':
        handleCreateAgendamiento();
        break;
        
    case 'GET':
        handleGetAgendamientos();
        break;
        
    case 'PUT':
        handleUpdateAgendamiento();
        break;
        
    default:
        jsonResponse(['success' => false, 'message' => 'Método no permitido'], 405);
        break;
}
?>
