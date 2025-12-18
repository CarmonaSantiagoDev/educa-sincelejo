<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

// Asegurar codificación UTF-8
header('Content-Type: text/html; charset=UTF-8');
mb_internal_encoding('UTF-8');

// Verificar autenticación y rol
if (!isAuthenticated() || $_SESSION['user_role'] !== 'visitante') {
    redirect('login_visitante.php');
}

// Verificar que se recibió el ID de la preinscripción
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    redirect('dashboard_visitante.php');
}

$preinscripcion_id = (int)$_GET['id'];
$user_id = $_SESSION['user_id'];
$user_email = $_SESSION['user_email'];

// Obtener datos de la preinscripción
$sql = "SELECT p.*, c.nombre as colegio_nombre, c.direccion as colegio_direccion,
               c.telefono as colegio_telefono, c.email as colegio_email
        FROM preinscripciones p
        JOIN colegios c ON p.colegio_id = c.id
        WHERE p.id = ? AND (p.usuario_id = ? OR (p.usuario_id IS NULL AND LOWER(p.email_acudiente) = LOWER(?)))";

$preinscripcion = getRow($sql, [$preinscripcion_id, $user_id, $user_email]);

if (!$preinscripcion) {
    redirect('dashboard_visitante.php');
}

// Marcar notificación como leída al cargar la página (normalización del flujo)
marcarNotificacionLeida($user_id, $user_email, 'preinscripcion', $preinscripcion_id);

// Determinar si se puede tomar acción
$puede_aceptar = in_array($preinscripcion['estado'], ['aprobada', 'pendiente']);
$puede_rechazar = in_array($preinscripcion['estado'], ['aprobada', 'pendiente']);

// Procesar acciones POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'aceptar' && $puede_aceptar) {
        // La preinscripción ya está aprobada, solo marcar como aceptada por el usuario
        $sql = "UPDATE preinscripciones SET estado = 'aceptada_usuario', fecha_revision = NOW() WHERE id = ?";
        executeQuery($sql, [$preinscripcion_id]);

        // Marcar notificación como leída si existe
        marcarNotificacionLeida($user_id, $user_email, 'preinscripcion', $preinscripcion_id);

        redirect('ver_preinscripcion.php?id=' . $preinscripcion_id . '&success=aceptada');
    }

    if ($accion === 'rechazar' && $puede_rechazar) {
        $razon_rechazo = trim($_POST['razon_rechazo'] ?? '');

        if (empty($razon_rechazo)) {
            $error = 'Debes proporcionar una razón para el rechazo.';
        } else {
            $sql = "UPDATE preinscripciones SET estado = 'rechazada_usuario', observaciones = CONCAT(COALESCE(observaciones, ''), '\n\nRechazada por usuario: ', ?), fecha_revision = NOW() WHERE id = ?";
            executeQuery($sql, [$razon_rechazo, $preinscripcion_id]);

            // Marcar notificación como leída si existe
            marcarNotificacionLeida($user_id, $user_email, 'preinscripcion', $preinscripcion_id);

            redirect('ver_preinscripcion.php?id=' . $preinscripcion_id . '&success=rechazada');
        }
    }
}

// Función auxiliar para marcar notificación como leída
function marcarNotificacionLeida($user_id, $user_email, $tipo, $id) {
    try {
        $pdo = getConnection();
        $sql = "INSERT INTO notificaciones_leidas (usuario_id, tipo_notificacion, registro_id, fecha_leida)
                VALUES (?, ?, NOW())
                ON DUPLICATE KEY UPDATE fecha_leida = NOW()";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$user_id, $tipo, $id]);
    } catch (Exception $e) {
        // Silenciar errores de notificaciones
    }
}

// Determinar colores y mensajes según estado
$estado_config = [
    'pendiente' => ['color' => '#f59e0b', 'icono' => 'fas fa-clock', 'mensaje' => 'Tu preinscripción está siendo revisada por la institución.'],
    'aprobada' => ['color' => '#16a34a', 'icono' => 'fas fa-check-circle', 'mensaje' => (!empty($preinscripcion['fecha_visita']) && !empty($preinscripcion['hora_visita'])) ? 
        '¡Tu preinscripción ha sido aprobada y tienes una cita asignada! Revisa los detalles y confirma tu asistencia.' : 
        '¡Tu preinscripción ha sido aprobada! Revisa los detalles y confirma tu aceptación.'],
    'aceptada_usuario' => ['color' => '#16a34a', 'icono' => 'fas fa-thumbs-up', 'mensaje' => 'Has confirmado tu aceptación de esta preinscripción.'],
    'rechazada_usuario' => ['color' => '#dc2626', 'icono' => 'fas fa-times-circle', 'mensaje' => 'Has rechazado esta preinscripción.'],
    'rechazada' => ['color' => '#dc2626', 'icono' => 'fas fa-times-circle', 'mensaje' => 'Esta preinscripción ha sido rechazada por la institución.'],
];

