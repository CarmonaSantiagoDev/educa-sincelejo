<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Verificar autenticación
if (!isAuthenticated()) {
    redirect('login.php');
}

// Obtener estadísticas
$stats = getDashboardStats();
$userRole = $_SESSION['user_role'];
$userNombre = $_SESSION['user_nombre'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Panel Administrativo - Agendamientos</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/admin.css?v=<?php echo time(); ?>">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="icon" href="../matricula.ico" type="image/x-icon">
    <!-- Estilos globales en style.css -->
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
                <?php if ($userRole === 'admin_colegio'): ?>
                    <li><a href="dashboard.php" class="active">
                        <i class="fas fa-tachometer-alt"></i>
                        Dashboard
                    </a></li>
                    <li><a href="colegios.php">
                        <i class="fas fa-school"></i>
                        Mi Colegio
                    </a></li>
                    <li><a href="gestionar_agendamientos_colegios.php">
                        <i class="fas fa-calendar-check"></i>
                        Estado de Agendamientos
                    </a></li>
                    <li><a href="cupos.php">
                        <i class="fas fa-users"></i>
                        Gestión de Cupos
                    </a></li>
                    <li><a href="agendamientos.php">
                        <i class="fas fa-calendar-check"></i>
                        Agendamientos
                    </a></li>
                    <li><a href="perfil.php">
                        <i class="fas fa-user"></i>
                        Mi Perfil
                    </a></li>
                <?php else: ?>
                    <li><a href="dashboard.php" class="active">
                        <i class="fas fa-tachometer-alt"></i>
                        Dashboard
                    </a></li>
                    <li><a href="colegios.php">
                        <i class="fas fa-school"></i>
                        Colegios
                    </a></li>
                    <li><a href="gestionar_agendamientos_colegios.php">
                        <i class="fas fa-calendar-check"></i>
                        Estado de Agendamientos
                    </a></li>
                    <li><a href="cupos.php">
                        <i class="fas fa-users"></i>
                        Gestión de Cupos
                    </a></li>
                    <li><a href="agendamientos.php">
                        <i class="fas fa-calendar-check"></i>
                        Agendamientos
                    </a></li>
                    <li><a href="usuarios.php">
                        <i class="fas fa-user-cog"></i>
                        Usuarios
                    </a></li>
                    <li><a href="configurar_chatbot.php">
                        <i class="fas fa-robot"></i>
                        Configurar Chatbot
                    </a></li>
                    <li><a href="perfil.php">
                        <i class="fas fa-user"></i>
                        Mi Perfil
                    </a></li>
                <?php endif; ?>
            </ul>
        </div>
        
        <!-- Main Content -->
        <div class="main-content">
            <div class="header">
                <div>
                    <h1>Dashboard de Agendamientos</h1>
                    <p>Bienvenido, <?php echo $userNombre; ?></p>
                </div>
                <div class="user-info">
                    <span><?php echo ucfirst($userRole); ?></span>
                    <a href="../logout.php" class="logout-btn">
                        <i class="fas fa-sign-out-alt"></i>
                        Cerrar Sesión
                    </a>
                </div>
            </div>
            
            <!-- Información del Sistema -->
            <div style="background: linear-gradient(135deg, var(--primary-color), var(--primary-dark)); color: white; padding: 1.5rem; border-radius: 1rem; margin-bottom: 2rem; text-align: center;">
                <h2 style="margin: 0 0 0.5rem 0; font-size: 1.5rem;">
                    <i class="fas fa-calendar-check"></i>
                    Sistema de Agendamiento de Visitas
                </h2>
                <p style="margin: 0; opacity: 0.9;">
                    Este dashboard te permite gestionar y monitorear todas las solicitudes de agendamiento de visitas a los colegios.
                </p>
            </div>
            
            <!-- Estadísticas -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="icon">
                        <i class="fas fa-school"></i>
                    </div>
                    <h3>Total Colegios</h3>
                    <div class="value"><?php echo $stats['total_colegios']; ?></div>
                </div>
                
                <div class="stat-card">
                    <div class="icon">
                        <i class="fas fa-calendar-check"></i>
                    </div>
                    <h3>Total Agendamientos</h3>
                    <div class="value"><?php echo $stats['total_agendamientos']; ?></div>
                </div>
                
                <div class="stat-card">
                    <div class="icon">
                        <i class="fas fa-clock"></i>
                    </div>
                    <h3>Pendientes</h3>
                    <div class="value"><?php echo $stats['agendamientos_pendientes']; ?></div>
                </div>
                
                <div class="stat-card">
                    <div class="icon">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <h3>Confirmados</h3>
                    <div class="value"><?php echo $stats['agendamientos_confirmados']; ?></div>
                </div>
                
                <div class="stat-card">
                    <div class="icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <h3>Cupos Disponibles</h3>
                    <div class="value"><?php echo $stats['cupos_disponibles']; ?></div>
                </div>
            </div>
            
            <!-- Secciones de Acción -->
            <div class="content-sections">
                <div class="section-card">
                    <h3>
                        <i class="fas fa-school"></i>
                        Gestión de Colegios
                    </h3>
                    <p>Administra la información de las instituciones educativas.</p>
                    <div class="card-actions">
                        <a href="colegios.php" class="btn btn-primary">
                            <i class="fas fa-edit"></i>
                            Gestionar Colegios
                        </a>
                        <a href="gestionar_agendamientos_colegios.php" class="btn btn-secondary">
                            <i class="fas fa-calendar-check"></i>
                            Estado de Agendamientos
                        </a>
                        <?php if ($userRole === 'admin_colegio' && !empty($_SESSION['colegio_id'])): ?>
                        <a href="crear_colegio.php?id=<?php echo (int)$_SESSION['colegio_id']; ?>" class="btn btn-secondary">
                            <i class="fas fa-pen"></i>
                            Editar Mi Colegio
                        </a>
                        <?php endif; ?>
                    </div>
                </div>
                <?php if ($userRole === 'admin_secretaria'): ?>
                <div class="section-card">
                    <h3>
                        <i class="fas fa-users"></i>
                        Gestión de Cupos
                    </h3>
                    <p>Actualiza la disponibilidad de cupos por colegio y grado.</p>
                    <div class="card-actions">
                        <a href="cupos.php" class="btn btn-primary">
                            <i class="fas fa-edit"></i>
                            Gestionar Cupos
                        </a>
                    </div>
                </div>
                <?php endif; ?>
                
                <div class="section-card">
                    <h3>
                        <i class="fas fa-calendar-check"></i>
                        Agendamientos
                    </h3>
                    <p>Revisa y gestiona las solicitudes de agendamiento de visitas.</p>
                    <div class="card-actions">
                        <a href="agendamientos.php" class="btn btn-primary">
                            <i class="fas fa-eye"></i>
                            Ver Agendamientos
                        </a>
                    </div>
                </div>
                
                <div class="section-card">
                    <h3>
                        <i class="fas fa-user"></i>
                        Mi Perfil
                    </h3>
                    <p>Actualiza tu información personal y contraseña.</p>
                    <div class="card-actions">
                        <a href="perfil.php" class="btn btn-secondary">
                            <i class="fas fa-edit"></i>
                            Editar Perfil
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        // Actualizar estadísticas en tiempo real
        function updateStats() {
            fetch('../api/dashboard.php')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Actualizar valores en las tarjetas
                        document.querySelectorAll('.stat-card .value').forEach((el, index) => {
                            const values = [
                                data.stats.total_colegios,
                                data.stats.total_agendamientos,
                                data.stats.agendamientos_pendientes,
                                data.stats.agendamientos_confirmados,
                                data.stats.cupos_disponibles
                            ];
                            if (values[index] !== undefined) {
                                el.textContent = values[index];
                            }
                        });
                    }
                })
                .catch(error => console.error('Error actualizando estadísticas:', error));
        }
        
        // Actualizar cada 30 segundos
        setInterval(updateStats, 30000);
    </script>
    <script>
    // Ocultar loader al cargar la página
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
    
    // Fallback de seguridad
    window.addEventListener('load', hideLoader);
    setTimeout(hideLoader, 1000); // Forzar ocultar después de 1s por si acaso
    // Loader solo para cerrar sesión y acciones de navegación
    function showLoader() {
        var loader = document.getElementById('global-loader');
        if (loader) loader.classList.remove('hide');
        // Timeout de seguridad en caso de que la navegación se cancele o falle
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