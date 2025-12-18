<?php
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

// Inicializar conexión a la base de datos
$pdo = getConnection();
if ($pdo === false) {
    die("Error: No se pudo conectar a la base de datos. Por favor, intente más tarde.");
}

// Verificar autenticación
if (!isAuthenticated()) {
    redirect('login.php');
}

$userRole = $_SESSION['user_role'];
$userNombre = $_SESSION['user_nombre'];
$colegioId = $_SESSION['user_role'] === 'admin_colegio' ? $_SESSION['colegio_id'] : null;

// Procesar cambios
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && isset($_POST['colegio_id'])) {
        $colegioId = (int)$_POST['colegio_id'];
        $action = $_POST['action'];
        
        // Verificar permisos
        if ($userRole === 'admin_colegio' && $colegioId !== $_SESSION['colegio_id']) {
            $_SESSION['error'] = 'No tienes permisos para modificar este colegio.';
        } else {
            try {
                if ($action === 'habilitar') {
                    $sql = "UPDATE colegios SET agendamientos_activos = 1 WHERE id = ?";
                    executeQuery($sql, [$colegioId]);
                    $_SESSION['success'] = 'Agendamientos habilitados para el colegio.';
                } elseif ($action === 'deshabilitar') {
                    $sql = "UPDATE colegios SET agendamientos_activos = 0 WHERE id = ?";
                    executeQuery($sql, [$colegioId]);
                    $_SESSION['success'] = 'Agendamientos deshabilitados para el colegio.';
                }
            } catch (Exception $e) {
                $_SESSION['error'] = 'Error al actualizar el estado: ' . $e->getMessage();
            }
        }
        
        // Redirigir para evitar reenvío del formulario
        header('Location: gestionar_agendamientos_colegios.php');
        exit;
    }
}

// Obtener lista de colegios según permisos del usuario
if ($userRole === 'admin_secretaria') {
    // Admin de secretaría ve todos los colegios
    $sql = "SELECT c.*,
                   (SELECT COUNT(*) FROM agendamientos a WHERE a.colegio_id = c.id) as total_agendamientos,
                   (SELECT COUNT(*) FROM agendamientos a WHERE a.colegio_id = c.id AND a.estado = 'pendiente') as pendientes
            FROM colegios c
            ORDER BY c.nombre ASC";
    $params = [];
} else {
    // Admin de colegio solo ve su propio colegio
    $sql = "SELECT c.*,
                   (SELECT COUNT(*) FROM agendamientos a WHERE a.colegio_id = c.id) as total_agendamientos,
                   (SELECT COUNT(*) FROM agendamientos a WHERE a.colegio_id = c.id AND a.estado = 'pendiente') as pendientes
            FROM colegios c
            WHERE c.id = ?
            ORDER BY c.nombre ASC";
    $params = [$colegioId];
}

$colegios = [];

try {
    $stmt = $pdo->prepare($sql);
    if ($stmt === false) {
        throw new Exception("Error al preparar la consulta SQL");
    }

    $result = $stmt->execute($params);
    if ($result === false) {
        throw new Exception("Error al ejecutar la consulta");
    }

    $colegios = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if ($colegios === false) {
        $colegios = [];
    }

} catch (PDOException $e) {
    error_log("Error al obtener colegios: " . $e->getMessage());
    $_SESSION['error'] = 'Error al cargar la lista de colegios: ' . $e->getMessage();

    // Verificar si hay un error de tabla no existente
    if ($e->getCode() === '42S02') {
        $_SESSION['error'] = 'Error: La tabla de colegios o agendamientos no existe. ';
        $_SESSION['error'] .= 'Por favor, asegúrese de que la base de datos esté correctamente configurada y las tablas estén creadas.';
    }
} catch (Exception $e) {
    error_log("Error general: " . $e->getMessage());
    $_SESSION['error'] = 'Error inesperado: ' . $e->getMessage();
}

