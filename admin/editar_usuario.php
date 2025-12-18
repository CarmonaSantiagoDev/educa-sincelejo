<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin_secretaria') {
    header('Location: login.php');
    exit;
}
require_once __DIR__ . '/../includes/functions.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    echo '<p>ID de usuario no válido.</p>';
    exit;
}
$id = intval($_GET['id']);
$sql = "SELECT * FROM usuarios WHERE id = ? AND rol IN ('admin_colegio', 'admin_secretaria')";
$usuario = getRow($sql, [$id]);
if (!$usuario) {
    echo '<p>Usuario no encontrado o no es un administrador.</p>';
    exit;
}
// Obtener colegios activos que NO tienen administrador asignado (excepto el del usuario actual)
$colegios = getRows("
    SELECT c.id, c.nombre 
    FROM colegios c 
    WHERE c.activo = 1 
    AND (c.id NOT IN (
        SELECT DISTINCT u.colegio_id 
        FROM usuarios u 
        WHERE u.rol = 'admin_colegio' 
        AND u.activo = 1 
        AND u.colegio_id IS NOT NULL
        AND u.id != ?
    ) OR c.id = ?)
    ORDER BY c.nombre
", [$id, $usuario['colegio_id']]);
$mensaje = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = trim($_POST['nombre'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $rol = $_POST['rol'] ?? $usuario['rol'];
    $colegio_id = ($rol === 'admin_colegio') ? ($_POST['colegio_id'] ?? null) : null;
    $activo = isset($_POST['activo']) ? 1 : 0;
    $nueva_contrasena = trim($_POST['nueva_contrasena'] ?? '');
    if ($nombre === '' || $username === '' || $email === '') {
        $mensaje = '<div class="error">Todos los campos son obligatorios.</div>';
    } elseif ($rol === 'admin_colegio' && !empty($colegio_id) && $colegio_id != $usuario['colegio_id']) {
        // Verificar que el colegio no tenga ya un administrador asignado (excepto el usuario actual)
        $colegio_ocupado = getRow("SELECT id FROM usuarios WHERE colegio_id = ? AND rol = 'admin_colegio' AND activo = 1 AND id != ?", [$colegio_id, $id]);
        if ($colegio_ocupado) {
            $mensaje = '<div class="error">Este colegio ya tiene un administrador asignado. Selecciona otro colegio o desactiva el administrador actual.</div>';
        } else {
            $sql = "UPDATE usuarios SET nombre=?, username=?, email=?, rol=?, colegio_id=?, activo=? WHERE id=?";
            $ok = executeQuery($sql, [$nombre, $username, $email, $rol, $colegio_id, $activo, $id]);
            if ($ok) {
                // Si se ingresó una nueva contraseña, actualizarla
                if ($nueva_contrasena !== '') {
                    $hash = hashPassword($nueva_contrasena);
                    executeQuery("UPDATE usuarios SET password=? WHERE id=?", [$hash, $id]);
                    $mensaje = '<div class="success">Usuario y contraseña actualizados correctamente.</div>';
                } else {
                $mensaje = '<div class="success">Usuario actualizado correctamente.</div>';
                }
                echo "<script>
                    window.location.href = 'usuarios.php';
                </script>";
                $usuario['nombre'] = $nombre;
                $usuario['username'] = $username;
                $usuario['email'] = $email;
                $usuario['rol'] = $rol;
                $usuario['colegio_id'] = $colegio_id;
                $usuario['activo'] = $activo;
            } else {
                $mensaje = '<div class="error">Error al actualizar el usuario.</div>';
            }
        }
    } else {
        $sql = "UPDATE usuarios SET nombre=?, username=?, email=?, rol=?, colegio_id=?, activo=? WHERE id=?";
        $ok = executeQuery($sql, [$nombre, $username, $email, $rol, $colegio_id, $activo, $id]);
                    if ($ok) {
                // Si se ingresó una nueva contraseña, actualizarla
                if ($nueva_contrasena !== '') {
                    $hash = hashPassword($nueva_contrasena);
                    executeQuery("UPDATE usuarios SET password=? WHERE id=?", [$hash, $id]);
                    $mensaje = '<div class="success">Usuario y contraseña actualizados correctamente.</div>';
                } else {
                $mensaje = '<div class="success">Usuario actualizado correctamente.</div>';
                }
                echo "<script>
                    window.location.href = 'usuarios.php';
                </script>";
                $usuario['nombre'] = $nombre;
                $usuario['username'] = $username;
                $usuario['email'] = $email;
                $usuario['rol'] = $rol;
                $usuario['colegio_id'] = $colegio_id;
                $usuario['activo'] = $activo;
            } else {
                $mensaje = '<div class="error">Error al actualizar el usuario.</div>';
            }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Editar Usuario</title>
    <link rel="icon" href="../matricula.ico" type="image/x-icon">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/admin.css?v=<?php echo time(); ?>">
    <style>
        .form-edit { max-width: 400px; margin: 2rem auto; background: #fff; padding: 2rem; border-radius: 1rem; box-shadow: 0 2px 8px rgba(0,0,0,0.07); }
        .form-edit label { display: block; margin-bottom: 0.5rem; font-weight: 600; }
        .form-edit input, .form-edit select { width: 100%; padding: 0.5rem; margin-bottom: 1rem; border: 1px solid #cbd5e1; border-radius: 0.4rem; }
        .form-edit button { background: #2563eb; color: #fff; border: none; padding: 0.7rem 1.5rem; border-radius: 0.4rem; font-size: 1rem; cursor: pointer; }
        .form-edit button:hover { background: #1d4ed8; }
        .success { color: #16a34a; margin-bottom: 1rem; }
        .error { color: #dc2626; margin-bottom: 1rem; }
        .volver { display: block; margin: 1rem auto 0; text-align: center; color: #2563eb; text-decoration: none; }
        
        /* Estilos profesionales para checkbox */
        .checkbox-container {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            margin-bottom: 1rem;
            padding: 0.75rem;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 0.5rem;
            transition: all 0.2s ease;
        }
        
        .checkbox-container:hover {
            background: #f1f5f9;
            border-color: #cbd5e1;
        }
        
        .checkbox-container input[type="checkbox"] {
            width: auto;
            margin: 0;
            transform: scale(1.2);
            accent-color: #2563eb;
        }
        
        .checkbox-container label {
            margin: 0;
            font-weight: 500;
            color: #374151;
            cursor: pointer;
            user-select: none;
        }
        
        .checkbox-container input[type="checkbox"]:checked + label {
            color: #2563eb;
            font-weight: 600;
        }
        
        /* Estilos profesionales para el título */
        h1 {
            background: linear-gradient(135deg, #1e293b 0%, #334155 100%);
            color: #ffffff;
            text-align: center;
            padding: 1.5rem 2rem;
            margin: 0 0 2rem 0;
            font-size: 1.8rem;
            font-weight: 700;
            border-radius: 0 0 1rem 1rem;
            box-shadow: 0 4px 12px rgba(30, 41, 59, 0.15);
            text-shadow: 0 1px 2px rgba(0,0,0,0.1);
            letter-spacing: 0.5px;
        }
        
        body {
            background: #f8fafc;
            margin: 0;
            padding: 0;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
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

    // Loader solo para acciones especificas
    function showLoader() {
        var loader = document.getElementById('global-loader');
        if (loader) loader.classList.remove('hide');
        setTimeout(function() {
            if (loader) loader.classList.add('hide');
        }, 4000);
    }
    
    // Cerrar sesión
    Array.from(document.querySelectorAll('a.logout-btn')).forEach(function(btn) {
        btn.addEventListener('click', showLoader);
    });
    </script>
    <h1>Editar Usuario Administrador</h1>
    <div class="form-edit">
        <?php echo $mensaje; ?>
        <form method="post">
            <label for="nombre">Nombre</label>
            <input type="text" name="nombre" id="nombre" maxlength="100" required value="<?php echo htmlspecialchars($usuario['nombre']); ?>">
            <label for="username">Usuario</label>
            <input type="text" name="username" id="username" maxlength="50" required value="<?php echo htmlspecialchars($usuario['username']); ?>">
            <label for="email">Correo</label>
            <input type="email" name="email" id="email" maxlength="100" required value="<?php echo htmlspecialchars($usuario['email']); ?>">
            <label for="rol">Rol</label>
            <select name="rol" id="rol" required onchange="document.getElementById('colegio-select').style.display = this.value === 'admin_colegio' ? 'block' : 'none';">
                <option value="admin_secretaria" <?php if($usuario['rol']=='admin_secretaria') echo 'selected'; ?>>Admin Secretaría</option>
                <option value="admin_colegio" <?php if($usuario['rol']=='admin_colegio') echo 'selected'; ?>>Admin Colegio</option>
            </select>
            <div id="colegio-select" style="<?php echo ($usuario['rol']=='admin_colegio') ? '' : 'display:none;'; ?>">
                <label for="colegio_id">Colegio asignado</label>
                <select name="colegio_id" id="colegio_id">
                    <option value="">No asignado</option>
                    <?php foreach ($colegios as $c): ?>
                        <option value="<?php echo $c['id']; ?>" <?php if($usuario['colegio_id']==$c['id']) echo 'selected'; ?>><?php echo htmlspecialchars($c['nombre']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <label for="nueva_contrasena">Nueva contraseña</label>
            <input type="password" name="nueva_contrasena" id="nueva_contrasena" maxlength="100" autocomplete="new-password" placeholder="Deja vacío para no cambiar">
            <small style="color:#64748b;display:block;margin-bottom:1rem;">Deja este campo vacío si no deseas cambiar la contraseña.</small>
            <div class="checkbox-container">
                <input type="checkbox" name="activo" id="activo" <?php if ($usuario['activo']) echo 'checked'; ?>>
                <label for="activo">Activo</label>
            </div>
            <button type="submit">Guardar Cambios</button>
        </form>
        <a class="volver" href="usuarios.php">&larr; Volver a la lista de usuarios</a>
    </div>
    <script>
        // Mostrar/ocultar select de colegio según el rol
        document.getElementById('rol').addEventListener('change', function() {
            document.getElementById('colegio-select').style.display = this.value === 'admin_colegio' ? 'block' : 'none';
        });
    </script>
</body>
</html> 




