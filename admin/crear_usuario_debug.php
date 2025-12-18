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

echo "<div style='background: linear-gradient(135deg, #1e293b 0%, #334155 100%); color: #f8fafc; padding: 2rem; border-radius: 1rem; margin: 2rem 0; box-shadow: 0 8px 32px rgba(0,0,0,0.12);'>";
echo "<h1 style='margin: 0 0 1rem 0; font-size: 2rem; font-weight: 700;'>🔧 Panel de Diagnóstico</h1>";
echo "<p style='margin: 0; opacity: 0.9;'>Verificación del sistema y creación de usuarios administradores</p>";
echo "</div>";

// Mostrar información de sesión
echo "<div style='background: #ffffff; padding: 1.5rem; border-radius: 1rem; margin: 1.5rem 0; box-shadow: 0 4px 16px rgba(0,0,0,0.08); border-left: 4px solid #3b82f6;'>";
echo "<h3 style='margin: 0 0 1rem 0; color: #1e293b; font-size: 1.1rem; font-weight: 600;'>👤 Información de Sesión</h3>";
echo "<div style='display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem;'>";
echo "<div><strong style='color: #64748b;'>User ID:</strong><br><span style='color: #1e293b; font-weight: 500;'>" . ($_SESSION['user_id'] ?? 'No definido') . "</span></div>";
echo "<div><strong style='color: #64748b;'>User Role:</strong><br><span style='color: #1e293b; font-weight: 500;'>" . ($_SESSION['user_role'] ?? 'No definido') . "</span></div>";
echo "<div><strong style='color: #64748b;'>Username:</strong><br><span style='color: #1e293b; font-weight: 500;'>" . ($_SESSION['username'] ?? 'No definido') . "</span></div>";
echo "</div>";
echo "</div>";

