<?php
// dashboard_simple.php - Versión simplificada para testing
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

if (!isAuthenticated() || $_SESSION['user_role'] !== 'visitante') {
    redirect('login_visitante.php');
}

$user = [
    'id' => $_SESSION['user_id'],
    'email' => $_SESSION['user_email']
];

// Obtener algunas solicitudes de prueba
$solicitudes = [];

// Agendamientos
$sql_agendamientos = "SELECT 'agendamiento' as tipo_solicitud, a.id, a.nombre_estudiante, a.documento_estudiante, a.grado, c.nombre as colegio, a.estado
                     FROM agendamientos a
                     JOIN colegios c ON a.colegio_id = c.id
                     WHERE (a.usuario_id = ? OR a.email_acudiente = ?) AND a.estado IN ('confirmado', 'aprobada')
                     ORDER BY a.fecha_solicitud DESC LIMIT 1";

$result_agendamientos = getRows($sql_agendamientos, [$user['id'], $user['email']]);
$solicitudes = array_merge($solicitudes, $result_agendamientos);

// Preinscripciones
$sql_preinscripciones = "SELECT 'preinscripcion' as tipo_solicitud, p.id, p.nombre_estudiante, p.documento_estudiante, p.grado, c.nombre as colegio, p.estado
                        FROM preinscripciones p
                        JOIN colegios c ON p.colegio_id = c.id
                        WHERE (p.usuario_id = ? OR p.email_acudiente = ?) AND p.estado IN ('aprobada', 'confirmado')
                        ORDER BY p.fecha_solicitud DESC LIMIT 1";

$result_preinscripciones = getRows($sql_preinscripciones, [$user['id'], $user['email']]);
$solicitudes = array_merge($solicitudes, $result_preinscripciones);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Simple - Educa Sincelejo</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; background: #f5f5f5; }
        .container { max-width: 800px; margin: 0 auto; background: white; padding: 20px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .solicitud-card { border: 1px solid #ddd; border-radius: 8px; padding: 15px; margin: 10px 0; background: white; }
        .action-buttons { display: flex; gap: 10px; margin-top: 10px; }
        .action-btn { padding: 8px 15px; border: none; border-radius: 5px; cursor: pointer; font-weight: bold; }
        .accept-btn { background: #16a34a; color: white; }
        .reject-btn { background: #dc2626; color: white; }
        .toast { position: fixed; top: 20px; right: 20px; background: #16a34a; color: white; padding: 10px 20px; border-radius: 5px; display: none; }
    </style>
</head>
<body>
    <div class="container">
        <h1>Dashboard Simple - Testing</h1>
        <p>Usuario: <?php echo htmlspecialchars($user['email']); ?></p>

        <h2>Mis Solicitudes</h2>

        <?php if (empty($solicitudes)): ?>
            <p>No hay solicitudes disponibles para probar.</p>
        <?php else: ?>
            <?php foreach ($solicitudes as $solicitud): ?>
                <?php
                $puede_aceptar = in_array($solicitud['estado'], ['confirmado', 'aprobada']);
                $puede_rechazar = in_array($solicitud['estado'], ['confirmado', 'aprobada']);
                ?>
                <div class="solicitud-card" id="card-<?php echo $solicitud['id']; ?>">
                    <h3><?php echo ucfirst($solicitud['tipo_solicitud']); ?> #<?php echo $solicitud['id']; ?></h3>
                    <p><strong>Estudiante:</strong> <?php echo htmlspecialchars($solicitud['nombre_estudiante']); ?></p>
                    <p><strong>Documento:</strong> <?php echo htmlspecialchars($solicitud['documento_estudiante']); ?></p>
                    <p><strong>Grado:</strong> <?php echo htmlspecialchars($solicitud['grado']); ?></p>
                    <p><strong>Colegio:</strong> <?php echo htmlspecialchars($solicitud['colegio']); ?></p>
                    <p><strong>Estado:</strong> <?php echo htmlspecialchars($solicitud['estado']); ?></p>

                    <div class="action-buttons">
                        <?php if ($puede_aceptar): ?>
                        <button class="action-btn accept-btn" onclick="tomarAccion('<?php echo $solicitud['tipo_solicitud']; ?>', <?php echo $solicitud['id']; ?>, 'aceptar', this)">
                            <i class="fas fa-check"></i> Aceptar
                        </button>
                        <?php endif; ?>
                        <?php if ($puede_rechazar): ?>
                        <button class="action-btn reject-btn" onclick="tomarAccion('<?php echo $solicitud['tipo_solicitud']; ?>', <?php echo $solicitud['id']; ?>, 'rechazar', this)">
                            <i class="fas fa-times"></i> Rechazar
                        </button>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>

        <div id="toast" class="toast">Mensaje de prueba</div>
    </div>

    <script>
        console.log('Dashboard simple loaded');

        function mostrarToast(mensaje, tipo = 'success') {
            const toast = document.getElementById('toast');
            toast.textContent = mensaje;
            toast.style.background = tipo === 'success' ? '#16a34a' : '#dc2626';
            toast.style.display = 'block';
            setTimeout(() => {
                toast.style.display = 'none';
            }, 3000);
        }

        async function tomarAccion(tipo, id, accion, buttonElement) {
            console.log('tomarAccion called:', tipo, id, accion);

            // Mostrar loading
            buttonElement.disabled = true;
            buttonElement.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Procesando...';

            try {
                let url = '';
                const data = new FormData();
                data.append('accion', accion);

                if (tipo === 'agendamiento') {
                    url = `ver_agendamiento.php?id=${id}`;
                } else if (tipo === 'preinscripcion') {
                    url = `ver_preinscripcion.php?id=${id}`;
                } else {
                    throw new Error('Tipo no válido');
                }

                if (accion === 'rechazar') {
                    const razon = prompt('Razón del rechazo:');
                    if (!razon) {
                        buttonElement.disabled = false;
                        buttonElement.innerHTML = '<i class="fas fa-times"></i> Rechazar';
                        return;
                    }
                    data.append('razon_rechazo', razon);
                }

                const response = await fetch(url, {
                    method: 'POST',
                    body: data
                });

                if (response.ok) {
                    mostrarToast(`${accion} ${tipo} exitosamente`, 'success');
                    setTimeout(() => location.reload(), 1500);
                } else {
                    throw new Error('Error del servidor');
                }

            } catch (error) {
                console.error('Error:', error);
                mostrarToast('Error: ' + error.message, 'error');

                buttonElement.disabled = false;
                buttonElement.innerHTML = accion === 'aceptar' ?
                    '<i class="fas fa-check"></i> Aceptar' :
                    '<i class="fas fa-times"></i> Rechazar';
            }
        }

        // Test inicial
        mostrarToast('Dashboard simple cargado correctamente', 'success');
    </script>
</body>
</html>