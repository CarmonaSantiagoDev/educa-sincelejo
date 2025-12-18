<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

$method = $_SERVER['REQUEST_METHOD'];

try {
    switch ($method) {
        case 'GET':
            handleGetPreinscripciones();
            break;
        case 'POST':
            handleCreatePreinscripcion();
            break;
        case 'PUT':
            handleUpdatePreinscripcion();
            break;
        default:
            jsonResponse(['success' => false, 'message' => 'Método no permitido'], 405);
    }
} catch (Exception $e) {
    error_log("Error en API preinscripciones (sin email): " . $e->getMessage());
    jsonResponse(['success' => false, 'message' => 'Error interno del servidor. Por favor, intenta nuevamente.'], 500);
}

function handleGetPreinscripciones() {
    session_start();
    
    // Si no está autenticado, solo puede ver sus propias preinscripciones (por email)
    if (!isAuthenticated()) {
        if (isset($_GET['email'])) {
            $email = cleanInput($_GET['email']);
            $sql = "SELECT p.*, c.nombre as colegio_nombre 
                    FROM preinscripciones p 
                    JOIN colegios c ON p.colegio_id = c.id 
                    WHERE p.email_acudiente = ? 
                    ORDER BY p.fecha_solicitud DESC";
            $preinscripciones = getRows($sql, [$email]);
            jsonResponse(['success' => true, 'preinscripciones' => $preinscripciones]);
        } else {
            jsonResponse(['success' => false, 'message' => 'Email requerido para consultar preinscripciones'], 400);
        }
    }
    
    // Para administradores autenticados
    $filtros = [];
    $params = [];
    
    if (isset($_GET['estado']) && !empty($_GET['estado'])) {
        $filtros[] = "p.estado = ?";
        $params[] = cleanInput($_GET['estado']);
    }
    
    if (isset($_GET['colegio_id']) && !empty($_GET['colegio_id'])) {
        $filtros[] = "p.colegio_id = ?";
        $params[] = (int)$_GET['colegio_id'];
    }
    
    if (isset($_GET['grado']) && !empty($_GET['grado'])) {
        $filtros[] = "p.grado = ?";
        $params[] = cleanInput($_GET['grado']);
    }
    
    $whereClause = !empty($filtros) ? "WHERE " . implode(" AND ", $filtros) : "";
    
    $sql = "SELECT p.*, c.nombre as colegio_nombre, c.tipo as colegio_tipo,
                   u.nombre as admin_revisor_nombre
            FROM preinscripciones p 
            JOIN colegios c ON p.colegio_id = c.id 
            LEFT JOIN usuarios u ON p.admin_revisor_id = u.id 
            $whereClause
            ORDER BY p.fecha_solicitud DESC";
    
    $preinscripciones = getRows($sql, $params);
    jsonResponse(['success' => true, 'preinscripciones' => $preinscripciones]);
}

