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

$user = [
    'id' => $_SESSION['user_id'],
    'nombre' => $_SESSION['user_nombre'],
    'email' => $_SESSION['user_email']
];

// Obtener solicitudes del usuario
// SEGURIDAD CRÍTICA: Solo mostrar registros que pertenezcan EXCLUSIVAMENTE al usuario actual
$agendamientos = [];
$preinscripciones = [];

// PRIMERA CONSULTA: Registros con usuario_id asignado correctamente al usuario actual
$ag_con_usuario = getRows("SELECT a.id, a.nombre_estudiante, a.documento_estudiante, a.colegio_id, a.grado,
                          a.nombre_acudiente, a.telefono_acudiente, a.email_acudiente, a.usuario_id,
                          a.direccion, a.fecha_visita, a.hora_visita, a.observaciones, a.estado,
                          a.fecha_solicitud, a.fecha_revision, a.admin_revisor_id,
                          c.nombre as colegio_nombre, c.direccion as colegio_direccion,
                          c.telefono as colegio_telefono, c.email as colegio_email,
                          'agendamiento' as tipo_solicitud
                          FROM agendamientos a
                          JOIN colegios c ON a.colegio_id = c.id
                          WHERE a.usuario_id = ? AND a.usuario_id IS NOT NULL
                          ORDER BY a.fecha_solicitud DESC",
                          [$user['id']]);

// SEGUNDA CONSULTA: Registros antiguos sin usuario_id pero con email del usuario actual
// IMPORTANTE: Usar LOWER() para comparación case-insensitive
$ag_sin_usuario = getRows("SELECT a.id, a.nombre_estudiante, a.documento_estudiante, a.colegio_id, a.grado,
                          a.nombre_acudiente, a.telefono_acudiente, a.email_acudiente, a.usuario_id,
                          a.direccion, a.fecha_visita, a.hora_visita, a.observaciones, a.estado,
                          a.fecha_solicitud, a.fecha_revision, a.admin_revisor_id,
                          c.nombre as colegio_nombre, c.direccion as colegio_direccion,
                          c.telefono as colegio_telefono, c.email as colegio_email,
                          'agendamiento' as tipo_solicitud
                          FROM agendamientos a
                          JOIN colegios c ON a.colegio_id = c.id
                          WHERE a.usuario_id IS NULL AND LOWER(a.email_acudiente) = LOWER(?)
                          ORDER BY a.fecha_solicitud DESC",
                          [$user['email']]);

$agendamientos = array_merge($ag_con_usuario, $ag_sin_usuario);

// MISMA LÓGICA PARA PREINSCRIPCIONES
$pre_con_usuario = getRows("SELECT p.id, p.nombre_estudiante, p.documento_estudiante, p.colegio_id, p.grado,
                           p.nombre_acudiente, p.telefono_acudiente, p.email_acudiente, p.usuario_id,
                           p.direccion, p.fecha_visita, p.hora_visita, p.observaciones, p.estado,
                           p.fecha_solicitud, p.fecha_revision, p.admin_revisor_id,
                           c.nombre as colegio_nombre, c.direccion as colegio_direccion,
                           c.telefono as colegio_telefono, c.email as colegio_email,
                           'preinscripcion' as tipo_solicitud
                           FROM preinscripciones p
                           JOIN colegios c ON p.colegio_id = c.id
                           WHERE p.usuario_id = ? AND p.usuario_id IS NOT NULL
                           ORDER BY p.fecha_solicitud DESC",
                           [$user['id']]);

$pre_sin_usuario = getRows("SELECT p.id, p.nombre_estudiante, p.documento_estudiante, p.colegio_id, p.grado,
                           p.nombre_acudiente, p.telefono_acudiente, p.email_acudiente, p.usuario_id,
                           p.direccion, p.fecha_visita, p.hora_visita, p.observaciones, p.estado,
                           p.fecha_solicitud, p.fecha_revision, p.admin_revisor_id,
                           c.nombre as colegio_nombre, c.direccion as colegio_direccion,
                           c.telefono as colegio_telefono, c.email as colegio_email,
                           'preinscripcion' as tipo_solicitud
                           FROM preinscripciones p
                           JOIN colegios c ON p.colegio_id = c.id
                           WHERE p.usuario_id IS NULL AND LOWER(p.email_acudiente) = LOWER(?)
                           ORDER BY p.fecha_solicitud DESC",
                           [$user['email']]);

$preinscripciones = array_merge($pre_con_usuario, $pre_sin_usuario);

// Combinar resultados en PHP
$solicitudes = array_merge($agendamientos, $preinscripciones);

// SEGURIDAD ADICIONAL: Verificar que NO hay registros de otros usuarios mezclados
// Esto es una verificación de integridad - si falla, hay un problema grave de seguridad
$solicitudes_verificadas = [];
$registros_invalidos = [];

foreach ($solicitudes as $solicitud) {
    $es_valido = false;

    // Regla 1: Si tiene usuario_id, debe ser exactamente el del usuario actual
    if ($solicitud['usuario_id'] !== null) {
        if ($solicitud['usuario_id'] == $user['id']) {
            $es_valido = true;
        } else {
            // ¡REGISTRO INVÁLIDO! Pertenece a otro usuario
            $registros_invalidos[] = $solicitud;
            continue;
        }
    }
    // Regla 2: Si no tiene usuario_id, el email debe coincidir exactamente (case-insensitive)
    elseif ($solicitud['usuario_id'] === null) {
        if (strtolower($solicitud['email_acudiente']) === strtolower($user['email'])) {
            $es_valido = true;
        } else {
            // ¡REGISTRO INVÁLIDO! Email no coincide
            $registros_invalidos[] = $solicitud;
            continue;
        }
    }

    if ($es_valido) {
        $solicitudes_verificadas[] = $solicitud;
    }
}

$solicitudes = $solicitudes_verificadas;

// ALERTA DE SEGURIDAD: Si hay registros inválidos, detener ejecución y mostrar error
if (!empty($registros_invalidos)) {
    error_log("SEGURIDAD CRÍTICA: Dashboard visitante intentó mostrar " . count($registros_invalidos) . " registros inválidos para usuario ID={$user['id']} Email={$user['email']}");
    foreach ($registros_invalidos as $invalido) {
        error_log("Registro inválido bloqueado: ID={$invalido['id']} Tipo={$invalido['tipo_solicitud']} Usuario_ID=" . ($invalido['usuario_id'] ?? 'NULL') . " Email={$invalido['email_acudiente']}");
    }

    // Mostrar página de error en lugar de datos incorrectos
    echo "<!DOCTYPE html><html><head><title>Error de Seguridad</title></head><body>";
    echo "<h1>Error de Seguridad</h1>";
    echo "<p>Se detectó un problema de integridad de datos. Contacte al administrador del sistema.</p>";
    echo "<p><a href='logout.php'>Cerrar Sesión</a></p>";
    echo "</body></html>";
    exit();
}

// Ordenar por fecha_solicitud descendente
usort($solicitudes, function($a, $b) {
    return strtotime($b['fecha_solicitud']) - strtotime($a['fecha_solicitud']);
});

// Calcular estadísticas basadas en los registros filtrados
$stats = [
    'total_solicitudes' => count($solicitudes),
    'pendientes' => 0,
    'confirmados' => 0,
    'cancelados' => 0
];

