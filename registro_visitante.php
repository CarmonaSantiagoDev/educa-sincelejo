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
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = cleanInput($_POST['nombre']);
    $email = cleanInput($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $consentimiento = isset($_POST['consentimiento']) ? true : false;
    
    if (empty($nombre) || empty($email) || empty($password) || empty($confirm_password)) {
        $error = 'Por favor completa todos los campos';
    } elseif ($password !== $confirm_password) {
        $error = 'Las contraseñas no coinciden';
    } elseif (strlen($password) < 6) {
        $error = 'La contraseña debe tener al menos 6 caracteres';
    } elseif (!isValidEmail($email)) {
        $error = 'El email no es válido';
    } elseif (!$consentimiento) {
        $error = 'Debes aceptar la autorización para el tratamiento de datos personales.';
    } else {
        // Verificar si el email ya existe
        $sql = "SELECT id FROM usuarios WHERE email = ?";
        $existingUser = getRow($sql, [$email]);
        
        if ($existingUser) {
            $error = 'Este email ya está registrado';
        } else {
            // Crear el usuario
            $hashedPassword = hashPassword($password);
            $username = strtolower(str_replace(' ', '', $nombre)) . '_' . time();
            
            $sql = "INSERT INTO usuarios (username, password, email, nombre, rol, activo) VALUES (?, ?, ?, ?, 'visitante', 1)";
            $userId = insertAndGetId($sql, [$username, $hashedPassword, $email, $nombre]);
            
            if ($userId) {
                /**
                 * IMPORTANTE:
                 * El poblador de datos de prueba generaba agendamientos/preinscripciones
                 * automáticos para cada usuario nuevo. Eso hacía que las notificaciones
                 * “de testeo” aparecieran en usuarios reales recién creados.
                 *
                 * Para uso real en producción se desactiva por defecto. Si en algún
                 * momento se requiere volver a poblar datos de prueba para usuarios
                 * nuevos, basta con volver a activar el bloque siguiente.
                 */
                /*
                try {
                    require_once 'poblador_datos_prueba.php';
                    poblarDatosPruebaUsuario($userId, $email, $nombre);
                } catch (Exception $e) {
                    // Si falla la creación de datos de prueba, no impedir el registro
                    error_log("Error poblando datos de prueba para usuario $userId: " . $e->getMessage());
                }
                */

                $success = '¡Registro exitoso! Ya puedes iniciar sesión con tu email y contraseña.';
            } else {
                $error = 'Error al crear la cuenta. Intenta de nuevo.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro - Sistema de Matrículas</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="icon" href="matricula.ico" type="image/x-icon">
    <style>
        .register-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 1rem;
        }
        
        .register-card {
            background: white;
            padding: 3rem;
            border-radius: 1.5rem;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            width: 100%;
            max-width: 500px;
            position: relative;
            overflow: hidden;
        }
        
        .register-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #667eea, #764ba2);
        }
        
        .register-header {
            text-align: center;
            margin-bottom: 2.5rem;
        }
        
        .register-header i {
            font-size: 3.5rem;
            background: linear-gradient(135deg, #667eea, #764ba2);
            background-clip: text;
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 1rem;
        }
        
        .register-header h1 {
            color: #2d3748;
            font-size: 1.8rem;
            margin-bottom: 0.5rem;
        }
        
        .register-header p {
            color: #718096;
            font-size: 1rem;
        }
        
        .register-form {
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
            font-size: 0.9rem;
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
        
        .btn-register {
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
        
        .btn-register:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(102, 126, 234, 0.3);
        }
        .btn-register:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            box-shadow: none;
            transform: none;
        }
        
        .error-message {
            background: #fed7d7;
            color: #c53030;
            padding: 1rem;
            border-radius: 0.75rem;
            border: 1px solid #feb2b2;
            margin-bottom: 1.5rem;
            font-size: 0.9rem;
        }
        
        .success-message {
            background: #d1fae5;
            color: #065f46;
            padding: 1rem;
            border-radius: 0.75rem;
            border: 1px solid #10b981;
            margin-bottom: 1.5rem;
            font-size: 0.9rem;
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
        
        .login-link {
            margin-top: 1rem;
        }
        
        .home-link {
            margin-top: 0.5rem;
            font-size: 0.9rem;
        }
        
        .home-link a {
            color: #718096;
        }
        
        .home-link a:hover {
            color: #4a5568;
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

    <div class="register-container">
        <div class="register-card">
            <div class="register-header">
                <i class="fas fa-user-plus"></i>
                <h1>Registro de Visitantes</h1>
                <p>Sistema de Matrículas Sincelejo</p>
            </div>
            
            <?php if ($error): ?>
                <div class="error-message">
                    <i class="fas fa-exclamation-triangle"></i>
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="success-message">
                    <i class="fas fa-check-circle"></i>
                    <?php echo $success; ?>
                </div>
                <script>
                    setTimeout(function() {
                        window.location.href = 'login_visitante.php';
                    }, 3000);
                </script>
            <?php endif; ?>
            
            <form class="register-form" method="POST">
                <div class="form-group">
                    <label for="nombre">Nombre completo:</label>
                    <input type="text" id="nombre" name="nombre" required placeholder="Tu nombre completo" value="<?php echo isset($_POST['nombre']) ? htmlspecialchars($_POST['nombre']) : ''; ?>">
                </div>
                
                <div class="form-group">
                    <label for="email">Email:</label>
                    <input type="email" id="email" name="email" required placeholder="tu@email.com" value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                </div>
                
                <div class="form-group">
                    <label for="password">Contraseña:</label>
                    <input type="password" id="password" name="password" required placeholder="Mi­nimo 6 caracteres" minlength="6">
                </div>
                
                <div class="form-group">
                    <label for="confirm_password">Confirmar contraseña:</label>
                    <input type="password" id="confirm_password" name="confirm_password" required placeholder="Repite tu contraseña" minlength="6">
                </div>

                <div class="form-group" style="margin-top: -0.5rem;">
                    <label style="display:flex; gap: .5rem; align-items:center; font-weight: 500; color:#374151;">
                        <input type="checkbox" id="consentimiento" name="consentimiento" value="1" required style="margin-top: .2rem;" aria-label="Acepto términos y condiciones">
                        <span>Acepto términos y condiciones</span>
                    </label>
                </div>
                
                <button type="submit" class="btn-register" disabled aria-disabled="true">
                    <i class="fas fa-user-plus"></i>
                    Registrarse
                </button>
            </form>
            
            <div class="links-section">
                <div class="login-link">
                    <a href="login_visitante.php">
                        <i class="fas fa-sign-in-alt"></i>
                        ¿Ya tienes cuenta? Inicia sesión aquí
                    </a>
                </div>
                
                <div class="home-link">
                    <a href="index.php">
                        <i class="fas fa-home"></i>
                        Volver al inicio
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <script>
    // Ocultar loader global cuando la pÃ¡gina termine de cargar
    window.addEventListener('load', function() {
        const loader = document.getElementById('global-loader');
        if (loader) {
            setTimeout(() => {
                loader.classList.add('hide');
            }, 500);
        }
    });

    // TambiÃ©n ocultar el loader si el DOM ya estÃ¡ listo
    document.addEventListener('DOMContentLoaded', function() {
        const loader = document.getElementById('global-loader');
        if (loader) {
            setTimeout(() => {
                loader.classList.add('hide');
            }, 500);
        }

        // Habilitar/deshabilitar botón de registro según consentimiento
        const consentimiento = document.getElementById('consentimiento');
        const btnRegister = document.querySelector('.btn-register');
        if (consentimiento && btnRegister) {
            const updateBtnState = () => {
                btnRegister.disabled = !consentimiento.checked;
                btnRegister.setAttribute('aria-disabled', btnRegister.disabled ? 'true' : 'false');
            };
            updateBtnState();
            consentimiento.addEventListener('change', updateBtnState);
        }
    });
    
    // Loader para botones de registro
    function showLoader() {
        var loader = document.getElementById('global-loader');
        if (loader) {
            loader.classList.remove('hide');
        }
        setTimeout(function() {
            if (loader) loader.classList.add('hide');
        }, 4000);
    }
    
    // Registro
    Array.from(document.querySelectorAll('.btn-register')).forEach(function(btn) {
        btn.addEventListener('click', showLoader);
    });
    </script>
</body>
</html> 




