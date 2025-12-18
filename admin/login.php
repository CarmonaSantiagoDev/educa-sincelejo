<?php
session_start();
require_once '../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

// Si ya está autenticado, redirigir según el rol
if (isAuthenticated()) {
    $role = $_SESSION['user_role'];
    if ($role === 'visitante') {
        redirect('../dashboard_visitante.php');
    } else {
    redirect('dashboard.php');
    }
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = cleanInput($_POST['username']);
    $password = $_POST['password'];
    
    if (empty($username) || empty($password)) {
        $error = 'Por favor completa todos los campos';
    } else {
        // Buscar usuario administrador (sin importar si está activo)
        $sql = "SELECT * FROM usuarios WHERE username = ? AND rol IN ('admin_colegio', 'admin_secretaria')";
        $user = getRow($sql, [$username]);
        if ($user) {
            if (!$user['activo']) {
                $error = 'Tu cuenta ha sido desactivada. Si crees que se trata de un error, por favor contacta al administrador del sistema.';
            } elseif (verifyPassword($password, $user['password'])) {
            // Crear sesión
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['user_role'] = $user['rol'];
            $_SESSION['user_nombre'] = $user['nombre'];
            $_SESSION['colegio_id'] = $user['colegio_id'];
            redirect('dashboard.php');
            } else {
                $error = 'Usuario o contraseña incorrectos';
            }
        } else {
            $error = 'Usuario o contraseña incorrectos';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Panel Administrativo</title>
    <link rel="stylesheet" href="../assets/css/style.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="../assets/css/admin.css?v=<?php echo time(); ?>">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="icon" href="../matricula.ico" type="image/x-icon">

</head>
<body>
    <!-- Loader global -->
    <div id="global-loader" class="global-loader" style="display: flex;">
        <div class="loader-animation">
            <span></span><span></span><span></span><span></span>
        </div>
        <div class="loader-text">Iniciando...</div>
    </div>
    <!-- Fin Loader -->

    <div class="login-container">
        <div class="login-card">
            <div class="login-header">
                <i class="fas fa-graduation-cap"></i>
                <h1>Panel Administrativo</h1>
                <p>Sistema de Matrículas Sincelejo</p>
            </div>
            
            <?php if ($error): ?>
                <div class="error-message">
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <form class="login-form" method="POST">
                <div class="form-group">
                    <label for="username">Usuario:</label>
                    <input type="text" id="username" name="username" required>
                </div>
                
                <div class="form-group">
                    <label for="password">Contraseña:</label>
                    <input type="password" id="password" name="password" required>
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
            
            <div class="back-link">
                <a href="../index.php">
                    <i class="fas fa-arrow-left"></i>
                    Volver al sitio principal
                </a>
            </div>
        </div>
    </div>
    <script>
    // Ocultar loader al cargar la pÃ¡gina
    function hideLoader() {
        var loader = document.getElementById('global-loader');
        if (loader) {
            loader.classList.add('hide');
            // Esperar a que termine la transiciÃ³n antes de display none
            setTimeout(function() {
                loader.style.display = 'none';
            }, 600);
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', hideLoader);
    } else {
        hideLoader();
    }
    
    // Fallback
    window.addEventListener('load', hideLoader);
    setTimeout(hideLoader, 1000); // 1s de seguridad
    
    // FunciÃ³n para mostrar el loader
    function showLoader() {
        var loader = document.getElementById('global-loader');
        if (loader) {
            loader.style.display = 'flex';
            // PequeÃ±o delay para permitir que el display flex aplique antes de quitar la clase hide
            requestAnimationFrame(() => {
                loader.classList.remove('hide');
            });
            
            // Timeout de seguridad
            setTimeout(function() {
                hideLoader();
            }, 6000);
        }
    }
    
    // Mostrar loader inmediatamente al hacer clic en el botÃ³n de iniciar sesiÃ³n
    document.querySelector('.btn-login').addEventListener('click', function(e) {
        var username = document.getElementById('username');
        var password = document.getElementById('password');
        
        // ValidaciÃ³n simple de cliente
        if (!username.value || !password.value) {
            // Dejar que HTML5 validation actÃºe, no prevenimos evento si es vacÃ­o,
            // pero si HTML5 no estÃ¡ soportado... el required lo maneja.
            // Si validaciÃ³n manual es requerida:
            if (!password.value) password.focus();
            if (!username.value) username.focus();
            // No mostramos loader si campos vacÃ­os
            return;
        }
        
        // Si todo deberÃ­a estar bien, mostrar loader
        showLoader();
    });
    
    // Mostrar loader tambiÃ©n al enviar el formulario
    document.querySelector('.login-form').addEventListener('submit', function(e) {
        showLoader();
    });
    </script>
</body>
</html> 