<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Verificar autenticación
if (!isAuthenticated()) {
    redirect('login.php');
}

$userRole = $_SESSION['user_role'];
$userNombre = $_SESSION['user_nombre'];
$colegioId = $_SESSION['colegio_id'] ?? null;

// Verificar si se especificó un colegio_id en la URL
$filterColegioId = isset($_GET['colegio_id']) ? (int)$_GET['colegio_id'] : null;

// Obtener agendamientos según el rol del usuario y filtro
if ($userRole === 'admin_colegio' && $colegioId) {
    // Solo agendamientos de su colegio
    $sql = "SELECT a.*, c.nombre as nombre_colegio, u.nombre as admin_revisor 
            FROM agendamientos a 
            JOIN colegios c ON a.colegio_id = c.id 
            LEFT JOIN usuarios u ON a.admin_revisor_id = u.id 
            WHERE a.colegio_id = ? 
            ORDER BY a.fecha_solicitud DESC";
    $agendamientos = getRows($sql, [$colegioId]);
} elseif ($filterColegioId) {
    // Filtrar por colegio específico (desde la URL)
    $sql = "SELECT a.*, c.nombre as nombre_colegio, u.nombre as admin_revisor 
            FROM agendamientos a 
            JOIN colegios c ON a.colegio_id = c.id 
            LEFT JOIN usuarios u ON a.admin_revisor_id = u.id 
            WHERE a.colegio_id = ? 
            ORDER BY a.fecha_solicitud DESC";
    $agendamientos = getRows($sql, [$filterColegioId]);
} else {
    // Todos los agendamientos para admin_secretaria
    $sql = "SELECT a.*, c.nombre as nombre_colegio, u.nombre as admin_revisor 
            FROM agendamientos a 
            JOIN colegios c ON a.colegio_id = c.id 
            LEFT JOIN usuarios u ON a.admin_revisor_id = u.id 
            ORDER BY a.fecha_solicitud DESC";
    $agendamientos = getRows($sql);
}

// Obtener estadísticas de agendamientos
function obtenerEstadisticas($agendamientos) {
    $stats = [
        'total' => count($agendamientos),
        'pendientes' => 0,
        'confirmados' => 0,
        'cancelados' => 0
    ];
    
    foreach ($agendamientos as $agendamiento) {
        if ($agendamiento['estado'] === 'pendiente') {
            $stats['pendientes']++;
        } elseif ($agendamiento['estado'] === 'aprobada' || $agendamiento['estado'] === 'confirmado') {
            $stats['confirmados']++;
        } elseif ($agendamiento['estado'] === 'rechazada' || $agendamiento['estado'] === 'cancelado') {
            $stats['cancelados']++;
        }
    }
    
    return $stats;
}

// Obtener agendamientos confirmados (aprobada)
function obtenerAgendamientosConfirmados($agendamientos) {
    return array_filter($agendamientos, function($a) {
        return $a['estado'] === 'aprobada' || $a['estado'] === 'confirmado';
    });
}

$estadisticas = obtenerEstadisticas($agendamientos);
$agendamientosConfirmados = obtenerAgendamientosConfirmados($agendamientos);

