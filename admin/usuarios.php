<?php
session_start();
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['user_role'], ['admin_secretaria', 'admin_colegio'])) {
    header('Location: login.php');
    exit;
}
require_once __DIR__ . '/../includes/functions.php';

// Obtener usuarios según el rol (solo administradores, no visitantes)
if ($_SESSION['user_role'] === 'admin_secretaria') {
    // El super admin ve todos los usuarios excepto a sí mismo
    $sql = "SELECT u.id, u.nombre, u.username, u.rol, u.activo, u.colegio_id, c.nombre as colegio_nombre 
            FROM usuarios u 
            LEFT JOIN colegios c ON u.colegio_id = c.id 
            WHERE u.rol IN ('admin_colegio', 'admin_secretaria')
            AND u.id != ?
            ORDER BY u.nombre";
    $usuarios = getRows($sql, [$_SESSION['user_id']]);
} else {
    // admin_colegio solo ve usuarios administradores de su colegio
    $sql = "SELECT u.id, u.nombre, u.username, u.rol, u.activo, u.colegio_id, c.nombre as colegio_nombre 
            FROM usuarios u 
            LEFT JOIN colegios c ON u.colegio_id = c.id 
            WHERE u.colegio_id = ? AND u.rol IN ('admin_colegio', 'admin_secretaria')
            ORDER BY u.nombre";
    $usuarios = getRows($sql, [$_SESSION['colegio_id']]);
}
?>
<!DOCTYPE html>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Gestión de Usuarios</title>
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
    <h1>Gestión de Usuarios Administradores</h1>
    <div style="display:flex;justify-content:flex-end;align-items:center;gap:1rem;margin-bottom:2rem;">
        <a href="dashboard.php" class="btn-action" style="background:linear-gradient(135deg,#2563eb 0%,#1d4ed8 100%);color:#fff;padding:0.75rem 1.5rem;border-radius:0.6rem;text-decoration:none;font-weight:700;display:inline-block;min-width:160px;text-align:center;box-shadow:0 4px 12px rgba(37,99,235,0.25);transition:all 0.2s ease;" onmouseover="this.style.transform='translateY(-2px)';this.style.boxShadow='0 6px 16px rgba(37,99,235,0.35)'" onmouseout="this.style.transform='translateY(0)';this.style.boxShadow='0 4px 12px rgba(37,99,235,0.25)'">Ir al Dashboard</a>
    </div>
    <?php if ($_SESSION['user_role'] === 'admin_secretaria'): ?>
    <div style="margin:1.5rem 0;">
        <a href="crear_usuario_debug.php" class="btn-action btn-add" style="background:linear-gradient(135deg,#f59e0b 0%,#d97706 100%);color:#fff;padding:0.75rem 1.5rem;border-radius:0.6rem;text-decoration:none;font-weight:700;display:inline-block;box-shadow:0 4px 12px rgba(245,158,11,0.25);transition:all 0.2s ease;" onmouseover="this.style.transform='translateY(-2px)';this.style.boxShadow='0 6px 16px rgba(245,158,11,0.35)'" onmouseout="this.style.transform='translateY(0)';this.style.boxShadow='0 4px 12px rgba(245,158,11,0.25)'">🔧 Debug - Crear Usuario</a>
    </div>
    <?php endif; ?>
    <table class="usuarios-table">
        <thead>
            <tr>
                <th>Nombre</th>
                <th>Usuario</th>
                <th>Rol</th>
                <th>Estado</th>
                <th>Colegio asignado</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($usuarios as $u): ?>
            <tr>
                <td><?php echo htmlspecialchars($u['nombre']); ?></td>
                <td><?php echo htmlspecialchars($u['username']); ?></td>
                <td><?php echo ucfirst($u['rol']); ?></td>
                <td><?php echo $u['activo'] ? '<span class="estado-activo">Activo</span>' : '<span class="estado-inactivo">Inactivo</span>'; ?></td>
                <td><?php echo $u['colegio_nombre'] ? htmlspecialchars($u['colegio_nombre']) : 'No asignado'; ?></td>
                <td class="actions">
                    <?php if ($_SESSION['user_role'] === 'admin_secretaria'): ?>
                        <a href="editar_usuario.php?id=<?php echo $u['id']; ?>" class="btn-action btn-edit" title="Editar">
                            <i class="fas fa-edit"></i>
                        </a>
                        <button class="btn-action btn-delete" title="Eliminar" onclick="alert('Funcionalidad de eliminar próximamente')">
                            <i class="fas fa-trash"></i>
                        </button>
                    <?php else: ?>
                        <span style="color: #6b7280;">Solo vista</span>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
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