foreach ($solicitudes as $solicitud) {
    $estado = $solicitud['estado'];
    $tipo = $solicitud['tipo_solicitud'];

    // Para preinscripciones, considerar respondida si tiene fecha_revision
    $es_respondida_preinscripcion = ($tipo === 'preinscripcion' && !empty($solicitud['fecha_revision']));

    if ($estado === 'pendiente' && !$es_respondida_preinscripcion) {
        $stats['pendientes']++;
    } elseif (($tipo === 'agendamiento' && in_array($estado, ['confirmado', 'aprobada', 'aceptado_usuario', 'aceptada', 'aceptada_usuario'])) ||
              ($tipo === 'preinscripcion' && (in_array($estado, ['aprobada', 'confirmada', 'aceptada', 'aceptada_usuario']) || $es_respondida_preinscripcion))) {
        $stats['confirmados']++;
    } elseif (in_array($estado, ['cancelado', 'rechazada', 'rechazado_usuario', 'rechazada_usuario'])) {
        $stats['cancelados']++;
    }
}


// Obtener solicitudes de las últimas 24 horas para el límite (solo agendamientos)
// Evitar que un usuario nuevo herede límites de otros: mismo criterio de usuario_id/email.
// IMPORTANTE: Usar LOWER() para comparación case-insensitive
$sql24h = "SELECT COUNT(*) as total_24h 
           FROM agendamientos 
           WHERE (usuario_id = ? OR (usuario_id IS NULL AND LOWER(email_acudiente) = LOWER(?))) 
           AND fecha_solicitud >= DATE_SUB(NOW(), INTERVAL 24 HOUR)";
$stats24h = getRow($sql24h, [$user['id'], $user['email']]);

// Calcular cuándo se podrá hacer el próximo agendamiento
$puedeHacerAgendamiento = $stats24h['total_24h'] < 2;
$agendamientosRestantes = 2 - $stats24h['total_24h'];

