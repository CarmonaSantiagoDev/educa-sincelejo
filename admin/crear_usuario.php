<?php
session_start();
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['user_role'], ['admin_secretaria', 'admin_colegio'])) {
    header('Location: login.php');
    exit;
}

// Solo admin_secretaria puede crear usuarios
if ($_SESSION['user_role'] !== 'admin_secretaria') {
    header('Location: dashboard.php');
    exit;
}
require_once __DIR__ . '/../includes/functions.php';

// Obtener colegios activos que NO tienen administrador asignado
$colegios = getRows("
    SELECT c.id, c.nombre 
    FROM colegios c 
    WHERE c.activo = 1 
    AND c.id NOT IN (
        SELECT DISTINCT u.colegio_id 
        FROM usuarios u 
        WHERE u.rol = 'admin_colegio' 
        AND u.activo = 1 
        AND u.colegio_id IS NOT NULL
    ) 
    ORDER BY c.nombre
");
$mensaje = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = trim($_POST['nombre'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $rol = $_POST['rol'] ?? 'admin_colegio';
    $colegio_id = ($rol === 'admin_colegio') ? ($_POST['colegio_id'] ?? null) : null;
    $activo = isset($_POST['activo']) ? 1 : 0;
    $contrasena = trim($_POST['contrasena'] ?? '');
    if ($nombre === '' || $username === '' || $email === '' || $contrasena === '') {
        $mensaje = '<div class="error">Todos los campos son obligatorios.</div>';
    } elseif ($rol === 'admin_colegio' && !empty($colegio_id)) {
        // Verificar que el colegio no tenga ya un administrador asignado
        $colegio_ocupado = getRow("SELECT id FROM usuarios WHERE colegio_id = ? AND rol = 'admin_colegio' AND activo = 1", [$colegio_id]);
        if ($colegio_ocupado) {
            $mensaje = '<div class="error">Este colegio ya tiene un administrador asignado. Selecciona otro colegio o desactiva el administrador actual.</div>';
        } else {
            // Verificar usuario único
            $existe = getRow("SELECT id FROM usuarios WHERE username = ? OR email = ?", [$username, $email]);
            if ($existe) {
                $mensaje = '<div class="error">El usuario o correo ya existe.</div>';
            } else {
            $hash = hashPassword($contrasena);
            $sql = "INSERT INTO usuarios (nombre, username, email, password, rol, colegio_id, activo) VALUES (?, ?, ?, ?, ?, ?, ?)";
            $result = executeQuery($sql, [$nombre, $username, $email, $hash, $rol, $colegio_id, $activo]);
            if ($result) {
                $mensaje = '<div class="success">Usuario creado correctamente. La página se recargará automáticamente...</div>';
                echo "<script>
                    window.location.href = 'usuarios.php';
                </script>";
            } else {
                $mensaje = '<div class="error">Error al crear el usuario. Verifica que todos los campos sean válidos.</div>';
            }
        }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Crear Usuario</title>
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
    <h1>Crear Usuario Administrador</h1>
    <div class="form-edit">
        <?php echo $mensaje; ?>
        <form method="post">
            <label for="nombre">Nombre</label>
            <input type="text" name="nombre" id="nombre" maxlength="100" required>
            <label for="username">Usuario</label>
            <input type="text" name="username" id="username" maxlength="50" required>
            <label for="email">Correo</label>
            <input type="email" name="email" id="email" maxlength="100" required>
            <label for="contrasena">Contraseña</label>
            <input type="password" name="contrasena" id="contrasena" maxlength="100" required autocomplete="new-password">
            <label for="rol">Rol</label>
            <select name="rol" id="rol" required onchange="document.getElementById('colegio-select').style.display = this.value === 'admin_colegio' ? 'block' : 'none';">
                <option value="admin_secretaria">Admin Secretaría</option>
                <option value="admin_colegio" selected>Admin Colegio</option>
            </select>
            <small style="color:#64748b;display:block;margin-bottom:1rem;">Solo se pueden crear usuarios administradores. Los usuarios visitantes se registran desde la página principal. Solo se muestran colegios que no tienen administrador asignado.</small>
            <div id="colegio-select" style="display:block;">
                <label for="colegio_id">Colegio asignado</label>
                <?php if (empty($colegios)): ?>
                    <div style="background: #fef3c7; border: 1px solid #f59e0b; border-radius: 0.5rem; padding: 1rem; margin-bottom: 1rem;">
                        <strong style="color: #92400e;">⚠️ No hay colegios disponibles</strong>
                        <p style="margin: 0.5rem 0 0 0; color: #92400e; font-size: 0.9rem;">
                            Todos los colegios ya tienen un administrador asignado. 
                            Para asignar este usuario a un colegio, primero debes desactivar o eliminar el administrador actual.
                        </p>
                    </div>
                    <select name="colegio_id" id="colegio_id" disabled>
                        <option value="">No hay colegios disponibles</option>
                    </select>
                <?php else: ?>
                    <select name="colegio_id" id="colegio_id">
                        <option value="">No asignado</option>
                        <?php foreach ($colegios as $c): ?>
                            <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['nombre']); ?></option>
                        <?php endforeach; ?>
                    </select>
                <?php endif; ?>
            </div>
            <div class="checkbox-container">
                <input type="checkbox" name="activo" id="activo" checked>
                <label for="activo">Activo</label>
            </div>
            <button type="submit">Crear Usuario</button>
        </form>
        <a class="volver" href="usuarios.php">&larr; Volver a la lista de usuarios</a>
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

        // Mostrar/ocultar select de colegio según el rol
        document.getElementById('rol').addEventListener('change', function() {
            document.getElementById('colegio-select').style.display = this.value === 'admin_colegio' ? 'block' : 'none';
        });
    </script>
</body>
</html> 