// Obtener colegios para filtros según permisos
if ($userRole === 'admin_colegio' && $colegioId) {
    // Solo su propio colegio para filtros
    $colegios = getRows("SELECT id, nombre FROM colegios WHERE activo = 1 AND id = ? ORDER BY nombre", [$colegioId]);
} else {
    // Todos los colegios para admin_secretaria
    $colegios = getRows("SELECT id, nombre FROM colegios WHERE activo = 1 ORDER BY nombre");
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestionar Agendamientos - Panel Administrativo</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/admin.css?v=<?php echo time(); ?>">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="icon" href="../matricula.ico" type="image/x-icon">
    <style>
        /* Estilos mejorados para filtros */
        .filters {
            background: #ffffff;
            padding: 1.5rem;
            border-radius: 1rem;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            margin-bottom: 2rem;
            border: 1px solid #e5e7eb;
        }

        .filters h3 {
            color: #1f2937;
            font-size: 1.1rem;
            font-weight: 600;
            margin-bottom: 1.25rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .filters-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            align-items: end;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-size: 0.875rem;
            font-weight: 500;
            color: #374151;
        }

        .form-group select,
        .form-group input {
            width: 100%;
            padding: 0.625rem 0.875rem;
            border: 1px solid #d1d5db;
            border-radius: 0.5rem;
            background-color: #f9fafb;
            font-size: 0.95rem;
            color: #1f2937;
            transition: all 0.2s ease;
        }

        .form-group select:focus,
        .form-group input:focus {
            outline: none;
            border-color: #3b82f6;
            background-color: #ffffff;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }

        .form-group .btn-primary {
            width: 100%;
            padding: 0.625rem 1rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);
            box-shadow: 0 4px 6px -1px rgba(37, 99, 235, 0.2);
            transition: transform 0.1s ease, box-shadow 0.1s ease;
        }
        
        .form-group .btn-primary:active {
            transform: translateY(1px);
        }

        /* Modal Mejorado */
        .modal-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(17, 24, 39, 0.7);
            backdrop-filter: blur(4px);
            z-index: 10000;
            align-items: center;
            justify-content: center;
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .modal-overlay.active {
            display: flex;
            opacity: 1;
        }

        .modal-content {
            background: #ffffff;
            border-radius: 1rem;
            max-width: 600px;
            width: 95%;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
            transform: scale(0.95);
            transition: transform 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
            overflow: hidden;
        }

        .modal-overlay.active .modal-content {
            transform: scale(1);
        }

        .modal-header {
            padding: 1.25rem 1.5rem;
            border-bottom: 1px solid #e5e7eb;
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: #f8fafc;
        }

        .modal-title {
            font-size: 1.25rem;
            font-weight: 700;
            color: #111827;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .modal-close {
            background: none;
            border: none;
            color: #6b7280;
            cursor: pointer;
            padding: 0.5rem;
            border-radius: 0.375rem;
            transition: all 0.2s;
        }

        .modal-close:hover {
            color: #111827;
            background: #e5e7eb;
        }

        .modal-body {
            padding: 1.5rem;
        }

        .modal-footer {
            padding: 1.25rem 1.5rem;
            background: #f8fafc;
            border-top: 1px solid #e5e7eb;
            display: flex;
            justify-content: flex-end;
            gap: 0.75rem;
        }

        .modal-textarea {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #d1d5db;
            border-radius: 0.5rem;
            font-family: inherit;
            font-size: 0.95rem;
            line-height: 1.5;
            resize: vertical;
            min-height: 120px;
            color: #1f2937;
        }

        .modal-textarea:focus {
            outline: none;
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }

        .modal-btn {
            padding: 0.625rem 1.25rem;
            border-radius: 0.5rem;
            font-weight: 600;
            font-size: 0.95rem;
            cursor: pointer;
            transition: all 0.2s;
            border: none;
        }

        .modal-btn-secondary {
            background: #ffffff;
            border: 1px solid #d1d5db;
            color: #374151;
        }

        .modal-btn-secondary:hover {
            background: #f9fafb;
            border-color: #9ca3af;
        }

        .modal-btn-primary {
            background: #2563eb;
            color: #ffffff;
            box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
        }

        .modal-btn-primary:hover {
            background: #1d4ed8;
        }
        
        .empty-state { text-align: center; padding: 3rem; color: #6b7280; }
        .empty-state i { font-size: 3rem; margin-bottom: 1rem; color: #d1d5db; }
        
        /* Estilos para tarjetas de usuarios confirmados */
        .confirmed-user-card {
            background: white;
            border: 1px solid #e5e7eb;
            border-radius: 0.75rem;
            padding: 1.5rem;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
            border-left: 4px solid #16a34a;
        }
        
        .confirmed-user-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(22, 163, 74, 0.15);
        }
        
        .confirmed-user-card .user-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 1rem;
        }
        
        .confirmed-user-card .user-name {
            margin: 0 0 0.25rem 0;
            color: #1f2937;
            font-size: 1.1rem;
            font-weight: 600;
        }
        
        .confirmed-user-card .user-doc {
            margin: 0;
            color: #6b7280;
            font-size: 0.9rem;
        }
        
        .confirmed-user-card .status-badge {
            background: #d1fae5;
            color: #065f46;
            padding: 0.25rem 0.75rem;
            border-radius: 0.25rem;
            font-size: 0.8rem;
            font-weight: 600;
        }
        
        .confirmed-user-card .info-box {
            background: #f9fafb;
            padding: 1rem;
            border-radius: 0.5rem;
            margin-bottom: 1rem;
        }
        
        .confirmed-user-card .info-item {
            margin-bottom: 0.75rem;
        }
        
        .confirmed-user-card .info-item:last-child {
            margin-bottom: 0;
        }
        
        .confirmed-user-card .info-label {
            margin: 0;
            font-size: 0.85rem;
            color: #6b7280;
        }
        
        .confirmed-user-card .info-value {
            margin: 0;
            color: #1f2937;
            font-weight: 500;
        }
        
        .confirmed-user-card .attendant-section {
            border-top: 1px solid #e5e7eb;
            padding-top: 1rem;
        }
        
        .confirmed-user-card .attendant-label {
            margin: 0 0 0.5rem 0;
            font-size: 0.85rem;
            color: #6b7280;
            font-weight: 600;
        }
        
        .confirmed-user-card .attendant-info {
            margin: 0 0 0.25rem 0;
            color: #1f2937;
        }
        
        .confirmed-user-card .attendant-info:last-child {
            margin: 0;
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
    
    <div class="admin-container">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="sidebar-header">
                <i class="fas fa-graduation-cap" style="font-size: 2rem; color: var(--primary-color);"></i>
                <h3>Panel Admin</h3>
                <p>Sistema de Matrículas</p>
            </div>
            
            <ul class="sidebar-menu">
                <li><a href="dashboard.php">
                    <i class="fas fa-tachometer-alt"></i>
                    Dashboard
                </a></li>
                <li><a href="colegios.php">
                    <i class="fas fa-school"></i>
                    <?php echo ($userRole === 'admin_colegio') ? 'Mi Colegio' : 'Colegios'; ?>
                </a></li>
                <li><a href="gestionar_agendamientos_colegios.php">
                    <i class="fas fa-calendar-check"></i>
                    Estado de Agendamientos
                </a></li>
                
                <li><a href="agendamientos.php" class="active">
                    <i class="fas fa-calendar-check"></i>
                    Agendamientos
                </a></li>
                <?php if ($userRole === 'admin_secretaria'): ?>
                <li><a href="usuarios.php">
                    <i class="fas fa-user-cog"></i>
                    Usuarios
                </a></li>
                <li><a href="configurar_chatbot.php">
                    <i class="fas fa-robot"></i>
                    Configurar Chatbot
                </a></li>
                <?php endif; ?>
                <li><a href="perfil.php">
                    <i class="fas fa-user"></i>
                    Mi Perfil
                </a></li>
            </ul>
        </div>
        
        <!-- Main Content -->
        <div class="main-content">
            <div class="header">
                <div>
                    <h1>Gestionar Agendamientos</h1>
                    <p>Administra las solicitudes de agendamiento de visitas</p>
                    <a href="dashboard.php" class="btn btn-secondary" style="margin-top: 0.5rem; display: inline-flex;">
                        <i class="fas fa-arrow-left"></i>
                        Volver al Dashboard
                    </a>
                </div>
                <div class="user-info">
                    <span><?php echo ucfirst($userRole); ?></span>
                    <a href="../logout.php" class="logout-btn">
                        <i class="fas fa-sign-out-alt"></i>
                        Cerrar Sesión
                    </a>
                </div>
            </div>
            
            <!-- Tarjetas de Estadísticas -->
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1.5rem; margin-bottom: 2rem;">
                <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border-radius: 1rem; padding: 1.5rem; color: white; box-shadow: 0 4px 6px rgba(0,0,0,0.1);">
                    <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                        <div>
                            <p style="margin: 0; font-size: 0.95rem; opacity: 0.9;">Total Agendamientos</p>
                            <h3 style="margin: 0.5rem 0 0 0; font-size: 2.5rem; font-weight: 700;"><?php echo $estadisticas['total']; ?></h3>
                        </div>
                        <i class="fas fa-calendar" style="font-size: 2.5rem; opacity: 0.3;"></i>
                    </div>
                </div>
                
                <div style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); border-radius: 1rem; padding: 1.5rem; color: white; box-shadow: 0 4px 6px rgba(0,0,0,0.1);">
                    <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                        <div>
                            <p style="margin: 0; font-size: 0.95rem; opacity: 0.9;">Pendientes</p>
                            <h3 style="margin: 0.5rem 0 0 0; font-size: 2.5rem; font-weight: 700;"><?php echo $estadisticas['pendientes']; ?></h3>
                        </div>
                        <i class="fas fa-hourglass-half" style="font-size: 2.5rem; opacity: 0.3;"></i>
                    </div>
                </div>
                
                <div style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); border-radius: 1rem; padding: 1.5rem; color: white; box-shadow: 0 4px 6px rgba(0,0,0,0.1);">
                    <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                        <div>
                            <p style="margin: 0; font-size: 0.95rem; opacity: 0.9;">Confirmados</p>
                            <h3 style="margin: 0.5rem 0 0 0; font-size: 2.5rem; font-weight: 700;"><?php echo $estadisticas['confirmados']; ?></h3>
                        </div>
                        <i class="fas fa-check-circle" style="font-size: 2.5rem; opacity: 0.3;"></i>
                    </div>
                </div>
                
                <div style="background: linear-gradient(135deg, #fa709a 0%, #fee140 100%); border-radius: 1rem; padding: 1.5rem; color: white; box-shadow: 0 4px 6px rgba(0,0,0,0.1);">
                    <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                        <div>
                            <p style="margin: 0; font-size: 0.95rem; opacity: 0.9;">Cancelados</p>
                            <h3 style="margin: 0.5rem 0 0 0; font-size: 2.5rem; font-weight: 700;"><?php echo $estadisticas['cancelados']; ?></h3>
                        </div>
                        <i class="fas fa-times-circle" style="font-size: 2.5rem; opacity: 0.3;"></i>
                    </div>
                </div>
            </div>
            
            <!-- Filtros -->
            <div class="filters">
                <h3>
                    <i class="fas fa-filter" style="color: #3b82f6;"></i> Filtros de Búsqueda
                </h3>
                <div class="filters-row">
                    <div class="form-group">
                        <label for="filtro-colegio">Colegio</label>
                        <select id="filtro-colegio">
                            <option value="">Todos los colegios</option>
                            <?php foreach ($colegios as $colegio): ?>
                                <option value="<?php echo $colegio['id']; ?>"><?php echo htmlspecialchars($colegio['nombre']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                                    <div class="form-group">
                                        <label for="filtro-estado">Estado</label>
                                        <select id="filtro-estado">
                                            <option value="">Todos los estados</option>
                                            <option value="pendiente">Pendiente</option>
                                            <option value="aprobada">Confirmado</option>
                                            <option value="rechazada">Cancelado</option>
                                        </select>
                                    </div>
                    <div class="form-group">
                        <label for="filtro-fecha">Fecha de Visita</label>
                        <input type="date" id="filtro-fecha">
                    </div>
                    <div class="form-group">
                        <label>&nbsp;</label>
                        <button type="button" class="btn-primary" onclick="aplicarFiltros()">
                            <i class="fas fa-search"></i>
                            Aplicar Filtros
                        </button>
                    </div>
                </div>
            </div>
            
            <!-- Sección Usuarios Confirmados -->
            <?php if (!empty($agendamientosConfirmados)): ?>
            <div style="margin-bottom: 2rem;">
                <h2 style="color: #1f2937; margin-bottom: 1rem; display: flex; align-items: center; gap: 0.5rem;">
                    <i class="fas fa-users" style="color: #16a34a;"></i>
                    Usuarios Confirmados (<?php echo count($agendamientosConfirmados); ?>)
                </h2>
                <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 1.5rem;">
                    <?php foreach ($agendamientosConfirmados as $usuario): ?>
                    <div style="background: white; border: 1px solid #e5e7eb; border-radius: 0.75rem; padding: 1.5rem; box-shadow: 0 1px 3px rgba(0,0,0,0.1); transition: all 0.3s ease; border-left: 4px solid #16a34a;">
                        <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 1rem;">
                            <div>
                                <h3 style="margin: 0 0 0.25rem 0; color: #1f2937; font-size: 1.1rem;">
                                    <?php echo htmlspecialchars($usuario['nombre_estudiante']); ?>
                                </h3>
                                <p style="margin: 0; color: #6b7280; font-size: 0.9rem;">
                                    <i class="fas fa-id-card"></i> <?php echo htmlspecialchars($usuario['documento_estudiante']); ?>
                                </p>
                            </div>
                            <span style="background: #d1fae5; color: #065f46; padding: 0.25rem 0.75rem; border-radius: 0.25rem; font-size: 0.8rem; font-weight: 600;">
                                <i class="fas fa-check"></i> Confirmado
                            </span>
                        </div>
                        
                        <div style="background: #f9fafb; padding: 1rem; border-radius: 0.5rem; margin-bottom: 1rem;">
                            <div style="margin-bottom: 0.75rem;">
                                <p style="margin: 0; font-size: 0.85rem; color: #6b7280;">Grado</p>
                                <p style="margin: 0; color: #1f2937; font-weight: 500;">Grado <?php echo htmlspecialchars($usuario['grado']); ?></p>
                            </div>
                            <div style="margin-bottom: 0.75rem;">
                                <p style="margin: 0; font-size: 0.85rem; color: #6b7280;">Colegio</p>
                                <p style="margin: 0; color: #1f2937; font-weight: 500;">
                                    <i class="fas fa-school"></i> <?php echo htmlspecialchars($usuario['nombre_colegio']); ?>
                                </p>
                            </div>
                            <div>
                                <p style="margin: 0; font-size: 0.85rem; color: #6b7280;">Fecha de Visita</p>
                                <p style="margin: 0; color: #1f2937; font-weight: 500;">
                                    <i class="fas fa-calendar"></i> <?php echo date('d/m/Y', strtotime($usuario['fecha_visita'])); ?> a las <?php echo date('H:i', strtotime($usuario['hora_visita'])); ?>
                                </p>
                            </div>
                        </div>
                        
                        <div style="border-top: 1px solid #e5e7eb; padding-top: 1rem;">
                            <p style="margin: 0 0 0.5rem 0; font-size: 0.85rem; color: #6b7280; font-weight: 600;">Acudiente</p>
                            <p style="margin: 0 0 0.25rem 0; color: #1f2937;">
                                <i class="fas fa-user"></i> <?php echo htmlspecialchars($usuario['nombre_acudiente']); ?>
                            </p>
                            <p style="margin: 0 0 0.25rem 0; color: #1f2937; font-size: 0.9rem;">
                                <i class="fas fa-envelope"></i> <?php echo htmlspecialchars($usuario['email_acudiente']); ?>
                            </p>
                            <p style="margin: 0; color: #1f2937; font-size: 0.9rem;">
                                <i class="fas fa-phone"></i> <?php echo htmlspecialchars($usuario['telefono_acudiente']); ?>
                            </p>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Tabla de Agendamientos -->
            <div class="agendamientos-table">
                <div class="table-header">
                    <h3 style="margin: 0;">
                        <i class="fas fa-calendar-check"></i>
                        Lista de Agendamientos
                    </h3>
                </div>
                
                <div class="table-content">
                    <?php if (empty($agendamientos)): ?>
                        <div class="empty-state">
                            <i class="fas fa-calendar-times"></i>
                            <h3>No hay agendamientos</h3>
                            <p>No se han encontrado solicitudes de agendamiento.</p>
                        </div>
                    <?php else: ?>
                        <table>
                            <thead>
                                <tr>
                                    <th>Estudiante</th>
                                    <th>Colegio</th>
                                    <th>Grado</th>
                                    <th>Acudiente</th>
                                    <th>Fecha Visita</th>
                                    <th>Hora</th>
                                    <th>Estado</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($agendamientos as $agendamiento): ?>
                                    <tr data-id="<?php echo $agendamiento['id']; ?>">
                                        <td>
                                            <strong><?php echo htmlspecialchars($agendamiento['nombre_estudiante']); ?></strong><br>
                                            <small>Doc: <?php echo htmlspecialchars($agendamiento['documento_estudiante']); ?></small>
                                        </td>
                                        <td><?php echo htmlspecialchars($agendamiento['nombre_colegio']); ?></td>
                                        <td><?php echo htmlspecialchars($agendamiento['grado']); ?></td>
                                        <td>
                                            <?php echo htmlspecialchars($agendamiento['nombre_acudiente']); ?><br>
                                            <small><?php echo htmlspecialchars($agendamiento['email_acudiente']); ?></small><br>
                                            <small><?php echo htmlspecialchars($agendamiento['telefono_acudiente']); ?></small>
                                        </td>
                                        <td><?php echo date('d/m/Y', strtotime($agendamiento['fecha_visita'])); ?></td>
                                        <td><?php echo date('H:i', strtotime($agendamiento['hora_visita'])); ?></td>
                                        <td>
                                            <?php
                                            $estado_tabla = $agendamiento['estado'];
                                            $estado_mostrar = $estado_tabla;
                                            $clase_estado = $estado_tabla;
                                            if ($estado_tabla === 'aprobada') {
                                                $estado_mostrar = 'Confirmado';
                                                $clase_estado = 'confirmado';
                                            } elseif ($estado_tabla === 'rechazada') {
                                                $estado_mostrar = 'Cancelado';
                                                $clase_estado = 'cancelado';
                                            }
                                            ?>
                                            <span class="estado-<?php echo $clase_estado; ?>">
                                                <?php echo $estado_mostrar; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
                                                <button type="button" class="btn btn-secondary btn-sm" onclick="verDetalle(<?php echo $agendamiento['id']; ?>)">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                                <?php if ($agendamiento['estado'] === 'pendiente'): ?>
                                                    <button type="button" class="btn btn-success btn-sm" onclick="confirmarAgendamiento(<?php echo $agendamiento['id']; ?>)">
                                                        <i class="fas fa-check"></i>
                                                    </button>
                                                    <button type="button" class="btn btn-danger btn-sm" onclick="cancelarAgendamiento(<?php echo $agendamiento['id']; ?>)">
                                                        <i class="fas fa-times"></i>
                                                    </button>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Modal Gestión de Agendamiento Mejorado -->
    <div id="modal-gestion-agendamiento" class="modal-overlay">
        <div class="modal-content">
            <div class="modal-header">
                <div class="modal-title" id="mg-titulo-container">
                    <i class="fas fa-calendar-check" id="mg-icon" style="color: #2563eb;"></i>
                    <span id="mg-titulo">Gestionar Agendamiento</span>
                </div>
                <button type="button" class="modal-close" id="mg-cerrar">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body">
                <p id="mg-subtitulo" style="margin:0 0 1rem 0;color:#6b7280;font-size:0.95rem;">Envía un mensaje con la información y requisitos para el acudiente.</p>
                <div style="display:grid;gap:0.75rem;">
                    <label style="font-weight:600;color:#374151;">Mensaje para el acudiente</label>
                    <textarea id="mg-mensaje" class="modal-textarea" rows="6" placeholder="Escribe aquí el mensaje..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" id="mg-cancelar" class="modal-btn modal-btn-secondary">Cancelar</button>
                <button type="button" id="mg-guardar" class="modal-btn modal-btn-primary">
                    <i class="fas fa-paper-plane"></i> Enviar
                </button>
            </div>
        </div>
    </div>
    
    <script>
        // Almacenar agendamientos en variable global para acceso desde funciones
        window.__agendamientos = <?php echo json_encode($agendamientos); ?>;
        
        // Aplicar filtros
        function aplicarFiltros() {
            const colegio = document.getElementById('filtro-colegio').value;
            const estado = document.getElementById('filtro-estado').value;
            const fecha = document.getElementById('filtro-fecha').value;
            
            // Aquí puedes implementar la lógica de filtrado real
            const rows = document.querySelectorAll('tbody tr');
            let visibleCount = 0;
            
            rows.forEach(row => {
                const rowColegio = row.querySelector('td:nth-child(2)').textContent;
                const rowEstado = row.querySelector('td:nth-child(7) span').textContent.trim().toLowerCase();
                const rowFecha = row.querySelector('td:nth-child(5)').textContent; // dd/mm/yyyy
                
                // Conversión de fecha simple para comparación
                const fechaParts = rowFecha.split('/');
                const rowDateISO = `${fechaParts[2]}-${fechaParts[1]}-${fechaParts[0]}`;
                
                let show = true;
                if (colegio && row.querySelector('td:nth-child(2)').textContent !== document.querySelector(`#filtro-colegio option[value="${colegio}"]`).textContent) show = false;
                if (estado && rowEstado !== estado) show = false;
                if (fecha && rowDateISO !== fecha) show = false;
                
                row.style.display = show ? '' : 'none';
                if (show) visibleCount++;
            });
            
            if (visibleCount === 0 && rows.length > 0) {
                // Mostrar mensaje de vacío si filtra todo
            }
        }
        
        // Ver detalle del agendamiento
        function verDetalle(id) {
            // Buscar el agendamiento en los datos
            const agendamiento = window.__agendamientos?.find(a => a.id == id);
            if (!agendamiento) {
                alert('Agendamiento no encontrado');
                return;
            }
            
            // Crear o usar modal de detalles
            const modalId = 'modal-detalles-agendamiento';
            let modal = document.getElementById(modalId);
            
            if (!modal) {
                modal = document.createElement('div');
                modal.id = modalId;
                modal.className = 'modal-overlay';
                document.body.appendChild(modal);
            }
            
            // Mapear estado para mostrar
            const estadoMap = {
                'pendiente': 'Pendiente',
                'aprobada': 'Confirmado',
                'confirmado': 'Confirmado',
                'rechazada': 'Cancelado',
                'cancelado': 'Cancelado',
                'aceptado_usuario': 'Aceptado por Usuario',
                'rechazado_usuario': 'Rechazado por Usuario'
            };
            
            const estadoMostrado = estadoMap[agendamiento.estado] || agendamiento.estado;
            
            // Obtener color del estado
            const colorEstado = agendamiento.estado === 'aprobada' || agendamiento.estado === 'confirmado' ? '#16a34a' : 
                                 agendamiento.estado === 'rechazada' || agendamiento.estado === 'cancelado' ? '#dc2626' : '#f59e0b';
            
            const fecha_visita = agendamiento.fecha_visita ? new Date(agendamiento.fecha_visita).toLocaleDateString('es-ES') : 'No asignada';
            const hora_visita = agendamiento.hora_visita || 'No asignada';
            
            modal.innerHTML = `
                <div class="modal-content" style="max-width: 600px;">
                    <div class="modal-header">
                        <div class="modal-title">
                            <i class="fas fa-info-circle" style="color: ${colorEstado};"></i>
                            <span>Detalles del Agendamiento #${agendamiento.id}</span>
                        </div>
                        <button type="button" class="modal-close" onclick="document.getElementById('${modalId}').classList.remove('active');">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                    <div class="modal-body">
                        <div style="background: #f8fafc; padding: 1rem; border-radius: 0.5rem; margin-bottom: 1rem; border-left: 4px solid ${colorEstado};">
                            <p style="margin: 0; font-size: 0.85rem; color: #6b7280; font-weight: 600;">ESTADO</p>
                            <p style="margin: 0.25rem 0 0 0; color: ${colorEstado}; font-size: 1.25rem; font-weight: 700;">${estadoMostrado}</p>
                        </div>
                        
                        <div style="margin-bottom: 1.5rem;">
                            <h4 style="margin: 0 0 0.75rem 0; color: #1f2937;">Información del Estudiante</h4>
                            <div style="background: #f9fafb; padding: 1rem; border-radius: 0.5rem;">
                                <div style="margin-bottom: 0.75rem;">
                                    <span style="color: #6b7280; font-size: 0.9rem;">Nombre:</span>
                                    <p style="margin: 0.25rem 0 0 0; color: #1f2937; font-weight: 500;">${agendamiento.nombre_estudiante}</p>
                                </div>
                                <div style="margin-bottom: 0.75rem;">
                                    <span style="color: #6b7280; font-size: 0.9rem;">Documento:</span>
                                    <p style="margin: 0.25rem 0 0 0; color: #1f2937; font-weight: 500;">${agendamiento.documento_estudiante}</p>
                                </div>
                                <div>
                                    <span style="color: #6b7280; font-size: 0.9rem;">Grado:</span>
                                    <p style="margin: 0.25rem 0 0 0; color: #1f2937; font-weight: 500;">Grado ${agendamiento.grado}</p>
                                </div>
                            </div>
                        </div>
                        
                        <div style="margin-bottom: 1.5rem;">
                            <h4 style="margin: 0 0 0.75rem 0; color: #1f2937;">Cita Programada</h4>
                            <div style="background: #f9fafb; padding: 1rem; border-radius: 0.5rem;">
                                <div style="margin-bottom: 0.75rem;">
                                    <span style="color: #6b7280; font-size: 0.9rem;">Fecha:</span>
                                    <p style="margin: 0.25rem 0 0 0; color: #1f2937; font-weight: 500;">📅 ${fecha_visita}</p>
                                </div>
                                <div>
                                    <span style="color: #6b7280; font-size: 0.9rem;">Hora:</span>
                                    <p style="margin: 0.25rem 0 0 0; color: #1f2937; font-weight: 500;">🕐 ${hora_visita}</p>
                                </div>
                            </div>
                        </div>
                        
                        <div style="margin-bottom: 1.5rem;">
                            <h4 style="margin: 0 0 0.75rem 0; color: #1f2937;">Datos del Acudiente</h4>
                            <div style="background: #f9fafb; padding: 1rem; border-radius: 0.5rem;">
                                <div style="margin-bottom: 0.75rem;">
                                    <span style="color: #6b7280; font-size: 0.9rem;">Nombre:</span>
                                    <p style="margin: 0.25rem 0 0 0; color: #1f2937; font-weight: 500;">${agendamiento.nombre_acudiente}</p>
                                </div>
                                <div style="margin-bottom: 0.75rem;">
                                    <span style="color: #6b7280; font-size: 0.9rem;">Email:</span>
                                    <p style="margin: 0.25rem 0 0 0; color: #1f2937; font-weight: 500;">${agendamiento.email_acudiente}</p>
                                </div>
                                <div>
                                    <span style="color: #6b7280; font-size: 0.9rem;">Teléfono:</span>
                                    <p style="margin: 0.25rem 0 0 0; color: #1f2937; font-weight: 500;">${agendamiento.telefono_acudiente}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="modal-btn modal-btn-secondary" onclick="document.getElementById('${modalId}').classList.remove('active');">
                            Cerrar
                        </button>
                    </div>
                </div>
            `;
            
            modal.classList.add('active');
            modal.addEventListener('click', function(e) {
                if (e.target === modal) modal.classList.remove('active');
            });
        }
        
        // Estado temporal para el modal
        let mgAgendamientoId = null;
        let mgEstadoObjetivo = null;

        // Abrir modal de gestión
        function abrirModalGestion(id, estado) {
            mgAgendamientoId = id;
            mgEstadoObjetivo = estado; // 'confirmado' | 'cancelado'
            const modal = document.getElementById('modal-gestion-agendamiento');
            const titulo = document.getElementById('mg-titulo');
            const icon = document.getElementById('mg-icon');
            const subtitulo = document.getElementById('mg-subtitulo');
            const mensaje = document.getElementById('mg-mensaje');
            const btnGuardar = document.getElementById('mg-guardar');
            
            if (!modal) return;

            if (estado === 'confirmado') {
                titulo.textContent = 'Confirmar Agendamiento';
                icon.className = 'fas fa-check-circle';
                icon.style.color = '#16a34a';
                subtitulo.textContent = 'Envía al acudiente el detalle de la cita y documentos que debe traer.';
                mensaje.value = 'Su agendamiento fue confirmado.\nFecha: ____ / ____ / ______ a las ____:____\nLugar: Colegio ______\nPor favor traer:\n- Registro civil o tarjeta de identidad\n- Documento del acudiente\n- Carnet de vacunas\n- Certificados académicos\n- Recibo de servicio público';
                btnGuardar.className = 'modal-btn modal-btn-primary';
                btnGuardar.innerHTML = '<i class="fas fa-check"></i> Confirmar';
                btnGuardar.style.backgroundColor = '#16a34a';
            } else {
                titulo.textContent = 'Cancelar Agendamiento';
                icon.className = 'fas fa-times-circle';
                icon.style.color = '#dc2626';
                subtitulo.textContent = 'Indica el motivo de cancelación y recomendaciones para reprogramar.';
                mensaje.value = 'Tu agendamiento ha sido cancelado por: _________.\nPuedes reprogramar en otra fecha disponible. Disculpa los inconvenientes.';
                btnGuardar.className = 'modal-btn modal-btn-primary';
                btnGuardar.innerHTML = '<i class="fas fa-times"></i> Cancelar Cita';
                btnGuardar.style.backgroundColor = '#dc2626';
            }
            
            modal.classList.add('active');
        }

        // Cerrar modal
        function cerrarModalGestion() {
            const modal = document.getElementById('modal-gestion-agendamiento');
            if (modal) modal.classList.remove('active');
            mgAgendamientoId = null;
            mgEstadoObjetivo = null;
        }

        // Bind botones del modal
        (function bindModalButtons(){
            const cerrar = document.getElementById('mg-cerrar');
            const cancelar = document.getElementById('mg-cancelar');
            const guardar = document.getElementById('mg-guardar');
            const modal = document.getElementById('modal-gestion-agendamiento');
            
            if (cerrar) cerrar.addEventListener('click', cerrarModalGestion);
            if (cancelar) cancelar.addEventListener('click', cerrarModalGestion);
            
            // Cerrar al hacer clic fuera del modal
            if (modal) {
                modal.addEventListener('click', function(e) {
                    if (e.target === modal) cerrarModalGestion();
                });
            }
            
            if (guardar) guardar.addEventListener('click', async function(){
                if (!mgAgendamientoId || !mgEstadoObjetivo) return;
                const mensaje = document.getElementById('mg-mensaje').value || '';
                
                // Mostrar loader durante la petición
                const loader = document.getElementById('global-loader');
                if (loader) loader.classList.remove('hide');
                
                try {
                    const res = await fetch('../api/agendamientos.php', {
                        method: 'PUT',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ id: mgAgendamientoId, estado: mgEstadoObjetivo, mensaje })
                    });
                    const raw = await res.text();
                    let data = null;
                    try { data = JSON.parse(raw); } catch (e) {}
                    
                    if (res.ok && data && data.success) {
                        actualizarFilaAgendamiento(mgAgendamientoId, mgEstadoObjetivo);
                        cerrarModalGestion();
                        // Ocultar loader
                        if (loader) loader.classList.add('hide');
                        // Mostrar mensaje de éxito
                        alert('Agendamiento actualizado correctamente.');
                        // Recargar página después de 1 segundo para actualizar estadísticas
                        setTimeout(function() {
                            location.reload();
                        }, 1000);
                    } else {
                        if (loader) loader.classList.add('hide');
                        alert('No se pudo actualizar.\nHTTP ' + res.status + '\n' + (data && data.message ? data.message : ''));
                    }
                } catch (e) {
                    if (loader) loader.classList.add('hide');
                    alert('Error de conexión al actualizar.');
                }
            });
        })();

        // Actualizar la fila en la tabla (estado y acciones)
        function actualizarFilaAgendamiento(id, nuevoEstado) {
            const row = document.querySelector('tr[data-id="' + id + '"]');
            if (!row) return;
            const estadoCell = row.querySelector('td:nth-child(7) span');
            const accionesCell = row.querySelector('td:nth-child(8)');
            if (estadoCell) {
                estadoCell.className = 'estado-' + nuevoEstado;
                estadoCell.textContent = nuevoEstado.charAt(0).toUpperCase() + nuevoEstado.slice(1);
            }
            if (accionesCell) {
                accionesCell.innerHTML = '<div style="display:flex;gap:0.5rem;flex-wrap:wrap;"><button type="button" class="btn btn-secondary btn-sm" onclick="verDetalle(' + id + ')"><i class="fas fa-eye"></i></button></div>';
            }
        }

        // Confirmar agendamiento: abrir modal
        function confirmarAgendamiento(id) {
            abrirModalGestion(id, 'confirmado');
        }
        
        // Cancelar agendamiento: abrir modal
        function cancelarAgendamiento(id) {
            abrirModalGestion(id, 'cancelado');
        }
        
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

        // Loader solo para cerrar sesión y acciones de navegación
        function showLoader() {
            var loader = document.getElementById('global-loader');
            if (loader) loader.classList.remove('hide');
            // Timeout de seguridad
            setTimeout(function() {
                 if (loader) loader.classList.add('hide');
            }, 4000);
        }
        
        // Aplicar loader solo a botones de logout
        Array.from(document.querySelectorAll('a.logout-btn')).forEach(function(btn) {
            btn.addEventListener('click', showLoader);
        });
    </script>
</body>
</html>