function handleCreatePreinscripcion() {
    // Validar que sea una solicitud POST
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        jsonResponse(['success' => false, 'message' => 'Método no permitido'], 405);
    }
    
    // Log para depuración
    error_log("Iniciando creación de preinscripción (sin email)");
    error_log("POST data: " . print_r($_POST, true));
    
    // Validar datos requeridos
    $required = [
        'nombre_estudiante', 'documento_estudiante', 'colegio_id', 'grado',
        'nombre_acudiente', 'telefono_acudiente', 'email_acudiente', 'direccion'
    ];
    
    $datos = [];
    foreach ($required as $field) {
        if (!isset($_POST[$field]) || empty($_POST[$field])) {
            error_log("Campo requerido faltante: $field");
            jsonResponse(['success' => false, 'message' => "El campo $field es requerido"], 400);
        }
        $datos[$field] = cleanInput($_POST[$field]);
    }
    
    // Validar email
    if (!isValidEmail($datos['email_acudiente'])) {
        jsonResponse(['success' => false, 'message' => 'Email inválido'], 400);
    }
    
    // Validar teléfono
    if (!isValidPhone($datos['telefono_acudiente'])) {
        jsonResponse(['success' => false, 'message' => 'Teléfono inválido'], 400);
    }
    
    // Validar grado
    $grados_validos = ['Transición','1','2','3','4','5','6','7','8','9','10','11'];
    if (!in_array($datos['grado'], $grados_validos)) {
        jsonResponse(['success' => false, 'message' => 'Grado inválido'], 400);
    }
    
    // Verificar que el colegio existe y las inscripciones están abiertas
    $colegio = getRow("SELECT id, nombre, fecha_inicio_inscripcion, fecha_fin_inscripcion, inscripciones_activas FROM colegios WHERE id = ? AND activo = 1", [$datos['colegio_id']]);
    if (!$colegio) {
        error_log("Colegio no encontrado: " . $datos['colegio_id']);
        jsonResponse(['success' => false, 'message' => 'Colegio no encontrado'], 404);
    }
    
    // Verificar si las inscripciones están activas
    if (!$colegio['inscripciones_activas']) {
        jsonResponse(['success' => false, 'message' => 'Las inscripciones para este colegio están desactivadas'], 403);
    }
    
    // Verificar fechas de inscripción
    $hoy = date('Y-m-d');
    if (!empty($colegio['fecha_inicio_inscripcion']) && $hoy < $colegio['fecha_inicio_inscripcion']) {
        jsonResponse(['success' => false, 'message' => 'Las inscripciones aún no han comenzado'], 403);
    }
    
    if (!empty($colegio['fecha_fin_inscripcion']) && $hoy > $colegio['fecha_fin_inscripcion']) {
        jsonResponse(['success' => false, 'message' => 'Las inscripciones ya han finalizado'], 403);
    }
    
    // Verificar si ya existe una preinscripción para este estudiante en este colegio
    $preinscripcion_existente = getRow(
        "SELECT id FROM preinscripciones WHERE documento_estudiante = ? AND colegio_id = ? AND estado != 'rechazada'",
        [$datos['documento_estudiante'], $datos['colegio_id']]
    );
    
    if ($preinscripcion_existente) {
        jsonResponse(['success' => false, 'message' => 'Ya existe una preinscripción para este estudiante en este colegio'], 409);
    }
    
    // Procesar documentos si se subieron
    $documentos = [];
    if (isset($_FILES['documentos']) && !empty($_FILES['documentos']['name'][0])) {
        try {
            $uploadedFiles = uploadFiles($_FILES['documentos'], 'uploads/');
            if (!empty($uploadedFiles)) {
                $documentos = $uploadedFiles;
            }
        } catch (Exception $e) {
            error_log("Error subiendo archivos: " . $e->getMessage());
            // Continuar sin documentos si hay error
        }
    }
    
    $datos['documentos'] = $documentos;
    $datos['observaciones'] = isset($_POST['observaciones']) ? cleanInput($_POST['observaciones']) : '';
    
    // Crear la preinscripción
    try {
        $preinscripcionId = crearPreinscripcion($datos);
        
        if ($preinscripcionId && $preinscripcionId > 0) {
            error_log("Preinscripción creada exitosamente con ID: " . $preinscripcionId);
            
            // NO enviar email - versión simplificada
            jsonResponse([
                'success' => true, 
                'message' => 'Preinscripción enviada exitosamente. Te contactaremos pronto.',
                'id' => $preinscripcionId,
                'no_email' => true
            ]);
            
        } else {
            error_log("Error: crearPreinscripcion retornó: " . var_export($preinscripcionId, true));
            jsonResponse(['success' => false, 'message' => 'Error al crear la preinscripción. Por favor, verifica los datos e intenta nuevamente.'], 500);
        }
        
    } catch (Exception $e) {
        error_log("Excepción en handleCreatePreinscripcion (sin email): " . $e->getMessage());
        jsonResponse(['success' => false, 'message' => 'Error interno del servidor. Por favor, intenta nuevamente.'], 500);
    }
}

function handleUpdatePreinscripcion() {
    session_start();
    
    if (!isAuthenticated()) {
        jsonResponse(['success' => false, 'message' => 'No autorizado'], 401);
    }
    
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($input['id'])) {
        jsonResponse(['success' => false, 'message' => 'ID de preinscripción requerido'], 400);
    }
    
    $preinscripcionId = (int)$input['id'];
    $estado = $input['estado'] ?? null;
    $razon_rechazo = $input['razon_rechazo'] ?? null;
    $admin_revisor_id = $_SESSION['user_id'] ?? null;
    
    $sql = "UPDATE preinscripciones SET 
            estado = ?, 
            razon_rechazo = ?, 
            admin_revisor_id = ?,
            fecha_revision = NOW()
            WHERE id = ?";
    
    $result = executeQuery($sql, [$estado, $razon_rechazo, $admin_revisor_id, $preinscripcionId]);
    
    if ($result) {
        // Obtener datos de la preinscripción para enviar email
        $preinscripcion = getRow("SELECT p.*, c.nombre as colegio_nombre FROM preinscripciones p JOIN colegios c ON p.colegio_id = c.id WHERE p.id = ?", [$preinscripcionId]);
        
        if ($preinscripcion && $estado === 'aprobada') {
            // NO enviar email - versión simplificada
            jsonResponse([
                'success' => true, 
                'message' => 'Preinscripción actualizada exitosamente',
                'no_email' => true
            ]);
        } else {
            jsonResponse(['success' => true, 'message' => 'Preinscripción actualizada exitosamente']);
        }
    } else {
        jsonResponse(['success' => false, 'message' => 'Error al actualizar la preinscripción'], 500);
    }
}
?> 