// Obtener también colegios que SÍ tienen administrador para mostrar información completa
$colegios_con_admin = getRows("
    SELECT c.id, c.nombre, u.nombre as admin_nombre, u.username as admin_username
    FROM colegios c 
    INNER JOIN usuarios u ON c.id = u.colegio_id 
    WHERE c.activo = 1 
    AND u.rol = 'admin_colegio' 
    AND u.activo = 1 
    ORDER BY c.nombre
");

// Mostrar colegios disponibles (sin administrador)
echo "<div style='background: #ffffff; padding: 1.5rem; border-radius: 1rem; margin: 1.5rem 0; box-shadow: 0 4px 16px rgba(0,0,0,0.08); border-left: 4px solid #16a34a;'>";
echo "<h3 style='margin: 0 0 1rem 0; color: #1e293b; font-size: 1.1rem; font-weight: 600;'>🏫 Colegios Disponibles para Asignar</h3>";
echo "<p style='margin: 0 0 1rem 0; color: #64748b; font-size: 0.9rem;'>Solo se muestran colegios que NO tienen un administrador asignado actualmente.</p>";

if (empty($colegios)) {
    echo "<div style='background: #fef2f2; color: #991b1b; padding: 1rem; border-radius: 0.5rem; border: 1px solid #fecaca;'>";
    echo "❌ No hay colegios disponibles para asignar. Todos los colegios ya tienen administrador.";
    echo "</div>";
} else {
    echo "<div style='display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 0.75rem;'>";
    foreach ($colegios as $c) {
        echo "<div style='background: #f0fdf4; padding: 0.75rem; border-radius: 0.5rem; border: 1px solid #bbf7d0;'>";
        echo "<strong style='color: #166534;'>{$c['nombre']}</strong><br>";
        echo "<small style='color: #16a34a;'>✅ Disponible para asignar (ID: {$c['id']})</small>";
        echo "</div>";
    }
    echo "</div>";
}
echo "</div>";

// Mostrar colegios que ya tienen administrador
if (!empty($colegios_con_admin)) {
    echo "<div style='background: #ffffff; padding: 1.5rem; border-radius: 1rem; margin: 1.5rem 0; box-shadow: 0 4px 16px rgba(0,0,0,0.08); border-left: 4px solid #f59e0b;'>";
    echo "<h3 style='margin: 0 0 1rem 0; color: #1e293b; font-size: 1.1rem; font-weight: 600;'>👥 Colegios con Administrador Asignado</h3>";
    echo "<p style='margin: 0 0 1rem 0; color: #64748b; font-size: 0.9rem;'>Estos colegios ya tienen un administrador y no aparecen en las opciones de asignación.</p>";
    echo "<div style='display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 0.75rem;'>";
    foreach ($colegios_con_admin as $c) {
        echo "<div style='background: #fef3c7; padding: 0.75rem; border-radius: 0.5rem; border: 1px solid #fde68a;'>";
        echo "<strong style='color: #92400e;'>{$c['nombre']}</strong><br>";
        echo "<small style='color: #d97706;'>👤 Admin: {$c['admin_nombre']} ({$c['admin_username']})</small>";
        echo "</div>";
    }
    echo "</div>";
    echo "</div>";
}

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
    } else {
        // Verificar usuario único
        $existe = getRow("SELECT id FROM usuarios WHERE username = ? OR email = ?", [$username, $email]);
        if ($existe) {
            $mensaje = '<div class="error">El usuario o correo ya existe.</div>';
        } else {
            $hash = hashPassword($contrasena);
            $sql = "INSERT INTO usuarios (nombre, username, email, password, rol, colegio_id, activo) VALUES (?, ?, ?, ?, ?, ?, ?)";
            
            $result = executeQuery($sql, [$nombre, $username, $email, $hash, $rol, $colegio_id, $activo]);
            
            echo "<div style='background: " . ($result ? '#d1fae5' : '#fee2e2') . "; color: " . ($result ? '#065f46' : '#991b1b') . "; padding: 1.5rem; border-radius: 1rem; margin: 1.5rem 0; box-shadow: 0 4px 16px rgba(0,0,0,0.08); border-left: 4px solid " . ($result ? '#16a34a' : '#dc2626') . ";'>";
            echo "<h3 style='margin: 0 0 0.5rem 0; font-size: 1.1rem; font-weight: 600;'>" . ($result ? "✅" : "❌") . " Resultado de la Operación</h3>";
            echo "<p style='margin: 0; font-weight: 500;'>" . ($result ? 'Usuario creado exitosamente en la base de datos' : 'Error al crear el usuario. Verifica los datos e intenta nuevamente') . "</p>";
            echo "</div>";
            
            if ($result) {
                $mensaje = '<div class="success">Usuario creado correctamente.</div>';
            } else {
                $mensaje = '<div class="error">Error al crear el usuario. Verifica que todos los campos sean válidos.</div>';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Debug - Crear Usuario</title>
    <link rel="icon" href="../matricula.ico" type="image/x-icon">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        body { 
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif; 
            background: linear-gradient(135deg, #f1f5f9 0%, #e2e8f0 100%); 
            padding: 2rem; 
            margin: 0;
            min-height: 100vh;
        }
        .form-edit { 
            max-width: 500px; 
            margin: 2rem auto; 
            background: #ffffff; 
            padding: 2rem; 
            border-radius: 1.2rem; 
            box-shadow: 0 8px 32px rgba(0,0,0,0.12);
            border: 1px solid rgba(255,255,255,0.2);
        }
        .form-edit h1 {
            color: #1e293b;
            font-size: 1.8rem;
            font-weight: 700;
            margin-bottom: 1.5rem;
            text-align: center;
        }
        .form-edit label { 
            display: block; 
            margin-bottom: 0.5rem; 
            font-weight: 600; 
            color: #374151;
            font-size: 0.95rem;
        }
        .form-edit input, .form-edit select { 
            width: 100%; 
            padding: 0.75rem; 
            margin-bottom: 1rem; 
            border: 2px solid #e5e7eb; 
            border-radius: 0.6rem; 
            font-size: 1rem;
            transition: all 0.2s ease;
            box-sizing: border-box;
        }
        .form-edit input:focus, .form-edit select:focus { 
            outline: none; 
            border-color: #3b82f6; 
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }
        .form-edit button { 
            background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%); 
            color: #fff; 
            border: none; 
            padding: 0.875rem 1.75rem; 
            border-radius: 0.6rem; 
            font-size: 1rem; 
            font-weight: 600;
            cursor: pointer; 
            transition: all 0.2s ease;
            width: 100%;
            margin-top: 1rem;
        }
        .form-edit button:hover { 
            background: linear-gradient(135deg, #1d4ed8 0%, #1e40af 100%);
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3);
        }
        .success { 
            background: #d1fae5; 
            color: #065f46; 
            margin-bottom: 1rem; 
            padding: 1rem; 
            border-radius: 0.6rem; 
            border: 1px solid #a7f3d0;
            font-weight: 500;
        }
        .error { 
            background: #fee2e2; 
            color: #991b1b; 
            margin-bottom: 1rem; 
            padding: 1rem; 
            border-radius: 0.6rem; 
            border: 1px solid #fecaca;
            font-weight: 500;
        }
        .volver { 
            display: block; 
            margin: 1.5rem auto 0; 
            text-align: center; 
            color: #3b82f6; 
            text-decoration: none; 
            font-weight: 600;
            padding: 0.75rem 1.5rem;
            border-radius: 0.6rem;
            transition: all 0.2s ease;
            background: #f8fafc;
            border: 2px solid #e5e7eb;
        }
        .volver:hover {
            background: #e0e7ff;
            border-color: #3b82f6;
            color: #1d4ed8;
        }
        .form-section {
            background: #f8fafc;
            padding: 1rem;
            border-radius: 0.6rem;
            margin-bottom: 1rem;
            border: 1px solid #e2e8f0;
        }
        .form-section small {
            color: #64748b;
            font-size: 0.875rem;
            line-height: 1.4;
        }
        .checkbox-container {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 1rem;
        }
        .checkbox-container input[type="checkbox"] {
            width: auto;
            margin: 0;
        }
        .checkbox-container label {
            margin: 0;
            font-weight: 500;
        }
    </style>
</head>
<body>
    <div class="form-edit">
        <h1>🔧 Crear Usuario Administrador</h1>
        <?php echo $mensaje; ?>
        <form method="post">
            <label for="nombre">Nombre Completo</label>
            <input type="text" name="nombre" id="nombre" maxlength="100" required placeholder="Ingrese el nombre completo">
            
            <label for="username">Nombre de Usuario</label>
            <input type="text" name="username" id="username" maxlength="50" required placeholder="Ingrese el nombre de usuario">
            
            <label for="email">Correo Electrónico</label>
            <input type="email" name="email" id="email" maxlength="100" required placeholder="usuario@gmail.com">
            
            <label for="contrasena">Contraseña</label>
            <input type="password" name="contrasena" id="contrasena" maxlength="100" required autocomplete="new-password" placeholder="Ingrese una contraseña segura">
            
            <label for="rol">Tipo de Administrador</label>
            <select name="rol" id="rol" required onchange="document.getElementById('colegio-select').style.display = this.value === 'admin_colegio' ? 'block' : 'none';">
                <option value="admin_secretaria">👑 Admin Secretaría (Super Admin)</option>
                <option value="admin_colegio" selected>🏫 Admin Colegio</option>
            </select>
            
            <div class="form-section">
                <small>Solo se pueden crear usuarios administradores. Los usuarios visitantes se registran desde la página principal del sistema.</small>
            </div>
            
            <div id="colegio-select" style="display:block;">
                <label for="colegio_id">Colegio Asignado</label>
                <select name="colegio_id" id="colegio_id">
                    <option value="">Seleccione un colegio</option>
                    <?php foreach ($colegios as $c): ?>
                        <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['nombre']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="checkbox-container">
                <input type="checkbox" name="activo" id="activo" checked>
                <label for="activo">Usuario Activo</label>
            </div>
            
            <button type="submit">✅ Crear Usuario Administrador</button>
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