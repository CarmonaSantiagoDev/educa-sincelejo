<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

// Si ya está autenticado, redirigir según su rol
if (isAuthenticated()) {
    $role = $_SESSION['user_role'];
    if ($role === 'visitante') {
        redirect('dashboard_visitante.php');
    } else {
        redirect('admin/dashboard.php');
    }
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = cleanInput($_POST['email']);
    $password = $_POST['password'];
    
    if (empty($email) || empty($password)) {
        $error = 'Por favor completa todos los campos';
    } else {
        // Buscar usuario por email (solo visitantes)
        $sql = "SELECT * FROM usuarios WHERE email = ? AND rol = 'visitante'";
        $user = getRow($sql, [$email]);
        
        if ($user) {
            if (!$user['activo']) {
                $error = 'Tu cuenta ha sido desactivada. Si crees que se trata de un error, por favor contacta al administrador del sistema.';
            } elseif (verifyPassword($password, $user['password'])) {
                // Actualizar último login
                executeQuery("UPDATE usuarios SET last_login = NOW() WHERE id = ?", [$user['id']]);

                // Crear sesión
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['user_role'] = $user['rol'];
                $_SESSION['user_nombre'] = $user['nombre'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['user_last_login'] = $user['last_login'];
                redirect('dashboard_visitante.php');
            } else {
                $error = 'Email o contraseña incorrectos';
            }
        } else {
            $error = 'Email o contraseña incorrectos';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar Sesión - Sistema de Matrículas</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/login.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="icon" href="matricula.ico" type="image/x-icon">
</head>
<body>
    <!-- Loader global -->
    <div id="global-loader" class="global-loader">
        <div class="loader-animation">
            <span></span><span></span><span></span><span></span>
        </div>
    </div>
    
    <div class="login-container">
        <div class="login-card">
            <div class="login-header">
                <i class="fas fa-user-graduate"></i>
                <h1>Acceso de Visitantes</h1>
                <p>Sistema de Matrículas Sincelejo</p>
            </div>
            
            <?php if ($error): ?>
                <div class="error-message">
                    <i class="fas fa-exclamation-triangle"></i>
                    <span><?php echo $error; ?></span>
                </div>
            <?php endif; ?>
            
            <form class="login-form" method="POST">
                <div class="form-group">
                    <label for="email">Email:</label>
                    <input type="email" id="email" name="email" required placeholder="tu@email.com" autocomplete="email">
                </div>
                
                <div class="form-group">
                    <label for="password">Contraseña:</label>
                    <input type="password" id="password" name="password" required placeholder="Tu contraseña" autocomplete="current-password">
                </div>
                
                <button type="submit" class="btn-login">
                    <i class="fas fa-sign-in-alt"></i>
                    Iniciar Sesión
                </button>
            </form>
            
            <div class="forgot-password">
                <a href="recuperar_password.php">
                    <i class="fas fa-key"></i>
                    ¿Olvidaste tu contraseña?
                </a>
            </div>
            
            <div class="links-section">
                <div>
                    <a href="registro_visitante.php">
                        <i class="fas fa-user-plus"></i>
                        ¿No tienes cuenta? Regístrate aquí
                    </a>
                </div>
                
                <div>
                    <a href="admin/login.php" style="color: #718096; font-size: 0.9rem;">
                        <i class="fas fa-cog"></i>
                        Acceso Administrativo
                    </a>
                </div>
                
                <div>
                    <a href="index.php" style="color: #718096; font-size: 0.9rem;">
                        <i class="fas fa-home"></i>
                        Volver al inicio
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <script>
    // Ocultar loader global inmediatamente cuando el DOM esté listo
    document.addEventListener('DOMContentLoaded', function() {
        const loader = document.getElementById('global-loader');
        if (loader) {
            // Pequeño timeout solo para asegurar que la transición se vea suave, 
            // pero MUCHO menos que antes (0.3s vs 4s de antes implícito en botones)
            setTimeout(() => {
                loader.classList.add('hide');
            }, 300);
        }
    });

    // Validar formulario antes de enviar para dar feedback visual inmediato
    document.querySelector('.btn-login').addEventListener('click', function(e) {
        const email = document.getElementById('email').value;
        const password = document.getElementById('password').value;
        
        if (email && password) {
            // Solo mostrar loader si hay datos, para indicar proceso
            const loader = document.getElementById('global-loader');
            if (loader) loader.classList.remove('hide');
        }
    });
    </script>
</body>
</html>
 