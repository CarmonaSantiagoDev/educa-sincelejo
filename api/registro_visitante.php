<?php
header('Content-Type: application/json');

// Construir rutas absolutas para evitar problemas de inclusión
$rootPath = dirname(__DIR__);
require_once $rootPath . '/config/database.php';
require_once $rootPath . '/includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['error' => 'Método no permitido'], 405);
}

// Obtener datos del formulario
$nombre = cleanInput($_POST['nombre'] ?? '');
$email = cleanInput($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
$confirm_password = $_POST['confirm_password'] ?? '';
$consentimiento = isset($_POST['consentimiento']) ? true : false;

// Validaciones
$errors = [];

if (empty($nombre)) {
    $errors[] = 'El nombre es requerido';
}

if (empty($email)) {
    $errors[] = 'El email es requerido';
} elseif (!isValidEmail($email)) {
    $errors[] = 'El email no es válido';
}

if (empty($password)) {
    $errors[] = 'La contraseña es requerida';
} elseif (strlen($password) < 6) {
    $errors[] = 'La contraseña debe tener al menos 6 caracteres';
}

if ($password !== $confirm_password) {
    $errors[] = 'Las contraseñas no coinciden';
}

if (!$consentimiento) {
    $errors[] = 'Debes aceptar la autorización para el tratamiento de datos personales';
}

// Si hay errores, devolverlos
if (!empty($errors)) {
    jsonResponse(['error' => 'Errores de validación', 'details' => $errors], 400);
}

try {
    // Verificar si el email ya existe
    $sql = "SELECT id FROM usuarios WHERE email = ?";
    $existingUser = getRow($sql, [$email]);
    
    if ($existingUser) {
        jsonResponse(['error' => 'Ya existe una cuenta con este email'], 409);
    }
    
    // Generar username único basado en el email
    $username = strtolower(str_replace(['@', '.', '_'], '', $email));
    $baseUsername = $username;
    $counter = 1;
    
    // Verificar que el username sea único
    while (true) {
        $sql = "SELECT id FROM usuarios WHERE username = ?";
        $existingUsername = getRow($sql, [$username]);
        
        if (!$existingUsername) {
            break;
        }
        
        $username = $baseUsername . $counter;
        $counter++;
    }
    
    // Hash de la contraseña
    $hashedPassword = hashPassword($password);
    
    // Insertar nuevo usuario
    $sql = "INSERT INTO usuarios (username, password, email, nombre, rol, activo) 
            VALUES (?, ?, ?, ?, 'visitante', 1)";
    
    $userId = insertAndGetId($sql, [$username, $hashedPassword, $email, $nombre]);
    
    if ($userId) {
        // Enviar email de bienvenida (opcional)
        $subject = "¡Bienvenido al Sistema de Matrículas Sincelejo!";
        $message = "
        <h2>¡Bienvenido, {$nombre}!</h2>
        <p>Tu cuenta ha sido creada exitosamente en el Sistema de Matrículas Sincelejo.</p>
        <p><strong>Tu email de acceso:</strong> {$email}</p>
        <p>Ya puedes iniciar sesión y comenzar a explorar los cupos disponibles.</p>
        <p>¡Gracias por usar nuestro sistema!</p>
        ";
        
        // sendEmail($email, $subject, $message); // Descomentar si quieres enviar emails
        
        jsonResponse([
            'success' => true,
            'message' => 'Usuario registrado exitosamente',
            'user' => [
                'id' => $userId,
                'nombre' => $nombre,
                'email' => $email
            ]
        ]);
    } else {
        jsonResponse(['error' => 'Error al crear el usuario'], 500);
    }
    
} catch (Exception $e) {
    jsonResponse(['error' => 'Error interno del servidor'], 500);
}
?> 