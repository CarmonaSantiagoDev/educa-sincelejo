<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Solo super admin puede configurar el chatbot
if ($_SESSION['user_role'] !== 'admin_secretaria') {
    header('Location: dashboard.php');
    exit;
}

require_once __DIR__ . '/../includes/functions.php';

$mensaje = '';

// Procesar formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $contacto = trim($_POST['contacto'] ?? '');
    
    if (empty($contacto)) {
        $mensaje = '<div class="error">La información de contacto no puede estar vacía.</div>';
    } else {
        $sql = "INSERT INTO configuracion (clave, valor, descripcion) VALUES (?, ?, ?) 
                ON DUPLICATE KEY UPDATE valor = VALUES(valor)";
        $ok = executeQuery($sql, ['contacto_chatbot', $contacto, 'Información de contacto para el chatbot']);
        
        if ($ok) {
            $mensaje = '<div class="success">Información del chatbot actualizada correctamente.</div>';
        } else {
            $mensaje = '<div class="error">Error al actualizar la información del chatbot.</div>';
        }
    }
}

// Obtener información actual
$sql = "SELECT valor FROM configuracion WHERE clave = 'contacto_chatbot'";
$result = getRow($sql);
$contactoActual = $result ? $result['valor'] : 'Para más información puedes contactarnos al teléfono (605) 123-4567 o al correo info@matriculas-sincelejo.com';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Configurar Chatbot</title>
    <link rel="icon" href="../matricula.ico" type="image/x-icon">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">

</head>
<body>
    <h1>🤖 Configurar Chatbot</h1>
    <div class="config-box">
        <h2><i class="fas fa-robot"></i> Información de Contacto del Chatbot</h2>
        
        <?php echo $mensaje; ?>
        
        <div class="info-box">
            <i class="fas fa-info-circle"></i>
            <strong>Importante:</strong> Esta información se mostrará cuando los usuarios pregunten por "contacto" en el chatbot.
        </div>
        
        <form method="post">
            <div class="form-group">
                <label for="contacto">Información de Contacto:</label>
                <textarea name="contacto" id="contacto" placeholder="Ejemplo: Para más información puedes contactarnos al teléfono (605) 123-4567 o al correo info@matriculas-sincelejo.com"><?php echo htmlspecialchars($contactoActual); ?></textarea>
            </div>
            
            <div class="form-actions">
                <button type="submit" class="btn-save">
                    <i class="fas fa-save"></i> Guardar Cambios
                </button>
                <a href="dashboard.php" class="btn-back">
                    <i class="fas fa-arrow-left"></i> Volver al Dashboard
                </a>
            </div>
        </form>
    </div>
</body>
</html> 