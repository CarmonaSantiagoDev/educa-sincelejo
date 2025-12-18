<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
require_once __DIR__ . '/../includes/functions.php';

// Obtener datos de sesión
$user_id = $_SESSION['user_id'];
$nombre = $_SESSION['user_nombre'] ?? '';
$username = $_SESSION['username'] ?? '';
$email = $_SESSION['user_email'] ?? '';
$rol = $_SESSION['user_role'] ?? '';
$colegio_id = $_SESSION['colegio_id'] ?? null;
$colegio_nombre = '';
$mensaje = '';

// Si es admin de colegio, obtener el nombre del colegio
if ($rol === 'admin_colegio' && $colegio_id) {
    $row = getRow("SELECT nombre FROM colegios WHERE id = ?", [$colegio_id]);
    $colegio_nombre = $row ? $row['nombre'] : 'No asignado';
}

function rolLabel($rol) {
    switch ($rol) {
        case 'admin_secretaria': return 'Admin Secretaría';
        case 'admin_colegio': return 'Admin Colegio';
        default: return ucfirst($rol);
    }
}

// Procesar formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nuevo_nombre = trim($_POST['nombre'] ?? $nombre);
    $nuevo_username = trim($_POST['username'] ?? $username);
    $nuevo_email = trim($_POST['email'] ?? $email);
    $nueva_contrasena = trim($_POST['nueva_contrasena'] ?? '');
    $errores = [];

    if ($rol === 'admin_secretaria') {
        if ($nuevo_nombre === '' || $nuevo_username === '' || $nuevo_email === '') {
            $errores[] = 'Todos los campos son obligatorios.';
        }
    } else {
        if ($nuevo_email === '') {
            $errores[] = 'El correo es obligatorio.';
        }
    }
    if ($nuevo_email && !isValidEmail($nuevo_email)) {
        $errores[] = 'El correo no es válido.';
    }
    if ($nueva_contrasena && strlen($nueva_contrasena) < 6) {
        $errores[] = 'La contraseña debe tener al menos 6 caracteres.';
    }
    if (empty($errores)) {
        // Actualizar datos
        $params = [];
        $set = [];
        if ($rol === 'admin_secretaria') {
            $set[] = 'nombre = ?'; $params[] = $nuevo_nombre;
            $set[] = 'username = ?'; $params[] = $nuevo_username;
        }
        $set[] = 'email = ?'; $params[] = $nuevo_email;
        if ($nueva_contrasena) {
            $set[] = 'password = ?'; $params[] = hashPassword($nueva_contrasena);
        }
        $params[] = $user_id;
        $sql = "UPDATE usuarios SET ".implode(', ', $set)." WHERE id = ?";
        $ok = executeQuery($sql, $params);
        if ($ok) {
            $mensaje = '<div class="success">Datos actualizados correctamente. </div>';
            echo "<script>
                setTimeout(function() {
                    window.location.reload();
                }, 2000);
            </script>";
            // Actualizar sesión
            if ($rol === 'admin_secretaria') {
                $_SESSION['user_nombre'] = $nuevo_nombre;
                $_SESSION['username'] = $nuevo_username;
            }
            $_SESSION['user_email'] = $nuevo_email;
        } else {
            $mensaje = '<div class="error">Error al actualizar los datos.</div>';
        }
    } else {
        $mensaje = '<div class="error">' . implode('<br>', $errores) . '</div>';
    }
    // Refrescar datos para mostrar en el formulario
    $nombre = $_SESSION['user_nombre'];
    $username = $_SESSION['username'];
    $email = $_SESSION['user_email'];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Mi Perfil</title>
    <link rel="icon" href="../matricula.ico" type="image/x-icon">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/admin.css?v=<?php echo time(); ?>">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <!-- Loader global -->
    <div id="global-loader" class="global-loader">
        <div class="loader-animation">
            <span></span><span></span><span></span><span></span>
        </div>
    </div>

    <h1>👤 Mi Perfil de Administrador</h1>
    <div class="perfil-box">
        <h2><i class="fas fa-user-circle"></i> Información de Usuario</h2>
        <?php echo $mensaje; ?>
        
        <!-- Sección de información actual -->
        <div class="user-info-section">
            <h3><i class="fas fa-info-circle"></i> Datos Actuales</h3>
            <div class="info-grid">
                <div class="info-item">
                    <strong>Rol de Usuario</strong>
                    <span><?php echo rolLabel($rol); ?></span>
                </div>
                <?php if ($rol === 'admin_colegio' && $colegio_nombre): ?>
                <div class="info-item">
                    <strong>Colegio Asignado</strong>
                    <span><?php echo htmlspecialchars($colegio_nombre); ?></span>
                </div>
                <?php endif; ?>
                <div class="info-item">
                    <strong>Estado</strong>
                    <span style="color: #16a34a; font-weight: 600;">✓ Activo</span>
                </div>
            </div>
        </div>
        
        <form method="post" class="perfil-info" autocomplete="off">
            <?php if ($rol === 'admin_secretaria'): ?>
                <label for="nombre">Nombre Completo</label>
                <input type="text" name="nombre" id="nombre" maxlength="100" required value="<?php echo htmlspecialchars($nombre); ?>" placeholder="Ingrese su nombre completo">
                
                <label for="username">Nombre de Usuario</label>
                <input type="text" name="username" id="username" maxlength="50" required value="<?php echo htmlspecialchars($username); ?>" placeholder="Ingrese el nombre de usuario">
            <?php else: ?>
                <label>Nombre Completo</label>
                <input type="text" value="<?php echo htmlspecialchars($nombre); ?>" class="readonly" readonly>
                
                <label>Nombre de Usuario</label>
                <input type="text" value="<?php echo htmlspecialchars($username); ?>" class="readonly" readonly>
            <?php endif; ?>
            
            <label for="email">Correo Electrónico</label>
            <input type="email" name="email" id="email" maxlength="100" required value="<?php echo htmlspecialchars($email); ?>" placeholder="ejemplo@correo.com">
            
            <label for="nueva_contrasena">Nueva Contraseña</label>
            <input type="password" name="nueva_contrasena" id="nueva_contrasena" maxlength="100" placeholder="Dejar en blanco para mantener la contraseña actual">
            
            <div class="form-actions">
                <button type="submit" class="btn-save">
                    <i class="fas fa-save"></i> Guardar Cambios
                </button>
                <a href="dashboard.php" class="btn-action">
                    <i class="fas fa-tachometer-alt"></i> Ir al Dashboard
                </a>
            </div>
        </form>
    </div>
    <script>
        // Ocultar loader al cargar la página
        function hideLoader() {
            var loader = document.getElementById('global-loader');
            if (loader) loader.classList.add('hide');
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', hideLoader);
        } else {
            hideLoader();
        }
        
        window.addEventListener('load', hideLoader);
        setTimeout(hideLoader, 1000);
    </script>
</body>
</html> 