if (!$puedeHacerAgendamiento) {
    $sqlNext = "SELECT fecha_solicitud 
                FROM agendamientos 
                WHERE (usuario_id = ? OR (usuario_id IS NULL AND LOWER(email_acudiente) = LOWER(?))) 
                ORDER BY fecha_solicitud DESC 
                LIMIT 1";
    $lastAgendamiento = getRow($sqlNext, [$user['id'], $user['email']]);
    
    if ($lastAgendamiento) {
        $nextAvailable = date('Y-m-d H:i:s', strtotime($lastAgendamiento['fecha_solicitud']) + 86400); // 24 horas
        $timeRemaining = strtotime($nextAvailable) - time();
        $hoursRemaining = floor($timeRemaining / 3600);
        $minutesRemaining = floor(($timeRemaining % 3600) / 60);
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi Panel - Sistema de Matrículas</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/chatbot.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="icon" href="matricula.ico" type="image/x-icon">
    <style>
        .dashboard-container { min-height: 100vh; background: #f7fafc; }
        .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 1rem 0; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        .header-content { max-width: 1200px; margin: 0 auto; padding: 0 1rem; display: flex; justify-content: space-between; align-items: center; }
        .header h1 { font-size: 1.5rem; margin: 0; }
        .user-info { display: flex; align-items: center; gap: 1rem; }
        .user-avatar { width: 40px; height: 40px; background: rgba(255,255,255,0.2); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 1.2rem; }
        .logout-btn { background: rgba(255,255,255,0.2); color: white; border: none; padding: 0.5rem 1rem; border-radius: 0.5rem; cursor: pointer; text-decoration: none; transition: background 0.3s ease; }
        .logout-btn:hover { background: rgba(255,255,255,0.3); }
        .main-content { max-width: 1200px; margin: 0 auto; padding: 2rem 1rem; }
        .actions-section { background: white; padding: 2rem; border-radius: 1rem; box-shadow: 0 2px 4px rgba(0,0,0,0.1); margin-bottom: 2rem; }
        .actions-section h3 { color: #2d3748; margin-bottom: 1.5rem; }
        .actions-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; }
        .action-btn { display: flex; align-items: center; gap: 0.75rem; padding: 1rem; background: #f7fafc; border: 2px solid #e2e8f0; border-radius: 0.75rem; text-decoration: none; color: #2d3748; transition: all 0.3s ease; cursor:pointer; }
        .action-btn:hover { background: #667eea; color: white; border-color: #667eea; transform: translateY(-2px); }
        .action-btn i { font-size: 1.2rem; }
        .section-panel { display: none; background: white; padding: 2rem; border-radius: 1rem; box-shadow: 0 2px 4px rgba(0,0,0,0.1); margin-bottom: 2rem; }
        .section-panel.active { display: block; }
        .volver-btn { background: #718096; color: white; border: none; border-radius: 0.5rem; padding: 0.5rem 1.2rem; margin-bottom: 1rem; cursor: pointer; }
        .volver-btn i { margin-right: 0.5rem; }
        /* ...otros estilos existentes... */
        .btn-perfil-header:hover {
            background: #2563eb;
            color: #fff;
            border-color: #2563eb;
        }

        /* Estilos para notificaciones */
        .notificacion-card {
            transition: all 0.3s ease;
        }

        .notificacion-no-leida {
            background: linear-gradient(90deg, rgba(245, 158, 11, 0.05) 0%, rgba(255, 255, 255, 1) 20px);
        }

        .notificacion-no-leida:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }

        .notificacion-leida {
            background: #f9fafb;
        }

        /* Estilos para la sección de solicitudes */
        .solicitudes-content h2 {
            color: #2d3748;
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .solicitudes-content .section-description {
            color: #718096;
            margin-bottom: 2rem;
            font-size: 0.95rem;
        }

        .solicitudes-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }

        .solicitudes-stats .stat-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 1.5rem;
            border-radius: 0.75rem;
            text-align: center;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .solicitudes-stats .stat-number {
            font-size: 2rem;
            font-weight: bold;
            margin-bottom: 0.5rem;
        }

        .solicitudes-stats .stat-label {
            font-size: 0.9rem;
            opacity: 0.9;
        }

        .solicitudes-list {
            display: grid;
            gap: 1rem;
        }

        .solicitud-card {
            background: white;
            border: 1px solid #e2e8f0;
            border-radius: 0.75rem;
            padding: 1.5rem;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
            transition: all 0.3s ease;
        }

        .solicitud-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            border-color: #667eea;
        }

        .solicitud-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 1rem;
        }

        .solicitud-title {
            display: flex;
            align-items: center;
            font-weight: 600;
            color: #2d3748;
            font-size: 1.1rem;
        }

        .solicitud-status .status-badge {
            font-size: 0.75rem;
            font-weight: 600;
        }

        .solicitud-info {
            margin-bottom: 1rem;
        }

        .solicitud-detail {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 0.5rem;
            color: #718096;
            font-size: 0.9rem;
        }

        .solicitud-detail i {
            color: #667eea;
            width: 16px;
        }

        .solicitud-actions {
            border-top: 1px solid #e2e8f0;
            padding-top: 1rem;
        }

        .action-buttons {
            display: flex;
            gap: 0.5rem;
            margin-bottom: 0.5rem;
            flex-wrap: wrap;
        }

        .action-btn {
            padding: 0.5rem 1rem;
            border: none;
            border-radius: 0.5rem;
            font-size: 0.85rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 0.25rem;
            text-decoration: none;
        }

        .accept-btn {
            background: #16a34a;
            color: white;
        }

        .accept-btn:hover {
            background: #15803d;
            transform: translateY(-1px);
        }

        .reject-btn {
            background: #dc2626;
            color: white;
        }

        .reject-btn:hover {
            background: #b91c1c;
            transform: translateY(-1px);
        }

        .click-hint {
            color: #667eea;
            font-size: 0.85rem;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 0.25rem;
        }

        .empty-state {
            text-align: center;
            padding: 3rem;
            color: #718096;
        }

        .empty-state h3 {
            color: #2d3748;
            margin-bottom: 0.5rem;
        }

        .empty-state .action-btn {
            background: #667eea;
            color: white;
            border: none;
            margin: 0 auto;
        }

        @keyframes slideInRight {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }

        @keyframes slideOutRight {
            from { transform: translateX(0); opacity: 1; }
            to { transform: translateX(100%); opacity: 0; }
        }

        .notificacion-toast {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .notificacion-card {
            transition: all 0.2s ease;
        }

        .notificacion-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }

        .notificaciones-stats {
            animation: fadeIn 0.5s ease-in;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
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

    <div class="dashboard-container">
        <header class="header">
            <div class="header-content">
                <h1>
                    <i class="fas fa-user-graduate"></i>
                    Bienvenido usuario 
                </h1>
                <div class="user-info">
                    <div class="user-avatar">
                        <i class="fas fa-user"></i>
                    </div>
                    <div>
                        <div><?php echo htmlspecialchars($user['nombre']); ?></div>
                        <small><?php echo htmlspecialchars($user['email']); ?></small>
                    </div>
                    <!-- Botón de Notificaciones -->
                    <button id="btn-notificaciones" class="btn-action btn-notificaciones-header" title="Ver notificaciones" style="background:transparent;color:#f59e0b;padding:0.4rem 0.7rem;border-radius:50%;margin-left:0.7rem;display:flex;align-items:center;justify-content:center;border:2px solid #f59e0b;transition:background 0.2s, color 0.2s, border 0.2s;font-size:1.2rem;position:relative;box-shadow:none;">
                        <i class="fas fa-bell"></i>
                        <span id="notificaciones-badge" class="notificaciones-badge" style="display:none;position:absolute;top:-8px;right:-8px;background:#dc2626;color:white;border-radius:50%;width:20px;height:20px;font-size:0.7rem;display:flex;align-items:center;justify-content:center;font-weight:bold;">0</span>
                    </button>
                    <button id="btn-ir-perfil" class="btn-action btn-perfil-header" title="Editar perfil" style="background:transparent;color:#2563eb;padding:0.4rem 0.7rem;border-radius:50%;margin-left:0.7rem;display:flex;align-items:center;justify-content:center;border:2px solid #2563eb;transition:background 0.2s, color 0.2s, border 0.2s;font-size:1.2rem;box-shadow:none;">
                        <i class="fas fa-user-edit"></i>
                    </button>
                    <a href="logout.php" class="logout-btn">
                        <i class="fas fa-sign-out-alt"></i>
                        Cerrar Sesión
                    </a>
                </div>
            </div>
        </header>

        <main class="main-content">
            <section class="actions-section">
                <h3>Acciones Rápidas</h3>
                <div class="actions-grid">
                    <button class="action-btn" data-section="inicio">
                        <i class="fas fa-home"></i>
                        <span>Inicio</span>
                    </button>
                    <button class="action-btn" data-section="solicitudes">
                        <i class="fas fa-clipboard-list"></i>
                        <span>Mis Solicitudes</span>
                    </button>
                    <button class="action-btn" data-section="notificaciones">
                        <i class="fas fa-bell"></i>
                        <span>Notificaciones</span>
                    </button>
                    <button class="action-btn" data-section="colegios">
                        <i class="fas fa-school"></i>
                        <span>Ver Colegios</span>
                    </button>
                    <!-- Botón de cupos eliminado - los usuarios logueados no necesitan consultar cupos -->
                    <button class="action-btn" data-section="agendamiento">
                        <i class="fas fa-calendar-plus"></i>
                        <span>Nuevo Agendamiento</span>
                    </button>
                    <button class="action-btn" data-section="chatbot">
                        <i class="fas fa-comments"></i>
                        <span>Chat de Ayuda</span>
                    </button>
                    <button class="action-btn" data-section="perfil">
                        <i class="fas fa-user"></i>
                        <span>Mi Perfil</span>
                    </button>
                </div>
            </section>

            <!-- Sección de bienvenida/estadísticas -->
            <section id="section-inicio" class="section-panel active">
                <?php include 'dashboard_visitante_inicio.php'; ?>
            </section>

            <!-- Sección de mis solicitudes -->
            <section id="section-solicitudes" class="section-panel">
                <button class="volver-btn" data-section="inicio"><i class="fas fa-arrow-left"></i>Volver</button>
                <div class="solicitudes-content">
                    <h2><i class="fas fa-clipboard-list"></i> Mis Solicitudes</h2>
                    <p class="section-description">Aquí puedes ver todas tus solicitudes de agendamiento y preinscripción, su estado actual y acceder a los detalles.</p>

                    <?php if (empty($solicitudes)): ?>
                        <div class="empty-state">
                            <i class="fas fa-clipboard-list fa-3x" style="color: #cbd5e1; margin-bottom: 1rem;"></i>
                            <h3>No tienes solicitudes aún</h3>
                            <p>Cuando realices agendamientos o preinscripciones, aparecerán aquí.</p>
                            <button class="action-btn" data-section="agendamiento" style="margin-top: 1rem;">
                                <i class="fas fa-calendar-plus"></i> Hacer mi primer agendamiento
                            </button>
                        </div>
                    <?php else: ?>
                        <div class="solicitudes-stats">
                            <div class="stat-card">
                                <div class="stat-number"><?php echo count($solicitudes); ?></div>
                                <div class="stat-label">Total Solicitudes</div>
                            </div>
                            <div class="stat-card">
                                <div class="stat-number"><?php echo $stats['pendientes'] ?? 0; ?></div>
                                <div class="stat-label">Pendientes</div>
                            </div>
                            <div class="stat-card">
                                <div class="stat-number"><?php echo $stats['confirmados'] ?? 0; ?></div>
                                <div class="stat-label">Confirmadas</div>
                            </div>
                            <div class="stat-card">
                                <div class="stat-number"><?php echo $stats['cancelados'] ?? 0; ?></div>
                                <div class="stat-label">Canceladas</div>
                            </div>
                        </div>

                        <div class="solicitudes-list">
                            <?php foreach ($solicitudes as $solicitud): ?>
                            <?php
                            // Debug: mostrar que estamos procesando solicitudes
                            // echo "<!-- Procesando solicitud: {$solicitud['id']} - {$solicitud['tipo_solicitud']} - {$solicitud['estado']} -->";
                            ?>
                                <?php
                                // Determinar colores y iconos según estado y tipo
                                $config = [];
                                if ($solicitud['tipo_solicitud'] === 'agendamiento') {
                                    switch ($solicitud['estado']) {
                                        case 'pendiente':
                                            if (!empty($solicitud['fecha_visita']) && !empty($solicitud['hora_visita'])) {
                                                $config = ['color' => '#16a34a', 'icono' => 'fas fa-calendar-check', 'badge' => 'Citada para Visita'];
                                            } else {
                                                $config = ['color' => '#f59e0b', 'icono' => 'fas fa-clock', 'badge' => 'Pendiente'];
                                            }
                                            break;
                                        case 'aprobada':
                                        case 'confirmado':
                                            $config = ['color' => '#16a34a', 'icono' => 'fas fa-check-circle', 'badge' => 'Confirmado'];
                                            break;
                                        case 'rechazada':
                                        case 'cancelado':
                                            $config = ['color' => '#dc2626', 'icono' => 'fas fa-times-circle', 'badge' => 'Cancelado'];
                                            break;
                                        case 'aceptado_usuario':
                                            $config = ['color' => '#16a34a', 'icono' => 'fas fa-thumbs-up', 'badge' => 'Asistencia Confirmada'];
                                            break;
                                        case 'rechazado_usuario':
                                            $config = ['color' => '#dc2626', 'icono' => 'fas fa-times-circle', 'badge' => 'Rechazado'];
                                            break;
                                        default:
                                            $config = ['color' => '#6b7280', 'icono' => 'fas fa-question-circle', 'badge' => 'Estado: ' . htmlspecialchars($solicitud['estado'])];
                                    }
                                } else { // preinscripcion
                                    // PRIMERO verificar si ha sido respondida (tiene fecha_revision)
                                    if (!empty($solicitud['fecha_revision'])) {
                                        // Ha sido respondida por el colegio
                                        switch ($solicitud['estado']) {
                                            case 'aprobada':
                                            case 'confirmada':
                                                if (!empty($solicitud['fecha_visita']) && !empty($solicitud['hora_visita'])) {
                                                    $config = ['color' => '#16a34a', 'icono' => 'fas fa-calendar-check', 'badge' => 'Citada para Visita'];
                                                } else {
                                                    $config = ['color' => '#16a34a', 'icono' => 'fas fa-check-circle', 'badge' => 'Aprobada'];
                                                }
                                                break;
                                            case 'rechazada':
                                            case 'cancelada':
                                                $config = ['color' => '#dc2626', 'icono' => 'fas fa-times-circle', 'badge' => 'Rechazada'];
                                                break;
                                            case 'pendiente':
                                                if (!empty($solicitud['fecha_visita']) && !empty($solicitud['hora_visita'])) {
                                                    $config = ['color' => '#16a34a', 'icono' => 'fas fa-calendar-check', 'badge' => 'Citada para Visita'];
                                                } else {
                                                    $config = ['color' => '#f59e0b', 'icono' => 'fas fa-clock', 'badge' => 'Pendiente'];
                                                }
                                                break;
                                            default:
                                                // Si tiene fecha_revision pero estado desconocido, mostrar como respondida
                                                $config = ['color' => '#16a34a', 'icono' => 'fas fa-check-circle', 'badge' => 'Respondida'];
                                        }
                                    } else {
                                        // No ha sido respondida aún
                                        $config = ['color' => '#f59e0b', 'icono' => 'fas fa-clock', 'badge' => 'Pendiente de Respuesta'];
                                    }
                                    break;
                                }

                                // Determinar si puede tomar acciones
                                // Solo permitir acciones en estados confirmados/aprobados
                                if ($solicitud['tipo_solicitud'] === 'agendamiento') {
                                    $puede_aceptar = in_array($solicitud['estado'], ['confirmado', 'aprobada']);
                                    $puede_rechazar = in_array($solicitud['estado'], ['confirmado', 'aprobada']);
                                } else {
                                    // Para preinscripciones: solo permitir acciones si NO ha sido respondida aún por el colegio
                                    $preinscripcion_respondida = !empty($solicitud['fecha_revision']);
                                    $puede_aceptar = !$preinscripcion_respondida && in_array($solicitud['estado'], ['aprobada']);
                                    $puede_rechazar = !$preinscripcion_respondida && in_array($solicitud['estado'], ['aprobada']);
                                }

                                // URL de detalles
                                $url_detalles = $solicitud['tipo_solicitud'] === 'agendamiento' ?
                                    "ver_agendamiento.php?id={$solicitud['id']}" :
                                    "ver_preinscripcion.php?id={$solicitud['id']}";
                                ?>
                                <div class="solicitud-card" onclick="window.location.href='<?php echo $url_detalles; ?>'" style="cursor: pointer;">
                                    <div class="solicitud-header">
                                        <div class="solicitud-title">
                                            <i class="<?php echo $config['icono']; ?>" style="color: <?php echo $config['color']; ?>; margin-right: 0.5rem;"></i>
                                            <span><?php echo ucfirst($solicitud['tipo_solicitud']); ?> - <?php echo htmlspecialchars($solicitud['nombre_estudiante']); ?></span>
                                        </div>
                                        <div class="solicitud-status">
                                            <span class="status-badge" style="background: <?php echo $config['color']; ?>; color: white; padding: 0.25rem 0.5rem; border-radius: 0.25rem; font-size: 0.75rem; font-weight: 600;">
                                                <?php echo $config['badge']; ?>
                                            </span>
                                        </div>
                                    </div>

                                    <div class="solicitud-info">
                                        <div class="solicitud-detail">
                                            <i class="fas fa-school"></i>
                                            <span><?php echo htmlspecialchars($solicitud['colegio_nombre']); ?></span>
                                        </div>
                                        <div class="solicitud-detail">
                                            <i class="fas fa-calendar"></i>
                                            <span><?php echo date('d/m/Y', strtotime($solicitud['fecha_solicitud'])); ?></span>
                                        </div>
                                        <div class="solicitud-detail">
                                            <i class="fas fa-id-card"></i>
                                            <span><?php echo htmlspecialchars($solicitud['documento_estudiante']); ?></span>
                                        </div>
                                        <div class="solicitud-detail">
                                            <i class="fas fa-graduation-cap"></i>
                                            <span>Grado: <?php echo htmlspecialchars($solicitud['grado']); ?></span>
                                        </div>
                                        <?php if ($solicitud['tipo_solicitud'] === 'agendamiento' && $solicitud['fecha_visita']): ?>
                                        <div class="solicitud-detail">
                                            <i class="fas fa-clock"></i>
                                            <span>Cita: <?php echo date('d/m/Y H:i', strtotime($solicitud['fecha_visita'] . ' ' . $solicitud['hora_visita'])); ?></span>
                                        </div>
                                        <?php endif; ?>
                                        <?php if ($solicitud['tipo_solicitud'] === 'preinscripcion' && !empty($solicitud['fecha_revision'])): ?>
                                        <div class="solicitud-detail">
                                            <i class="fas fa-calendar-check"></i>
                                            <span>Respondida el: <?php echo date('d/m/Y', strtotime($solicitud['fecha_revision'])); ?></span>
                                        </div>
                                        <?php if ($solicitud['fecha_visita'] && $solicitud['hora_visita']): ?>
                                        <div class="solicitud-detail">
                                            <i class="fas fa-clock"></i>
                                            <span>Cita programada: <?php echo date('d/m/Y H:i', strtotime($solicitud['fecha_visita'] . ' ' . $solicitud['hora_visita'])); ?></span>
                                        </div>
                                        <?php endif; ?>
                                        <?php endif; ?>
                                        <?php if ($solicitud['tipo_solicitud'] === 'preinscripcion' && !empty($solicitud['observaciones'])): ?>
                                        <div class="solicitud-detail">
                                            <i class="fas fa-comment"></i>
                                            <span><?php echo htmlspecialchars(substr($solicitud['observaciones'], 0, 50)) . (strlen($solicitud['observaciones']) > 50 ? '...' : ''); ?></span>
                                        </div>
                                        <?php endif; ?>
                                    </div>

                                    <div class="solicitud-actions">
                                        <div class="action-buttons">
                                            <?php if ($puede_aceptar): ?>
                                            <button class="action-btn accept-btn" onclick="event.stopPropagation(); tomarAccion('<?php echo $solicitud['tipo_solicitud']; ?>', <?php echo $solicitud['id']; ?>, 'aceptar', this.closest('.solicitud-card'))">
                                                <i class="fas fa-check"></i> Aceptar
                                            </button>
                                            <?php endif; ?>
                                            <?php if ($puede_rechazar): ?>
                                            <button class="action-btn reject-btn" onclick="event.stopPropagation(); tomarAccion('<?php echo $solicitud['tipo_solicitud']; ?>', <?php echo $solicitud['id']; ?>, 'rechazar', this.closest('.solicitud-card'))">
                                                <i class="fas fa-times"></i> Rechazar
                                            </button>
                                            <?php endif; ?>
                                        </div>
                                        <span class="click-hint">
                                            <i class="fas fa-mouse-pointer"></i>
                                            Haz clic en la tarjeta para ver detalles completos
                                        </span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </section>

            <!-- Sección de colegios -->
            <section id="section-colegios" class="section-panel">
                <button class="volver-btn" data-section="inicio"><i class="fas fa-arrow-left"></i>Volver</button>
                <?php include 'dashboard_visitante_colegios.php'; ?>
            </section>

            <!-- Sección de cupos eliminada - los usuarios logueados no necesitan consultar cupos -->

            <!-- Sección de agendamiento -->
            <section id="section-agendamiento" class="section-panel">
                <button class="volver-btn" data-section="inicio"><i class="fas fa-arrow-left"></i>Volver</button>
                <?php include 'dashboard_visitante_agendamiento.php'; ?>
            </section>

            <!-- Sección de chatbot eliminada de aquí para ser widget flotante -->

            <!-- Sección de perfil de usuario -->
            <section id="section-perfil" class="section-panel">
                <button class="volver-btn" data-section="inicio"><i class="fas fa-arrow-left"></i>Volver</button>
                <?php include 'dashboard_visitante_perfil.php'; ?>
            </section>

            <!-- Sección de notificaciones -->
            <section id="section-notificaciones" class="section-panel">
                <button class="volver-btn" data-section="inicio"><i class="fas fa-arrow-left"></i>Volver</button>
                <div id="notificaciones-content">
                    <h2><i class="fas fa-bell"></i> Notificaciones</h2>
                    <div id="notificaciones-loading" style="text-align: center; padding: 2rem;">
                        <i class="fas fa-spinner fa-spin"></i> Cargando notificaciones...
                    </div>
                    <div id="notificaciones-container" style="display: none;">
                    <div id="notificaciones-stats" style="display: flex; gap: 1rem; margin-bottom: 1.5rem; flex-wrap: wrap; align-items: center; justify-content: space-between;">
                            <div class="stat-card" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 1rem; border-radius: 0.75rem; flex: 1; min-width: 150px; text-align: center;">
                                <div style="font-size: 2rem; font-weight: bold;" id="total-notificaciones">0</div>
                                <div>Total</div>
                            </div>
                            <div class="stat-card" style="background: linear-gradient(135deg, #16a34a 0%, #15803d 100%); color: white; padding: 1rem; border-radius: 0.75rem; flex: 1; min-width: 150px; text-align: center;">
                                <div style="font-size: 2rem; font-weight: bold;" id="confirmados-count">0</div>
                                <div>Confirmados</div>
                            </div>
                            <div class="stat-card" style="background: linear-gradient(135deg, #dc2626 0%, #b91c1c 100%); color: white; padding: 1rem; border-radius: 0.75rem; flex: 1; min-width: 150px; text-align: center;">
                                <div style="font-size: 2rem; font-weight: bold;" id="cancelados-count">0</div>
                                <div>Cancelados</div>
                            </div>
                            <div style="display:flex; align-items:center; gap:0.5rem; margin-left:auto;">
                                <button id="btn-marcar-todas-leidas" style="background:#e5e7eb;color:#374151;border:none;padding:0.5rem 0.9rem;border-radius:0.5rem;font-size:0.75rem;font-weight:600;cursor:pointer;display:flex;align-items:center;gap:0.35rem;">
                                    <i class="fas fa-eye-slash"></i> Marcar todas como leídas
                                </button>
                                <button id="btn-limpiar-notificaciones" style="background:#ef4444;color:#fff;border:none;padding:0.5rem 0.9rem;border-radius:0.5rem;font-size:0.75rem;font-weight:600;cursor:pointer;display:flex;align-items:center;gap:0.35rem;">
                                    <i class="fas fa-trash-alt"></i> Limpiar lista
                                </button>
                            </div>
                        </div>
                        <div id="notificaciones-list">
                            <div style="text-align: center; padding: 2rem; color: #6b7280;">
                                <i class="fas fa-inbox fa-3x" style="margin-bottom: 1rem; opacity: 0.5;"></i>
                                <p>No hay notificaciones recientes</p>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </main>
    </div>

    <script>
    console.log('Dashboard JavaScript loading...');

    // Navegación interna de secciones
    document.querySelectorAll('.action-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const section = this.getAttribute('data-section');
            
            // Si es el chatbot, abrir el widget y no cambiar de sección
            if (section === 'chatbot') {
                if (window.eduBot) {
                    window.eduBot.open();
                }
                return;
            }

            document.querySelectorAll('.section-panel').forEach(sec => sec.classList.remove('active'));
            document.getElementById('section-' + section).classList.add('active');
            // Si es la sección de agendamiento, actualizar grados
            if (section === 'agendamiento' && typeof actualizarGradosAgendamiento === 'function') {
                actualizarGradosAgendamiento();
            }
        });
    });
    document.querySelectorAll('.volver-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const section = this.getAttribute('data-section');
            document.querySelectorAll('.section-panel').forEach(sec => sec.classList.remove('active'));
            document.getElementById('section-' + section).classList.add('active');
        });
    });

    // Ocultar loader global cuando la página termine de cargar
    window.addEventListener('load', function() {
        const loader = document.getElementById('global-loader');
        if (loader) {
            setTimeout(() => {
                loader.classList.add('hide');
            }, 500);
        }
    });

    // También ocultar el loader si el DOM ya está listo
    document.addEventListener('DOMContentLoaded', function() {
        const loader = document.getElementById('global-loader');
        if (loader) {
            setTimeout(() => {
                loader.classList.add('hide');
            }, 500);
        }
    });

    document.getElementById('btn-ir-perfil').addEventListener('click', function() {
        document.querySelectorAll('.section-panel').forEach(sec => sec.classList.remove('active'));
        document.getElementById('section-perfil').classList.add('active');
    });

    // Sistema de Notificaciones Mejorado
    let notificacionesData = [];
    let notificacionesInterval;
    let notificacionesCargadas = false;

    // Función para cargar notificaciones
    async function cargarNotificaciones(forzar = false) {
        // Evitar múltiples cargas simultáneas
        if (!forzar && notificacionesCargadas) {
            return;
        }

        try {
            console.log('Cargando notificaciones...');
            const response = await fetch('api/notificaciones.php', {
                method: 'GET',
                headers: {
                    'Content-Type': 'application/json',
                    'Cache-Control': 'no-cache'
                }
            });

            if (!response.ok) {
                throw new Error(`HTTP ${response.status}: ${response.statusText}`);
            }

            const data = await response.json();
            console.log('Notificaciones cargadas:', data);

            if (data.success) {
                notificacionesData = data.notificaciones || [];
                actualizarBadgeNotificaciones(data.estadisticas);
                mostrarNotificaciones(data.notificaciones || [], data.estadisticas);
                notificacionesCargadas = true;

                // Mostrar mensaje si hay notificaciones nuevas
                if (data.estadisticas && data.estadisticas.no_leidos > 0) {
                    mostrarNotificacionToast(`Tienes ${data.estadisticas.no_leidos} notificación(es) nueva(s)`, 'info');
                }
            } else {
                console.error('Error en respuesta de API:', data.message);
                mostrarNotificaciones([], {total: 0, confirmados: 0, cancelados: 0, no_leidos: 0});
            }
        } catch (error) {
            console.error('Error al cargar notificaciones:', error);
            mostrarErrorNotificaciones('Error al cargar notificaciones. Reintentando...');

            // Reintentar después de 5 segundos
            setTimeout(() => cargarNotificaciones(true), 5000);
        }
    }

    // Función para mostrar notificación toast
    function mostrarNotificacionToast(mensaje, tipo = 'info') {
        // Remover toasts existentes
        const toastsExistentes = document.querySelectorAll('.notificacion-toast');
        toastsExistentes.forEach(toast => toast.remove());

        // Crear nuevo toast
        const toast = document.createElement('div');
        toast.className = `notificacion-toast toast-${tipo}`;
        toast.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            background: ${tipo === 'success' ? '#16a34a' : tipo === 'error' ? '#dc2626' : tipo === 'info' ? '#3b82f6' : '#f59e0b'};
            color: white;
            padding: 1rem 1.5rem;
            border-radius: 0.5rem;
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
            z-index: 9999;
            font-weight: 500;
            max-width: 400px;
            animation: slideInRight 0.3s ease-out;
        `;

        toast.innerHTML = `
            <div style="display: flex; align-items: center; gap: 0.5rem;">
                <i class="fas ${tipo === 'success' ? 'fa-check-circle' : tipo === 'error' ? 'fa-exclamation-triangle' : tipo === 'info' ? 'fa-bell' : 'fa-exclamation-circle'}"></i>
                <span>${mensaje}</span>
            </div>
        `;

        document.body.appendChild(toast);

        // Auto-remover después de 5 segundos
        setTimeout(() => {
            toast.style.animation = 'slideOutRight 0.3s ease-in';
            setTimeout(() => toast.remove(), 300);
        }, 5000);
    }

    // Función para mostrar error en notificaciones
    function mostrarErrorNotificaciones(mensaje) {
        const container = document.getElementById('notificaciones-container');
        const loading = document.getElementById('notificaciones-loading');

        loading.style.display = 'none';
        container.style.display = 'block';
        container.innerHTML = `
            <div style="text-align: center; padding: 2rem; color: #6b7280;">
                <i class="fas fa-exclamation-triangle fa-3x" style="margin-bottom: 1rem; color: #f59e0b;"></i>
                <p>${mensaje}</p>
                <button onclick="cargarNotificaciones(true)" style="background: #3b82f6; color: white; border: none; padding: 0.5rem 1rem; border-radius: 0.25rem; cursor: pointer;">
                    <i class="fas fa-redo"></i> Reintentar
                </button>
            </div>
        `;
    }

    // Función para actualizar el badge de notificaciones
    function actualizarBadgeNotificaciones(estadisticas) {
        const badge = document.getElementById('notificaciones-badge');
        const totalNoLeidos = estadisticas.no_leidos;

        if (totalNoLeidos > 0) {
            badge.textContent = totalNoLeidos > 99 ? '99+' : totalNoLeidos;
            badge.style.display = 'flex';
        } else {
            badge.style.display = 'none';
        }
    }

    // Función para mostrar notificaciones
    function mostrarNotificaciones(notificaciones, estadisticas) {
        const container = document.getElementById('notificaciones-container');
        const loading = document.getElementById('notificaciones-loading');
        const list = document.getElementById('notificaciones-list');

        // Ocultar loading y mostrar container
        loading.style.display = 'none';
        container.style.display = 'block';

        // Actualizar estadísticas con animación
        if (estadisticas) {
            document.getElementById('total-notificaciones').textContent = estadisticas.total || 0;
            document.getElementById('confirmados-count').textContent = estadisticas.confirmados || 0;
            document.getElementById('cancelados-count').textContent = estadisticas.cancelados || 0;
        }

        if (!notificaciones || notificaciones.length === 0) {
            list.innerHTML = `
                <div style="text-align: center; padding: 2rem; color: #6b7280;">
                    <i class="fas fa-inbox fa-3x" style="margin-bottom: 1rem; opacity: 0.5;"></i>
                    <p>No hay notificaciones recientes</p>
                    <small>Las notificaciones aparecen aquí cuando las instituciones responden a tus agendamientos</small>
                </div>
            `;
            return;
        }

        // Crear lista de notificaciones
        let html = '';
        notificaciones.forEach((notif, index) => {
            try {
                const fecha = notif.fecha_revision ? new Date(notif.fecha_revision) : new Date();
                const tiempoTranscurrido = obtenerTiempoTranscurrido(notif.minutos_desde_revision || 0);

                let iconoEstado = '';
                let colorEstado = '';
                let badgeEstado = '';

                switch (notif.estado) {
                    case 'confirmado':
                    case 'aprobada':
                        iconoEstado = '✅';
                        colorEstado = '#16a34a';
                        badgeEstado = 'Confirmado';
                        break;
                    case 'cancelado':
                    case 'rechazada':
                        iconoEstado = '❌';
                        colorEstado = '#dc2626';
                        badgeEstado = 'Cancelado';
                        break;
                    default:
                        iconoEstado = '📝';
                        colorEstado = '#f59e0b';
                        badgeEstado = 'Actualizado';
                }

                // Determinar el texto de acción según el tipo y estado
                let textoAccion = '';
                if (notif.tipo_solicitud === 'agendamiento') {
                    if (notif.estado === 'confirmado' || notif.estado === 'aprobada') {
                        textoAccion = 'Haz clic para confirmar tu asistencia o ver detalles del agendamiento';
                    } else if (notif.estado === 'cancelado' || notif.estado === 'rechazada') {
                        textoAccion = 'Haz clic para ver detalles del agendamiento cancelado';
                    } else {
                        textoAccion = 'Haz clic para ver detalles del agendamiento';
                    }
                } else if (notif.tipo_solicitud === 'preinscripcion') {
                    if (notif.estado === 'aprobada') {
                        textoAccion = 'Haz clic para aceptar la preinscripción o ver detalles';
                    } else if (notif.estado === 'rechazada') {
                        textoAccion = 'Haz clic para ver detalles de la preinscripción rechazada';
                    } else {
                        textoAccion = 'Haz clic para ver detalles de la preinscripción';
                    }
                }

                const notifData = encodeURIComponent(JSON.stringify(notif));

                html += `
                    <div class="notificacion-card ${!notif.leido ? 'notificacion-no-leida' : 'notificacion-leida'}" data-tipo="${notif.tipo_solicitud}" data-id="${notif.id}" style="background: white; border: 1px solid #e2e8f0; border-radius: 0.75rem; padding: 1.5rem; margin-bottom: 1rem; box-shadow: 0 2px 4px rgba(0,0,0,0.05); ${!notif.leido ? 'border-left: 4px solid ' + colorEstado + '; cursor: pointer;' : 'cursor: pointer; opacity: 0.7;'}; animation: fadeIn 0.3s ease-in ${index * 0.1}s both; transition: all 0.2s ease;" onclick="handleClickNotificacion('${notif.tipo_solicitud}', ${notif.id}, this, '${notifData}')" onmouseover="this.style.transform='translateY(-2px)'; this.style.boxShadow='0 4px 8px rgba(0,0,0,0.1)';" onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 2px 4px rgba(0,0,0,0.05)';">
                        <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 0.5rem;">
                            <div style="display: flex; align-items: center; gap: 0.5rem;">
                                <div style="font-weight: 600; color: #1f2937; font-size: 1.1rem;">
                                    ${iconoEstado} ${notif.titulo || 'Notificación'}
                                </div>
                                <span style="background: ${colorEstado}; color: white; padding: 0.2rem 0.5rem; border-radius: 0.25rem; font-size: 0.7rem; font-weight: 600;">
                                    ${badgeEstado}
                                </span>
                                ${!notif.leido ? '<span style="background: #f59e0b; color: white; padding: 0.2rem 0.5rem; border-radius: 0.25rem; font-size: 0.7rem; font-weight: 600;">NUEVO</span>' : ''}
                            </div>
                            <div style="color: #6b7280; font-size: 0.8rem;">
                                ${tiempoTranscurrido}
                            </div>
                        </div>
                        <div style="color: #374151; margin-bottom: 0.5rem;">
                            ${notif.mensaje || 'Sin mensaje adicional'}
                        </div>
                        <div style="color: #6b7280; font-size: 0.9rem; margin-bottom: 0.5rem;">
                            <i class="fas fa-school"></i> ${notif.colegio || 'Institución'}
                        </div>
                        <div style="color: #667eea; font-size: 0.8rem; font-weight: 500; display: flex; align-items: center; gap: 0.25rem;">
                            <i class="fas fa-mouse-pointer"></i> ${textoAccion}
                        </div>
                    </div>
                `;
            } catch (error) {
                console.error('Error procesando notificación:', error, notif);
            }
        });

        list.innerHTML = html;
        // Guardar en variable global para gestionarlo desde los botones de acciones
        window.__notificacionesCache = notificaciones;
    }

    // Función para manejar acciones desde las tarjetas (aceptar/rechazar)
    window.tomarAccion = async function(tipo, id, accion, cardElement) {
        console.log('tomarAccion called:', tipo, id, accion);

        // Mostrar mensaje de confirmación
        const confirmar = confirm('¿Estás seguro de ' + accion + ' este ' + tipo + '?');
        if (!confirmar) return;

        // Mostrar loading en el botón
        const button = cardElement.querySelector('.action-buttons .action-btn.' + (accion === 'aceptar' ? 'accept' : 'reject') + '-btn');
        if (button) {
            button.disabled = true;
            button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Procesando...';
        }

        try {
            const data = new FormData();
            data.append('accion', accion);

            let url = '';
            if (tipo === 'agendamiento') {
                url = 'ver_agendamiento.php?id=' + id;
            } else if (tipo === 'preinscripcion') {
                url = 'ver_preinscripcion.php?id=' + id;
            } else {
                throw new Error('Tipo no válido');
            }

            if (accion === 'rechazar') {
                const razon = prompt('Por favor, indica la razón del rechazo:');
                if (!razon || razon.trim() === '') {
                    if (button) {
                        button.disabled = false;
                        button.innerHTML = '<i class="fas fa-times"></i> Rechazar';
                    }
                    return;
                }
                data.append('razon_rechazo', razon.trim());
            }

            const response = await fetch(url, {
                method: 'POST',
                body: data
            });

            if (response.ok) {
                mostrarNotificacionToast(accion + ' ' + tipo + ' exitosamente', 'success');
                setTimeout(function() {
                    window.location.reload();
                }, 1500);
            } else {
                throw new Error('Error del servidor');
            }

        } catch (error) {
            console.error('Error:', error);
            mostrarNotificacionToast('Error: ' + error.message, 'error');

            if (button) {
                button.disabled = false;
                button.innerHTML = (accion === 'aceptar' ? '<i class="fas fa-check"></i> Aceptar' : '<i class="fas fa-times"></i> Rechazar');
            }
        }
    }

    // Event listener para el botón de notificaciones
    document.getElementById('btn-notificaciones').addEventListener('click', function() {
        document.querySelectorAll('.section-panel').forEach(sec => sec.classList.remove('active'));
        document.getElementById('section-notificaciones').classList.add('active');

        // Forzar recarga de notificaciones al abrir el panel
        cargarNotificaciones(true);
    });

    // Función para verificar conexión a internet
    function checkOnline() {
        return navigator.onLine;
    }

    // Cargar notificaciones al cargar la página
    document.addEventListener('DOMContentLoaded', function() {
        console.log('Dashboard cargado, inicializando notificaciones...');

        // Verificar conexión antes de cargar
        if (checkOnline()) {
            cargarNotificaciones();
        } else {
            console.warn('Sin conexión a internet, esperando...');
            mostrarErrorNotificaciones('Sin conexión a internet. Las notificaciones se cargarán cuando se restablezca la conexión.');
        }

        // Actualizar notificaciones cada 30 segundos si hay conexión
        notificacionesInterval = setInterval(() => {
            if (checkOnline()) {
                cargarNotificaciones();
            }
        }, 30000);

        // Escuchar cambios en el estado de conexión
        window.addEventListener('online', function() {
            console.log('Conexión restablecida, cargando notificaciones...');
            mostrarNotificacionToast('Conexión restablecida', 'info');
            cargarNotificaciones(true);
        });

        window.addEventListener('offline', function() {
            console.warn('Conexión perdida');
            mostrarNotificacionToast('Conexión perdida', 'error');
        });
    });

    // Limpiar intervalo cuando se cierra la página
    window.addEventListener('beforeunload', function() {
        if (notificacionesInterval) {
            clearInterval(notificacionesInterval);
        }
    });

    // Manejar clic en notificación: redirigir a página de detalles + marcar como leída
    window.handleClickNotificacion = function(tipo, id, element, notifData) {
        try {
            // Marcar como leída primero
            marcarNotificacionLeida(tipo, id, element);

            // Redirigir a la página correspondiente
            if (tipo === 'agendamiento') {
                window.location.href = `ver_agendamiento.php?id=${id}`;
            } else if (tipo === 'preinscripcion') {
                window.location.href = `ver_preinscripcion.php?id=${id}`;
            } else {
                // Fallback: mostrar modal si no es un tipo reconocido
                if (notifData) {
                    const notif = JSON.parse(decodeURIComponent(notifData));
                    mostrarDetalleNotificacion(notif);
                }
            }
        } catch (e) {
            console.error('Error procesando clic en notificación', e);
            // Fallback: mostrar modal
            if (notifData) {
                try {
                    const notif = JSON.parse(decodeURIComponent(notifData));
                    mostrarDetalleNotificacion(notif);
                } catch (e2) {
                    console.error('Error mostrando modal de fallback', e2);
                }
            }
        }
    }

    function mostrarDetalleNotificacion(notif) {
        const modalId = 'detalle-notificacion-modal';
        let modal = document.getElementById(modalId);

        if (!modal) {
            modal = document.createElement('div');
            modal.id = modalId;
            modal.style.position = 'fixed';
            modal.style.inset = '0';
            modal.style.background = 'rgba(15,23,42,0.6)';
            modal.style.display = 'flex';
            modal.style.alignItems = 'center';
            modal.style.justifyContent = 'center';
            modal.style.zIndex = '9999';

            modal.innerHTML = `
                <div style="background:#fff;border-radius:1rem;max-width:520px;width:95%;box-shadow:0 20px 25px -5px rgba(0,0,0,0.2),0 10px 10px -5px rgba(0,0,0,0.2);overflow:hidden;">
                    <div style="padding:1rem 1.5rem;border-bottom:1px solid #e5e7eb;display:flex;justify-content:space-between;align-items:center;background:#f9fafb;">
                        <div style="font-weight:700;color:#111827;display:flex;align-items:center;gap:.5rem;">
                            <i class="fas fa-bell"></i>
                            <span>Detalle de la notificación</span>
                        </div>
                        <button type="button" id="cerrar-detalle-notificacion" style="border:none;background:transparent;color:#6b7280;cursor:pointer;">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                    <div id="detalle-notificacion-body" style="padding:1.25rem 1.5rem;max-height:70vh;overflow:auto;"></div>
                </div>
            `;

            document.body.appendChild(modal);

            modal.addEventListener('click', (e) => {
                if (e.target === modal) modal.style.display = 'none';
            });
            modal.querySelector('#cerrar-detalle-notificacion').addEventListener('click', () => {
                modal.style.display = 'none';
            });
        }

        const body = modal.querySelector('#detalle-notificacion-body');
        const estado = notif.estado || 'pendiente';
        const esConfirmado = estado === 'confirmado' || estado === 'aprobada';
        const esCancelado = estado === 'cancelado' || estado === 'rechazada';

        body.innerHTML = `
            <div style="margin-bottom:1rem;">
                <div style="font-size:.8rem;color:#6b7280;margin-bottom:.25rem;">Colegio</div>
                <div style="font-weight:600;color:#111827;"><i class="fas fa-school"></i> ${notif.colegio || 'Institución educativa'}</div>
            </div>
            <div style="margin-bottom:1rem;display:flex;gap:1rem;flex-wrap:wrap;">
                <div style="flex:1;min-width:140px;">
                    <div style="font-size:.8rem;color:#6b7280;margin-bottom:.25rem;">Tipo de solicitud</div>
                    <div style="font-weight:500;color:#111827;text-transform:capitalize;">${notif.tipo_solicitud || 'agendamiento'}</div>
                </div>
                <div style="flex:1;min-width:140px;">
                    <div style="font-size:.8rem;color:#6b7280;margin-bottom:.25rem;">Estado</div>
                    <div style="font-weight:600;color:${esConfirmado ? '#16a34a' : esCancelado ? '#dc2626' : '#f59e0b'};">
                        ${esConfirmado ? 'Confirmado' : esCancelado ? 'Cancelado' : 'Actualizado'}
                    </div>
                </div>
            </div>
            <div style="margin-bottom:1rem;">
                <div style="font-size:.8rem;color:#6b7280;margin-bottom:.25rem;">Mensaje de la institución</div>
                <div style="font-size:.95rem;color:#111827;line-height:1.5;">
                    ${notif.mensaje || 'La institución actualizó tu solicitud. Revisa los detalles de tu agendamiento en la sección de inicio.'}
                </div>
            </div>
            <div style="display:flex;gap:1rem;flex-wrap:wrap;margin-top:1rem;font-size:.8rem;color:#6b7280;">
                <div><i class="fas fa-bell"></i> Notificación creada: ${notif.fecha_revision || 'Reciente'}</div>
                <div><i class="fas fa-clock"></i> ${obtenerTiempoTranscurrido(notif.minutos_desde_revision || 0)}</div>
            </div>
        `;

        modal.style.display = 'flex';
    }

    // Función para marcar notificación como leída
    async function marcarNotificacionLeida(tipo, id, element) {
        if (!tipo || !id) return;

        // Visualmente marcar como leída
        if (element) {
            element.classList.remove('notificacion-no-leida');
            element.classList.add('notificacion-leida');
            element.style.borderLeft = '1px solid #e2e8f0';
            element.style.cursor = 'default';
            element.style.opacity = '0.7';
            
            // Remover etiqueta NUEVO si existe
            const badge = element.querySelector('span[style*="background: #f59e0b"]');
            if (badge) badge.remove();
        }

        try {
            const response = await fetch('api/notificaciones.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    tipo: tipo,
                    registro_id: id
                })
            });

            const data = await response.json();
            
            if (data.success) {
                // Actualizar contador global
                const badge = document.getElementById('notificaciones-badge');
                if (badge && badge.textContent !== '0') {
                    let currentCount = parseInt(badge.textContent);
                    if (!isNaN(currentCount) && currentCount > 0) {
                        currentCount--;
                        if (currentCount === 0) {
                            badge.style.display = 'none';
                        } else {
                            badge.textContent = currentCount > 99 ? '99+' : currentCount;
                        }
                    }
                }
            }
        } catch (error) {
            console.error('Error al marcar notificación como leída:', error);
        }
    }

    // Función de respaldo para cargar notificaciones (expuesta globalmente)
    window.cargarNotificaciones = cargarNotificaciones;

    // Botón: marcar todas como leídas (solo visual + badge)
    document.getElementById('btn-marcar-todas-leidas').addEventListener('click', function() {
        const cards = document.querySelectorAll('.notificacion-card.notificacion-no-leida');
        cards.forEach(card => {
            card.classList.remove('notificacion-no-leida');
            card.classList.add('notificacion-leida');
            card.style.borderLeft = '1px solid #e2e8f0';
            card.style.cursor = 'default';
            card.style.opacity = '0.7';
            const badgeNuevo = card.querySelector('span[style*="background: #f59e0b"]');
            if (badgeNuevo) badgeNuevo.remove();

            const tipo = card.getAttribute('data-tipo');
            const id = parseInt(card.getAttribute('data-id'), 10);
            if (tipo && id) {
                marcarNotificacionLeida(tipo, id, null);
            }
        });
        // Resetear badge global a 0
        const badge = document.getElementById('notificaciones-badge');
        if (badge) {
            badge.textContent = '0';
            badge.style.display = 'none';
        }
    });

    // Botón: limpiar lista (solo visual, la API seguirá teniendo historial)
    document.getElementById('btn-limpiar-notificaciones').addEventListener('click', function() {
        const list = document.getElementById('notificaciones-list');
        if (list) {
            list.innerHTML = `
                <div style="text-align: center; padding: 2rem; color: #6b7280;">
                    <i class="fas fa-inbox fa-3x" style="margin-bottom: 1rem; opacity: 0.5;"></i>
                    <p>No hay notificaciones para mostrar</p>
                    <small>Puedes seguir recibiendo nuevas notificaciones cuando las instituciones respondan.</small>
                </div>
            `;
        }
        document.getElementById('total-notificaciones').textContent = '0';
        document.getElementById('confirmados-count').textContent = '0';
        document.getElementById('cancelados-count').textContent = '0';
        const badge = document.getElementById('notificaciones-badge');
        if (badge) {
            badge.textContent = '0';
            badge.style.display = 'none';
        }
    });
    </script>
    <?php include 'dashboard_visitante_chatbot.php'; ?>
</body>
</html> 