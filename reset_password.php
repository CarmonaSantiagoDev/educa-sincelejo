<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

// Si ya está autenticado, redirigir
if (isAuthenticated()) {
    $role = $_SESSION['user_role'];
    if ($role === 'visitante') {
        redirect('dashboard_visitante.php');
    } else {
        redirect('admin/dashboard.php');
    }
}

$message = '';
$error = '';
$token = $_GET['token'] ?? '';
$validToken = false;
$email = '';

// Verificar token
if (!empty($token)) {
    $sql = "SELECT email, expires_at FROM password_resets WHERE token = ? AND used = 0 AND expires_at > NOW() ORDER BY created_at DESC LIMIT 1";
    $reset = getRow($sql, [$token]);
    
    if ($reset) {
        $validToken = true;
        $email = $reset['email'];
    } else {
        $error = 'El enlace de recuperación es inválido o ha expirado. Por favor, solicita un nuevo enlace.';
    }
} else {
    $error = 'Enlace de recuperación inválido.';
}

// Procesar cambio de contraseña
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $validToken) {
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    if (empty($password) || empty($confirm_password)) {
        $error = 'Por favor completa todos los campos';
    } elseif (strlen($password) < 6) {
        $error = 'La contraseña debe tener al menos 6 caracteres';
    } elseif ($password !== $confirm_password) {
        $error = 'Las contraseñas no coinciden';
    } else {
        // Verificar que el usuario existe y es un visitante activo
        $sql = "SELECT id FROM usuarios WHERE email = ? AND rol = 'visitante' AND activo = 1";
        $user = getRow($sql, [$email]);
        
        if ($user) {
            // Actualizar contraseña
            $hashedPassword = hashPassword($password);
            $sql = "UPDATE usuarios SET password = ? WHERE id = ?";
            $result = executeQuery($sql, [$hashedPassword, $user['id']]);
            
            if ($result) {
                // Marcar token como usado
                $sql = "UPDATE password_resets SET used = 1 WHERE token = ?";
                executeQuery($sql, [$token]);
                
                $message = 'Tu contraseña ha sido actualizada exitosamente. Ya puedes iniciar sesión con tu nueva contraseña.';
            } else {
                $error = 'Error al actualizar la contraseña. Por favor, intenta nuevamente.';
            }
        } else {
            $error = 'Usuario no encontrado o cuenta inactiva.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Restablecer Contraseña - Sistema de Matrículas</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="icon" href="matricula.ico" type="image/x-icon">
    <style>
        .reset-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 1rem;
        }
        
        .reset-card {
            background: white;
            padding: 3rem;
            border-radius: 1.5rem;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            width: 100%;
            max-width: 500px;
            position: relative;
            overflow: hidden;
        }
        
        .reset-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #667eea, #764ba2);
        }
        
        .reset-header {
            text-align: center;
            margin-bottom: 2.5rem;
        }
        
        .reset-header i {
            font-size: 4rem;
            background: linear-gradient(135deg, #667eea, #764ba2);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 1rem;
        }
        
        .reset-header h1 {
            color: #2d3748;
            font-size: 2rem;
            margin-bottom: 0.5rem;
        }
        
        .reset-header p {
            color: #718096;
            font-size: 1.1rem;
            line-height: 1.6;
        }
        
        .reset-form {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
        }
        
        .form-group {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }
        
        .form-group label {
            font-weight: 600;
            color: #2d3748;
            font-size: 0.95rem;
        }
        
        .form-group input {
            padding: 1rem;
            border: 2px solid #e2e8f0;
            border-radius: 0.75rem;
            font-size: 1rem;
            transition: all 0.3s ease;
        }
        
        .form-group input:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        .btn-reset {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            padding: 1rem;
            border: none;
            border-radius: 0.75rem;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 1rem;
        }
        
        .btn-reset:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(102, 126, 234, 0.3);
        }
        
        .btn-reset:disabled {
            background: #cbd5e0;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }
        
        .message {
            background: #d1fae5;
            color: #065f46;
            padding: 1rem;
            border-radius: 0.75rem;
            border: 1px solid #10b981;
            margin-bottom: 1.5rem;
            font-size: 0.95rem;
        }
        
        .error-message {
            background: #fed7d7;
            color: #c53030;
            padding: 1rem;
            border-radius: 0.75rem;
            border: 1px solid #feb2b2;
            margin-bottom: 1.5rem;
            font-size: 0.95rem;
        }
        
        .links-section {
            text-align: center;
            margin-top: 2rem;
            padding-top: 2rem;
            border-top: 1px solid #e2e8f0;
        }
        
        .links-section a {
            color: #667eea;
            text-decoration: none;
            font-weight: 500;
            transition: color 0.3s ease;
            margin: 0 1rem;
        }
        
        .links-section a:hover {
            color: #764ba2;
            text-decoration: underline;
        }
        
        .info-box {
            background: #f0f9ff;
            border: 1px solid #0ea5e9;
            border-radius: 0.75rem;
            padding: 1rem;
            margin-bottom: 1.5rem;
            font-size: 0.9rem;
            color: #0c4a6e;
        }
        
        .info-box i {
            margin-right: 0.5rem;
            color: #0ea5e9;
        }
        
        .password-requirements {
            background: #fef3c7;
            border: 1px solid #f59e0b;
            border-radius: 0.75rem;
            padding: 1rem;
            margin-bottom: 1.5rem;
            font-size: 0.9rem;
            color: #92400e;
        }
        
        .password-requirements ul {
            margin: 0.5rem 0 0 0;
            padding-left: 1.5rem;
        }
        
        .password-requirements li {
            margin-bottom: 0.25rem;
        }
    </style>
</head>
<body>
    <div class="reset-container">
        <div class="reset-card">
            <div class="reset-header">
                <i class="fas fa-lock"></i>
                <h1>Restablecer Contraseña</h1>
                <p>Ingresa tu nueva contraseña para completar la recuperación</p>
            </div>
            
            <?php if ($message): ?>
                <div class="message">
                    <i class="fas fa-check-circle"></i>
                    <?php echo $message; ?>
                </div>
                <script>
                    setTimeout(function() {
                        window.location.href = 'login_visitante.php';
                    }, 3000);
                </script>
                <div class="links-section">
                    <a href="login_visitante.php">
                        <i class="fas fa-sign-in-alt"></i>
                        Ir al Login
                    </a>
                </div>
            <?php elseif ($error): ?>
                <div class="error-message">
                    <i class="fas fa-exclamation-triangle"></i>
                    <?php echo $error; ?>
                </div>
                <div class="links-section">
                    <a href="recuperar_password.php">
                        <i class="fas fa-key"></i>
                        Solicitar Nuevo Enlace
                    </a>
                    <a href="login_visitante.php">
                        <i class="fas fa-arrow-left"></i>
                        Volver al Login
                    </a>
                </div>
            <?php elseif ($validToken): ?>
                <div class="info-box">
                    <i class="fas fa-info-circle"></i>
                    <strong>Email:</strong> <?php echo htmlspecialchars($email); ?>
                </div>
                
                <div class="password-requirements">
                    <i class="fas fa-shield-alt"></i>
                    <strong>Requisitos de la contraseña:</strong>
                    <ul>
                        <li>Mínimo 6 caracteres</li>
                        <li>Se recomienda usar letras, números y símbolos</li>
                        <li>No uses información personal fácil de adivinar</li>
                    </ul>
                </div>
                
                <form class="reset-form" method="POST">
                    <div class="form-group">
                        <label for="password">Nueva Contraseña:</label>
                        <input type="password" id="password" name="password" required minlength="6">
                    </div>
                    
                    <div class="form-group">
                        <label for="confirm_password">Confirmar Contraseña:</label>
                        <input type="password" id="confirm_password" name="confirm_password" required minlength="6">
                    </div>
                    
                    <button type="submit" class="btn-reset">
                        <i class="fas fa-save"></i>
                        Cambiar Contraseña
                    </button>
                </form>
                
                <div class="links-section">
                    <a href="login_visitante.php">
                        <i class="fas fa-arrow-left"></i>
                        Volver al Login
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <script>
    // Validación de contraseñas en tiempo real
    document.addEventListener('DOMContentLoaded', function() {
        const password = document.getElementById('password');
        const confirmPassword = document.getElementById('confirm_password');
        const submitBtn = document.querySelector('.btn-reset');
        
        function validatePasswords() {
            if (password && confirmPassword && submitBtn) {
                const passwordsMatch = password.value === confirmPassword.value;
                const passwordValid = password.value.length >= 6;
                
                submitBtn.disabled = !passwordsMatch || !passwordValid;
                
                if (confirmPassword.value && !passwordsMatch) {
                    confirmPassword.style.borderColor = '#ef4444';
                } else {
                    confirmPassword.style.borderColor = '#e2e8f0';
                }
            }
        }
        
        if (password) password.addEventListener('input', validatePasswords);
        if (confirmPassword) confirmPassword.addEventListener('input', validatePasswords);
    });
    </script>
</body>
</html> 