$config = $estado_config[$preinscripcion['estado']] ?? $estado_config['pendiente'];

?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detalles de la Preinscripción - EducaSincelejo</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            border-radius: 15px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            overflow: hidden;
        }

        .header {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            padding: 2rem;
            text-align: center;
        }

        .header i {
            font-size: 3rem;
            margin-bottom: 1rem;
            opacity: 0.9;
        }

        .header h1 {
            font-size: 2rem;
            margin-bottom: 0.5rem;
        }

        .content {
            padding: 2rem;
        }

        .status-card {
            background: #f8fafc;
            border: 2px solid <?php echo $config['color']; ?>;
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            text-align: center;
        }

        .status-card i {
            font-size: 2.5rem;
            color: <?php echo $config['color']; ?>;
            margin-bottom: 1rem;
        }

        .status-card h2 {
            color: <?php echo $config['color']; ?>;
            margin-bottom: 0.5rem;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .info-card {
            background: #f8fafc;
            border-radius: 10px;
            padding: 1.5rem;
            border-left: 4px solid #667eea;
        }

        .info-card h3 {
            color: #374151;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .info-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 0.5rem;
            padding-bottom: 0.5rem;
            border-bottom: 1px solid #e5e7eb;
        }

        .info-item:last-child {
            border-bottom: none;
            margin-bottom: 0;
            padding-bottom: 0;
        }

        .info-label {
            font-weight: 600;
            color: #6b7280;
        }

        .info-value {
            color: #374151;
            text-align: right;
        }

        .actions {
            background: #f8fafc;
            border-radius: 10px;
            padding: 1.5rem;
            margin-top: 2rem;
        }

        .actions h3 {
            color: #374151;
            margin-bottom: 1rem;
        }

        .btn {
            display: inline-block;
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-right: 1rem;
        }

        .btn-accept {
            background: #16a34a;
            color: white;
        }

        .btn-accept:hover {
            background: #15803d;
            transform: translateY(-2px);
        }

        .btn-reject {
            background: #dc2626;
            color: white;
        }

        .btn-reject:hover {
            background: #b91c1c;
            transform: translateY(-2px);
        }

        .btn-back {
            background: #6b7280;
            color: white;
        }

        .btn-back:hover {
            background: #4b5563;
        }

        .rejection-form {
            margin-top: 1rem;
            display: none;
        }

        .rejection-form textarea {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            margin-bottom: 1rem;
            font-family: inherit;
        }

        .alert {
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1rem;
        }

        .alert-success {
            background: #d1fae5;
            color: #065f46;
            border: 1px solid #a7f3d0;
        }

        .alert-error {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fca5a5;
        }

        @media (max-width: 768px) {
            .info-grid {
                grid-template-columns: 1fr;
            }

            .btn {
                display: block;
                width: 100%;
                margin-bottom: 0.5rem;
                margin-right: 0;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <i class="fas fa-clipboard-check"></i>
            <h1>Detalles de la Preinscripción</h1>
            <p>ID: #<?php echo $preinscripcion['id']; ?></p>
        </div>

        <div class="content">
            <?php if (isset($_GET['success'])): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?php if ($_GET['success'] === 'aceptada'): ?>
                        ¡Has confirmado tu aceptación de la preinscripción exitosamente!
                    <?php elseif ($_GET['success'] === 'rechazada'): ?>
                        Has rechazado la preinscripción. La institución ha sido notificada.
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?php if (isset($error)): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-triangle"></i>
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <div class="status-card">
                <i class="<?php echo $config['icono']; ?>"></i>
                <h2><?php echo ucfirst($preinscripcion['estado']); ?></h2>
                <p><?php echo $config['mensaje']; ?></p>
            </div>

            <div class="info-grid">
                <div class="info-card">
                    <h3><i class="fas fa-user"></i> Información del Estudiante</h3>
                    <div class="info-item">
                        <span class="info-label">Nombre:</span>
                        <span class="info-value"><?php echo htmlspecialchars($preinscripcion['nombre_estudiante']); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Documento:</span>
                        <span class="info-value"><?php echo htmlspecialchars($preinscripcion['documento_estudiante']); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Grado:</span>
                        <span class="info-value"><?php echo htmlspecialchars($preinscripcion['grado']); ?></span>
                    </div>
                </div>

                <div class="info-card">
                    <h3><i class="fas fa-school"></i> Información del Colegio</h3>
                    <div class="info-item">
                        <span class="info-label">Institución:</span>
                        <span class="info-value"><?php echo htmlspecialchars($preinscripcion['colegio_nombre'] ?? ''); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Dirección:</span>
                        <span class="info-value"><?php echo htmlspecialchars($preinscripcion['colegio_direccion'] ?? 'No registrada'); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Teléfono:</span>
                        <span class="info-value"><?php echo htmlspecialchars($preinscripcion['colegio_telefono'] ?? 'No registrado'); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Email:</span>
                        <span class="info-value"><?php echo htmlspecialchars($preinscripcion['colegio_email'] ?? 'No registrado'); ?></span>
                    </div>
                </div>

                <div class="info-card">
                    <h3><i class="fas fa-calendar"></i> Detalles de la Preinscripción</h3>
                    <div class="info-item">
                        <span class="info-label">Fecha de Solicitud:</span>
                        <span class="info-value"><?php echo date('d/m/Y H:i', strtotime($preinscripcion['fecha_solicitud'])); ?></span>
                    </div>
                    <?php if ($preinscripcion['fecha_revision']): ?>
                    <div class="info-item">
                        <span class="info-label">Última Revisión:</span>
                        <span class="info-value"><?php echo date('d/m/Y H:i', strtotime($preinscripcion['fecha_revision'])); ?></span>
                    </div>
                    <?php endif; ?>
                </div>

                <div class="info-card">
                    <h3><i class="fas fa-address-card"></i> Información del Acudiente</h3>
                    <div class="info-item">
                        <span class="info-label">Nombre:</span>
                        <span class="info-value"><?php echo htmlspecialchars($preinscripcion['nombre_acudiente']); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Teléfono:</span>
                        <span class="info-value"><?php echo htmlspecialchars($preinscripcion['telefono_acudiente']); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Email:</span>
                        <span class="info-value"><?php echo htmlspecialchars($preinscripcion['email_acudiente']); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Dirección:</span>
                        <span class="info-value"><?php echo htmlspecialchars($preinscripcion['direccion']); ?></span>
                    </div>
                </div>
            </div>

            <?php if ($preinscripcion['observaciones']): ?>
            <div class="info-card">
                <h3><i class="fas fa-comment"></i> Observaciones</h3>
                <p style="color: #374151; line-height: 1.6;"><?php echo nl2br(htmlspecialchars($preinscripcion['observaciones'])); ?></p>
            </div>
            <?php endif; ?>

            <?php if ($preinscripcion['estado'] === 'aprobada' && ($preinscripcion['fecha_visita'] || $preinscripcion['mensaje_aprobacion'])): ?>
            <div class="info-card">
                <h3><i class="fas fa-calendar-check"></i> Información de Aprobación</h3>
                <?php if ($preinscripcion['fecha_visita'] && $preinscripcion['hora_visita']): ?>
                <div class="info-item">
                    <span class="info-label">Fecha de visita:</span>
                    <span class="info-value"><?php echo date('d/m/Y', strtotime($preinscripcion['fecha_visita'])); ?> a las <?php echo date('H:i', strtotime($preinscripcion['hora_visita'])); ?></span>
                </div>
                <?php endif; ?>
                <?php if ($preinscripcion['mensaje_aprobacion']): ?>
                <p style="color: #374151; line-height: 1.6; margin-top: 1rem;"><?php echo nl2br(htmlspecialchars($preinscripcion['mensaje_aprobacion'])); ?></p>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <div class="actions">
                <h3>Acciones Disponibles</h3>

                <?php if ($puede_aceptar): ?>
                <form method="POST" style="display: inline;">
                    <input type="hidden" name="accion" value="aceptar">
                    <button type="submit" class="btn btn-accept" onclick="return confirm('¿Confirmas tu aceptación de esta preinscripción?')">
                        <i class="fas fa-check"></i> Aceptar Preinscripción
                    </button>
                </form>
                <?php endif; ?>

                <?php if ($puede_rechazar): ?>
                <button type="button" class="btn btn-reject" onclick="document.getElementById('rejection-form').style.display='block'; this.style.display='none';">
                    <i class="fas fa-times"></i> Rechazar Preinscripción
                </button>
                <?php endif; ?>

                <a href="dashboard_visitante.php" class="btn btn-back">
                    <i class="fas fa-arrow-left"></i> Volver al Dashboard
                </a>

                <?php if ($puede_rechazar): ?>
                <form method="POST" id="rejection-form" class="rejection-form">
                    <input type="hidden" name="accion" value="rechazar">
                    <label for="razon_rechazo" style="display: block; margin-bottom: 0.5rem; font-weight: 600; color: #374151;">
                        Razón del rechazo (obligatoria):
                    </label>
                    <textarea name="razon_rechazo" id="razon_rechazo" rows="4" placeholder="Explica por qué rechazas esta preinscripción..." required></textarea>
                    <button type="submit" class="btn btn-reject">
                        <i class="fas fa-times"></i> Confirmar Rechazo
                    </button>
                    <button type="button" class="btn btn-back" onclick="document.getElementById('rejection-form').style.display='none'; document.querySelector('.btn-reject').style.display='inline-block';">
                        Cancelar
                    </button>
                </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>