?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Colegios - Sistema de Agendamientos</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/admin.css?v=<?php echo time(); ?>">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <!-- Estilos globales en style.css -->
</head>
<body>
    <!-- Loader global -->
    <div id="global-loader" class="global-loader">
        <div class="loader-animation">
            <span></span><span></span><span></span><span></span>
        </div>
    </div>
    
    <h1>Gestión de Colegios - Sistema de Agendamientos</h1>
    <div class="info-box">
        <strong>Control de Agendamientos</strong>
        <p>Desde aquí puedes gestionar el estado de agendamientos de cada colegio. Los colegios con agendamientos habilitados pueden recibir solicitudes de visita, mientras que los deshabilitados no aparecerán para los usuarios.</p>
    </div>

    <?php if (isset($_SESSION['success'])): ?>
        <div class="message message-success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
    <?php endif; ?>
    <?php if (isset($_SESSION['error'])): ?>
        <div class="message message-error"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
    <?php endif; ?>

    <input type="text" id="search-colegios" class="search-input" placeholder="Buscar colegios por nombre, tipo, zona, jornada, estado de agendamientos...">

    <table id="tabla-colegios">
        <thead>
            <tr>
                <th>ID</th>
                <th>Nombre</th>
                <th>Tipo</th>
                <th>Zona</th>
                <th>Jornada</th>
                <th>Calendario</th>
                <th>Teléfono</th>
                <th>Destacado</th>
                <th>Estado Agendamientos</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($colegios as $colegio): ?>
            <tr>
                <td><?php echo $colegio['id']; ?></td>
                <td><?php echo htmlspecialchars($colegio['nombre']); ?></td>
                <td><?php echo htmlspecialchars($colegio['tipo']); ?></td>
                <td><?php echo htmlspecialchars($colegio['zona']); ?></td>
                <td><?php echo htmlspecialchars($colegio['jornada']); ?></td>
                <td><?php echo htmlspecialchars($colegio['calendario']); ?></td>
                <td><?php echo htmlspecialchars($colegio['telefono']); ?></td>
                <td style="text-align: center; color: #22c55e; font-weight: 700;">
                    <?php echo $colegio['destacado'] ? '✓ Sí' : 'No'; ?>
                </td>
                <td style="text-align: center;">
                    <?php if ($colegio['agendamientos_activos']): ?>
                        <span style="color: #22c55e; font-weight: 700;">Habilitados</span>
                    <?php else: ?>
                        <span style="color: #ef4444; font-weight: 700;">Deshabilitados</span>
                    <?php endif; ?>
                </td>
                <td>
                    <form method="POST" style="display: inline-block;" onsubmit="return confirm('¿Estás seguro de querer ' + (this.action.value === 'habilitar' ? 'habilitar' : 'deshabilitar') + ' los agendamientos para este colegio?');">
                        <input type="hidden" name="colegio_id" value="<?php echo $colegio['id']; ?>">
                        <?php if ($colegio['agendamientos_activos']): ?>
                            <button type="submit" name="action" value="deshabilitar" class="btn btn-red" title="Deshabilitar Agendamientos">
                                <i class="fas fa-ban"></i> Deshabilitar
                            </button>
                        <?php else: ?>
                            <button type="submit" name="action" value="habilitar" class="btn btn-green" title="Habilitar Agendamientos">
                                <i class="fas fa-check"></i> Habilitar
                            </button>
                        <?php endif; ?>
                    </form>
                    <a href="agendamientos.php?colegio_id=<?php echo $colegio['id']; ?>" class="btn btn-blue" title="Gestionar Agendamientos">
                        <i class="fas fa-calendar-alt"></i> Gestionar
                    </a>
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

        // Filtro simple para la tabla
        document.getElementById('search-colegios').addEventListener('input', function() {
            const filter = this.value.toLowerCase();
            const rows = document.querySelectorAll('#tabla-colegios tbody tr');
            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(filter) ? '' : 'none';
            });
        });
    </script>
</body>
</html>
