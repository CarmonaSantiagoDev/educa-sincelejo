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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = cleanInput($_POST['email']);
    
    if (empty($email)) {
        $error = 'Por favor ingresa tu email';
    } else {
        // Verificar que el email existe y es un visitante
        $sql = "SELECT id, nombre, email FROM usuarios WHERE email = ? AND rol = 'visitante' AND activo = 1";
        $user = getRow($sql, [$email]);
        
        if ($user) {
            // Generar token único
            $token = bin2hex(random_bytes(32));
            $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
            
            // Guardar token en la base de datos
            $sql = "INSERT INTO password_resets (email, token, expires_at, created_at) VALUES (?, ?, ?, NOW())";
            $result = executeQuery($sql, [$email, $token, $expires]);
            
            if ($result) {
                // Enviar email con el enlace de recuperación
                $resetLink = "http://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']) . "/reset_password.php?token=" . $token;
                
                $subject = "Recuperación de Contraseña - Sistema de Matrículas Sincelejo";
                $message_html = "
                <html>
                <body style='font-family: Arial, sans-serif; line-height: 1.6; color: #333;'>
                    <div style='max-width: 600px; margin: 0 auto; padding: 20px;'>
                        <div style='background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px; border-radius: 10px; text-align: center;'>
                            <h1 style='margin: 0;'>🔐 Recuperación de Contraseña</h1>
                        </div>
                        
                        <div style='background: #f8f9fa; padding: 20px; border-radius: 10px; margin-top: 20px;'>
                            <h2 style='color: #2d3748;'>Hola " . htmlspecialchars($user['nombre']) . ",</h2>
                            
                            <p>Has solicitado recuperar tu contraseña en el Sistema de Matrículas Sincelejo.</p>
                            
                            <p><strong>Si no solicitaste este cambio, puedes ignorar este email.</strong></p>
                            
                            <div style='text-align: center; margin: 30px 0;'>
                                <a href='$resetLink' style='background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 15px 30px; text-decoration: none; border-radius: 8px; font-weight: bold; display: inline-block;'>
                                    🔑 Restablecer Contraseña
                                </a>
                            </div>
                            
                            <p style='font-size: 14px; color: #666;'>
                                <strong>Importante:</strong> Este enlace expira en 1 hora por seguridad.
                            </p>
                            
                            <p style='font-size: 14px; color: #666;'>
                                Si el botón no funciona, copia y pega este enlace en tu navegador:<br>
                                <a href='$resetLink' style='color: #667eea;'>$resetLink</a>
                            </p>
                        </div>
                        
                        <div style='text-align: center; margin-top: 20px; color: #666; font-size: 14px;'>
                            <p>Este es un email automático, por favor no respondas a este mensaje.</p>
                            <p>Sistema de Matrículas Sincelejo</p>
                        </div>
                    </div>
                </body>
                </html>
                ";
                
                if (sendEmail($email, $subject, $message_html)) {
                    // Verificar si estamos en desarrollo local
                    if ($_SERVER['HTTP_HOST'] === 'localhost' || strpos($_SERVER['HTTP_HOST'], '127.0.0.1') !== false) {
                        if (isset($_SESSION['password_reset_link'])) {
                            $resetData = $_SESSION['password_reset_link'];
                            $message = 'Enlace de recuperación generado (modo desarrollo):<br><br>';
                            $message .= '<div style="background: #f0f9ff; border: 1px solid #0ea5e9; border-radius: 0.5rem; padding: 1rem; margin: 1rem 0;">';
                            $message .= '<strong>Email:</strong> ' . htmlspecialchars($resetData['email']) . '<br>';
                            $message .= '<strong>Enlace:</strong> <a href="' . htmlspecialchars($resetData['link']) . '" target="_blank" style="color: #0ea5e9; word-break: break-all;">' . htmlspecialchars($resetData['link']) . '</a>';
                            $message .= '</div>';
                            unset($_SESSION['password_reset_link']);
                        } else {
                            $message = 'Se ha enviado un enlace de recuperación a tu email. Revisa tu bandeja de entrada y sigue las instrucciones.';
                        }
                    } else {
                        $message = 'Se ha enviado un enlace de recuperación a tu email. Revisa tu bandeja de entrada y sigue las instrucciones.';
                    }
                } else {
                    $error = 'Error al enviar el email. Por favor, intenta nuevamente o contacta al administrador.';
                }
            } else {
                $error = 'Error al procesar la solicitud. Por favor, intenta nuevamente.';
            }
        } else {
            // Por seguridad, no revelar si el email existe o no
            $message = 'Si el email existe en nuestro sistema, recibirás un enlace de recuperación.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recuperar Contraseña - Sistema de Matrículas</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="icon" href="matricula.ico" type="image/x-icon">
    <style>
        .recovery-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 1rem;
        }
        
        .recovery-card {
            background: white;
            padding: 3rem;
            border-radius: 1.5rem;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            width: 100%;
            max-width: 500px;
            position: relative;
            overflow: hidden;
        }
        
        .recovery-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #667eea, #764ba2);
        }
        
        .recovery-header {
            text-align: center;
            margin-bottom: 2.5rem;
        }
        
        .recovery-header i {
            font-size: 4rem;
            background: linear-gradient(135deg, #667eea, #764ba2);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 1rem;
        }
        
        .recovery-header h1 {
            color: #2d3748;
            font-size: 2rem;
            margin-bottom: 0.5rem;
        }
        
        .recovery-header p {
            color: #718096;
            font-size: 1.1rem;
            line-height: 1.6;
        }
        
        .recovery-form {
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
        
        .btn-recovery {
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
        
        .btn-recovery:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(102, 126, 234, 0.3);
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
        }
        
        .links-section a:hover {
            color: #764ba2;
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <!-- Loader global -->
    <div id="global-loader" class="global-loader">
        <div class="loader-animation">
            <span></span><span></span><span></span><span></span>
        </div>
    </div>
    <!-- Fin Loader -->

    <div class="recovery-container">
        <div class="recovery-card">
            <div class="recovery-header">
                <i class="fas fa-key"></i>
                <h1>Recuperar Contraseña</h1>
                <p>Ingresa tu email y te enviaremos un enlace para restablecer tu contraseña</p>
            </div>
            
            <?php if ($message): ?>
                <div class="message">
                    <i class="fas fa-check-circle"></i>
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="error-message">
                    <i class="fas fa-exclamation-triangle"></i>
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <form class="recovery-form" method="POST">
                <div class="form-group">
                    <label for="email">Email:</label>
                    <input type="email" id="email" name="email" required placeholder="tu@email.com">
                </div>
                
                <button type="submit" class="btn-recovery">
                    <i class="fas fa-paper-plane"></i>
                    Enviar Enlace de Recuperación
                </button>
            </form>
            
            <div class="links-section">
                <a href="login_visitante.php">
                    <i class="fas fa-arrow-left"></i>
                    Volver al inicio de sesión
                </a>
            </div>
        </div>
    </div>
    
    <script>
    // Ocultar loader global cuando la página termine de cargar
    window.addEventListener('load', function() {
        const loader = document.getElementById('global-loader');
        if (loader) {
            setTimeout(() => {
                loader.classList.add('hide');
            }, 500);
        }
    });

    // También ocultar el loader si el DOM ya está listo
    document.addEventListener('DOMContentLoaded', function() {
        const loader = document.getElementById('global-loader');
        if (loader) {
            setTimeout(() => {
                loader.classList.add('hide');
            }, 500);
        }
    });
    </script>
</body>
</html> 