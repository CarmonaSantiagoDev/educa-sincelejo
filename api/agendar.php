<?php
header('Content-Type: application/json; charset=UTF-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

function respond($data, $code = 200) {
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(['success' => false, 'message' => 'Método no permitido'], 405);
}

// Campos requeridos mínimos
$required = [
    'nombre_estudiante', 'documento_estudiante', 'colegio_id', 'grado',
    'nombre_acudiente', 'telefono_acudiente', 'email_acudiente', 'direccion',
    'fecha_visita', 'hora_visita'
];

foreach ($required as $f) {
    if (!isset($_POST[$f]) || $_POST[$f] === '') {
        respond(['success' => false, 'message' => "El campo '$f' es requerido."], 400);
    }
}

// Normalización y saneo básico
$nombre_estudiante   = trim($_POST['nombre_estudiante']);
$documento_estudiante= trim($_POST['documento_estudiante']);
$colegio_id          = (int)$_POST['colegio_id'];
$grado               = trim($_POST['grado']);
$nombre_acudiente    = trim($_POST['nombre_acudiente']);
$telefono_acudiente  = trim($_POST['telefono_acudiente']);
$email_acudiente     = trim($_POST['email_acudiente']);
$direccion           = trim($_POST['direccion']);
$fecha_visita        = $_POST['fecha_visita'];
$hora_visita         = $_POST['hora_visita'];
$observaciones       = isset($_POST['observaciones']) ? trim($_POST['observaciones']) : '';

if (!filter_var($email_acudiente, FILTER_VALIDATE_EMAIL)) {
    respond(['success' => false, 'message' => 'El email no es válido.'], 400);
}

// Verificar que el colegio exista (suave)
$colegio = getRow("SELECT id FROM colegios WHERE id = ?", [$colegio_id]);
if (!$colegio) {
    respond(['success' => false, 'message' => 'El colegio seleccionado no existe.'], 400);
}

// Obtener usuario_id si está autenticado
session_start();
$usuario_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;

// Insertar agendamiento (validaciones simplificadas)
try {
    $sql = "INSERT INTO agendamientos (
                nombre_estudiante,
                documento_estudiante,
                colegio_id,
                grado,
                nombre_acudiente,
                telefono_acudiente,
                email_acudiente,
                usuario_id,
                direccion,
                fecha_visita,
                hora_visita,
                observaciones,
                estado,
                fecha_solicitud
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pendiente', NOW())";

    $params = [
        $nombre_estudiante,
        $documento_estudiante,
        $colegio_id,
        $grado,
        $nombre_acudiente,
        $telefono_acudiente,
        $email_acudiente,
        $usuario_id,
        $direccion,
        $fecha_visita,
        $hora_visita,
        $observaciones
    ];

    $id = insertAndGetId($sql, $params);
    if ($id && $id > 0) {
        respond(['success' => true, 'message' => 'Agendamiento enviado correctamente.', 'id' => $id]);
    }
    respond(['success' => false, 'message' => 'No se pudo crear el agendamiento.'], 500);
} catch (Exception $e) {
    error_log('API agendar.php error: ' . $e->getMessage());
    respond(['success' => false, 'message' => 'Error interno del servidor.'], 500);
}
