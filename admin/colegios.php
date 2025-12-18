<?php
/**
 * Gestión de Colegios - Sistema de Agendamientos
 * 
 * Este archivo ha sido actualizado para enfocarse en el control de agendamientos
 * en lugar de preinscripciones. Los administradores pueden ver y gestionar
 * el estado de agendamientos de cada colegio.
 * 
 * Cambios principales:
 * - Campo estado_inscripcion → estado_agendamientos
 * - Lógica de fechas → Lógica de habilitado/deshabilitado
 * - Botón "Gestionar Fechas" → "Gestionar Agendamientos"
 * - Interfaz enfocada en agendamientos
 */
session_start();
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['user_role'], ['admin_secretaria', 'admin_colegio'])) {
    header('Location: login.php');
    exit;
}
require_once __DIR__ . '/../includes/functions.php';

// Obtener colegios según el rol
if ($_SESSION['user_role'] === 'admin_secretaria') {
    $colegios = getColegios();
} else {
    // admin_colegio solo ve su colegio con el estado de agendamientos
    $sql = "SELECT c.*, 
            c.valor_matricula,
            c.costo_mensual,
            c.agendamientos_activos,
            CASE 
                WHEN c.agendamientos_activos = 1 THEN 'habilitados'
                WHEN c.agendamientos_activos = 0 THEN 'deshabilitados'
                ELSE 'deshabilitados'
            END as estado_agendamientos
            FROM colegios c WHERE c.id = ? AND c.activo = 1";
    $colegios = getRows($sql, [$_SESSION['colegio_id']]);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Gestión de Colegios - Sistema de Agendamientos</title>
    <link rel="icon" href="../matricula.ico" type="image/x-icon">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/admin.css?v=<?php echo time(); ?>">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #1e293b 0%, #334155 100%);
            color: #f8fafc;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
        }
        
        h1 {
            color: #f1f5f9;
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 2rem;
            text-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .colegios-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 2rem;
            background: #ffffff;
            border-radius: 1.2rem;
            box-shadow: 0 8px 32px rgba(0,0,0,0.12);
            overflow: hidden;
        }
        
        .colegios-table th, .colegios-table td {
            padding: 1rem 1.2rem;
            border-bottom: 1px solid #e2e8f0;
            text-align: left;
        }
        
        .colegios-table th {
            background: linear-gradient(135deg, #1e40af 0%, #3b82f6 100%);
            color: #ffffff;
            font-weight: 700;
            font-size: 0.95rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .colegios-table tr:hover {
            background: #f8fafc;
            transition: background 0.2s ease;
        }
        
        .colegios-table tr:last-child td {
            border-bottom: none;
        }
        
        .colegios-table td {
            color: #374151;
            font-weight: 500;
        }
        
        .actions {
            display: flex;
            gap: 0.75rem;
        }
        
        .btn-action {
            padding: 0.5rem 0.8rem;
            border: none;
            border-radius: 0.5rem;
            cursor: pointer;
            font-size: 0.9rem;
            font-weight: 600;
            transition: all 0.2s ease;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .btn-edit { 
            background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%); 
            color: #ffffff; 
        }
        .btn-edit:hover { 
            background: linear-gradient(135deg, #d97706 0%, #b45309 100%);
            transform: translateY(-1px);
            box-shadow: 0 4px 8px rgba(245,158,11,0.3);
        }
        
        .btn-delete { 
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%); 
            color: #ffffff; 
        }
        .btn-delete:hover { 
            background: linear-gradient(135deg, #dc2626 0%, #b91c1c 100%);
            transform: translateY(-1px);
            box-shadow: 0 4px 8px rgba(239,68,68,0.3);
        }
        
        .btn-add {
            background: linear-gradient(135deg, #16a34a 0%, #059669 100%);
            color: #ffffff;
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 0.6rem;
            font-size: 1rem;
            font-weight: 600;
            margin-bottom: 1rem;
            cursor: pointer;
            transition: all 0.2s ease;
            box-shadow: 0 4px 12px rgba(22,163,74,0.25);
        }
        .btn-add:hover { 
            background: linear-gradient(135deg, #059669 0%, #047857 100%);
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(22,163,74,0.35);
        }
        
        /* Estilos para el filtro de búsqueda */
        .search-container {
            margin-bottom: 2rem;
        }
        
        .search-box {
            position: relative;
            max-width: 600px;
            margin: 0 auto;
        }
        
        .search-icon {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: #6b7280;
            font-size: 1.1rem;
            z-index: 2;
        }
        
        .search-input {
            width: 100%;
            padding: 1rem 1rem 1rem 3rem;
            border: 2px solid #e5e7eb;
            border-radius: 1rem;
            font-size: 1rem;
            font-weight: 500;
            background: #ffffff;
            color: #374151;
            transition: all 0.3s ease;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
        }
        
        .search-input:focus {
            outline: none;
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1), 0 4px 12px rgba(0, 0, 0, 0.1);
            transform: translateY(-1px);
        }
        
        .search-input::placeholder {
            color: #9ca3af;
            font-weight: 400;
        }
        
        .search-stats {
            margin-top: 0.75rem;
            text-align: center;
            font-size: 0.9rem;
            color: #6b7280;
            font-weight: 500;
        }
        
        /* Animación para filas que coinciden */
        .colegios-table tr.match {
            animation: highlightRow 0.3s ease-in-out;
        }
        
        @keyframes highlightRow {
            0% { background-color: #fef3c7; }
            100% { background-color: #f8fafc; }
        }
        
        /* Estilo para filas ocultas */
        .colegios-table tr.hidden {
            display: none;
        }
        
        /* Responsive para búsqueda */
        @media (max-width: 768px) {
            .search-box {
                max-width: 100%;
            }
            
            .search-input {
                font-size: 0.9rem;
                padding: 0.875rem 0.875rem 0.875rem 2.5rem;
            }
            
            .search-icon {
                left: 0.875rem;
                font-size: 1rem;
            }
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
    
    // Fallback de seguridad
    window.addEventListener('load', hideLoader);
    setTimeout(hideLoader, 1000);

    // Loader solo para botones de navegación real (logout)
    function showLoader() {
        var loader = document.getElementById('global-loader');
        if (loader) loader.classList.remove('hide');
        setTimeout(hideLoader, 4000); // Fallback
    }

    // Solo aplicar a cerrar sesión
    Array.from(document.querySelectorAll('a.logout-btn')).forEach(function(btn) {
        btn.addEventListener('click', showLoader);
    });
    // Iniciar sesión (si existe)
    Array.from(document.querySelectorAll('.btn-login')).forEach(function(btn) {
        btn.addEventListener('click', showLoader);
    });
    // Eliminar listeners genéricos que causan problemas en modales o acciones rápidas
    /*
    Array.from(document.querySelectorAll('.btn-edit')).forEach(function(btn) {
        btn.addEventListener('click', showLoader);
    });
    Array.from(document.querySelectorAll('.btn-delete')).forEach(function(btn) {
        btn.addEventListener('click', showLoader);
    });
    */
    </script>
    <h1>Gestión de Colegios - Sistema de Agendamientos</h1>
    
    <!-- Información del Sistema -->
    <div style="background: linear-gradient(135deg, #1e40af, #3b82f6); color: white; padding: 1.5rem; border-radius: 1rem; margin-bottom: 2rem; text-align: center; max-width: 800px; margin-left: auto; margin-right: auto;">
        <h2 style="margin: 0 0 0.5rem 0; font-size: 1.3rem;">
            <i class="fas fa-calendar-check"></i>
            Control de Agendamientos
        </h2>
        <p style="margin: 0; opacity: 0.9; font-size: 0.95rem;">
            Desde aquí puedes gestionar el estado de agendamientos de cada colegio. Los colegios con agendamientos habilitados pueden recibir solicitudes de visita, mientras que los deshabilitados no aparecerán para los usuarios.
        </p>
    </div>
    
    <!-- Filtro de búsqueda rápida -->
    <div class="search-container">
        <div class="search-box">
            <i class="fas fa-search search-icon"></i>
            <input type="text" id="searchInput" placeholder="🔍 Buscar colegios por nombre, tipo, zona, jornada, estado de agendamientos..." class="search-input">
            <div class="search-stats">
                <span id="searchStats">Mostrando todos los colegios</span>
            </div>
        </div>
    </div>
    
    <?php if ($_SESSION['user_role'] === 'admin_secretaria'): ?>
    <div style="display:flex;justify-content:flex-end;align-items:center;gap:1rem;margin-bottom:2rem;">
        <a href="crear_colegio.php" class="btn-action btn-add" style="background:linear-gradient(135deg,#16a34a 0%,#059669 100%);color:#fff;padding:0.75rem 1.5rem;border-radius:0.6rem;text-decoration:none;font-weight:700;display:inline-block;min-width:160px;text-align:center;box-shadow:0 4px 12px rgba(22,163,74,0.25);transition:all 0.2s ease;" onmouseover="this.style.transform='translateY(-2px)';this.style.boxShadow='0 6px 16px rgba(22,163,74,0.35)'" onmouseout="this.style.transform='translateY(0)';this.style.boxShadow='0 4px 12px rgba(22,163,74,0.25)'">+ Agregar colegio</a>
        <a href="gestionar_agendamientos_colegios.php" class="btn-action" style="background:linear-gradient(135deg,#f59e0b 0%,#d97706 100%);color:#fff;padding:0.75rem 1.5rem;border-radius:0.6rem;text-decoration:none;font-weight:700;display:inline-block;min-width:200px;text-align:center;box-shadow:0 4px 12px rgba(245,158,11,0.25);transition:all 0.2s ease;" onmouseover="this.style.transform='translateY(-2px)';this.style.boxShadow='0 6px 16px rgba(245,158,11,0.35)'" onmouseout="this.style.transform='translateY(0)';this.style.boxShadow='0 4px 12px rgba(245,158,11,0.25)'"><i class="fas fa-calendar-check"></i> Estado Agendamientos</a>
        <a href="dashboard.php" class="btn-action" style="background:linear-gradient(135deg,#2563eb 0%,#1d4ed8 100%);color:#fff;padding:0.75rem 1.5rem;border-radius:0.6rem;text-decoration:none;font-weight:700;display:inline-block;min-width:160px;text-align:center;box-shadow:0 4px 12px rgba(37,99,235,0.25);transition:all 0.2s ease;" onmouseover="this.style.transform='translateY(-2px)';this.style.boxShadow='0 6px 16px rgba(37,99,235,0.35)'" onmouseout="this.style.transform='translateY(0)';this.style.boxShadow='0 4px 12px rgba(37,99,235,0.25)'">Ir al Dashboard</a>
    </div>
    <?php else: ?>
    <div style="display:flex;justify-content:flex-end;align-items:center;gap:1rem;margin-bottom:2rem;">
        <a href="gestionar_agendamientos_colegios.php" class="btn-action" style="background:linear-gradient(135deg,#f59e0b 0%,#d97706 100%);color:#fff;padding:0.75rem 1.5rem;border-radius:0.6rem;text-decoration:none;font-weight:700;display:inline-block;min-width:200px;text-align:center;box-shadow:0 4px 12px rgba(245,158,11,0.25);transition:all 0.2s ease;" onmouseover="this.style.transform='translateY(-2px)';this.style.boxShadow='0 6px 16px rgba(245,158,11,0.35)'" onmouseout="this.style.transform='translateY(0)';this.style.boxShadow='0 4px 12px rgba(245,158,11,0.25)'"><i class="fas fa-calendar-check"></i> Estado Agendamientos</a>
        <a href="dashboard.php" class="btn-action" style="background:linear-gradient(135deg,#2563eb 0%,#1d4ed8 100%);color:#fff;padding:0.75rem 1.5rem;border-radius:0.6rem;text-decoration:none;font-weight:700;display:inline-block;min-width:160px;text-align:center;box-shadow:0 4px 12px rgba(37,99,235,0.25);transition:all 0.2s ease;" onmouseover="this.style.transform='translateY(-2px)';this.style.boxShadow='0 6px 16px rgba(37,99,235,0.35)'" onmouseout="this.style.transform='translateY(0)';this.style.boxShadow='0 4px 12px rgba(37,99,235,0.25)'">Ir al Dashboard</a>
    </div>
    <?php endif; ?>
    <?php if (!empty($_SESSION['mensaje'])) { echo $_SESSION['mensaje']; unset($_SESSION['mensaje']); } ?>
    <table class="colegios-table">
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
                <td><?php echo isset($colegio['tipo']) && $colegio['tipo'] ? ucfirst($colegio['tipo']) : 'No registrado'; ?></td>
                <td><?php echo isset($colegio['zona']) && $colegio['zona'] ? ucfirst($colegio['zona']) : 'No registrado'; ?></td>
                <td><?php echo isset($colegio['jornada']) && $colegio['jornada'] ? ucfirst($colegio['jornada']) : 'No registrado'; ?></td>
                <td><?php echo $colegio['calendario']; ?></td>
                <td><?php echo htmlspecialchars($colegio['telefono']); ?></td>
                <td>
                    <?php if (isset($colegio['destacado']) && $colegio['destacado']): ?>
                        <span style="color: #16a34a; font-weight: bold;">✓ Sí</span>
                    <?php else: ?>
                        <span style="color: #6b7280;">✗ No</span>
                    <?php endif; ?>
                </td>
                <td>
                    <?php
                    $estado = $colegio['estado_agendamientos'] ?? 'deshabilitados';
                    switch ($estado) {
                        case 'habilitados':
                            echo '<span style="color: #16a34a; font-weight: bold;">🟢 Habilitados</span>';
                            break;
                        case 'deshabilitados':
                            echo '<span style="color: #dc2626; font-weight: bold;">🔴 Deshabilitados</span>';
                            break;
                        default:
                            echo '<span style="color: #6b7280;">⚪ Sin definir</span>';
                            break;
                    }
                    ?>
                </td>
                <td class="actions">
                    <a href="gestionar_agendamientos_colegios.php<?php echo $_SESSION['user_role'] === 'admin_colegio' ? '' : '?colegio_id=' . $colegio['id']; ?>" class="btn-action">
                        <i class="fas fa-calendar-check"></i>
                        Gestionar Agendamientos
                    </a>
                    <?php if ($_SESSION['user_role'] === 'admin_secretaria'): ?>
                        <a class="btn-action btn-edit" title="Editar" href="crear_colegio.php?id=<?php echo $colegio['id']; ?>">
                            <i class="fas fa-edit"></i>
                        </a>
                        <a class="btn-action btn-delete" title="Eliminar" href="eliminar_colegio.php?id=<?php echo $colegio['id']; ?>" onclick="return confirm('¿Estás seguro de que deseas eliminar este colegio?');">
                            <i class="fas fa-trash"></i>
                        </a>
                    <?php else: ?>
                        <?php if (isset($_SESSION['colegio_id']) && (int)$_SESSION['colegio_id'] === (int)$colegio['id']): ?>
                            <a class="btn-action btn-edit" title="Editar" href="crear_colegio.php?id=<?php echo $colegio['id']; ?>">
                                <i class="fas fa-edit"></i>
                                Editar
                            </a>
                        <?php else: ?>
                            <span style="color: #6b7280;">Solo vista</span>
                        <?php endif; ?>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    
    <!-- Script para búsqueda en tiempo real -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const searchInput = document.getElementById('searchInput');
            const tableRows = document.querySelectorAll('.colegios-table tbody tr');
            const searchStats = document.getElementById('searchStats');
            const totalRows = tableRows.length;
            
            // Función para normalizar texto (remover acentos y convertir a minúsculas)
            function normalizeText(text) {
                return text.normalize('NFD')
                    .replace(/[\u0300-\u036f]/g, '')
                    .toLowerCase();
            }
            
            // Función para buscar en tiempo real
            function performSearch() {
                const searchTerm = normalizeText(searchInput.value.trim());
                let visibleCount = 0;
                
                tableRows.forEach((row, index) => {
                    // Obtener todo el texto de la fila
                    const rowText = row.textContent || row.innerText;
                    const normalizedRowText = normalizeText(rowText);
                    
                    // Verificar si la fila coincide con el término de búsqueda
                    const isMatch = searchTerm === '' || normalizedRowText.includes(searchTerm);
                    
                    if (isMatch) {
                        row.classList.remove('hidden');
                        row.classList.add('match');
                        visibleCount++;
                        
                        // Remover la clase match después de la animación
                        setTimeout(() => {
                            row.classList.remove('match');
                        }, 300);
                    } else {
                        row.classList.add('hidden');
                        row.classList.remove('match');
                    }
                });
                
                // Actualizar estadísticas
                if (searchTerm === '') {
                    searchStats.textContent = `Mostrando todos los colegios (${totalRows})`;
                } else {
                    searchStats.textContent = `Encontrados ${visibleCount} de ${totalRows} colegios`;
                }
            }
            
            // Event listener para búsqueda en tiempo real
            searchInput.addEventListener('input', function() {
                performSearch();
            });
            
            // Event listener para búsqueda con Enter
            searchInput.addEventListener('keypress', function(e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    performSearch();
                }
            });
            
            // Event listener para limpiar búsqueda con Escape
            searchInput.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    searchInput.value = '';
                    performSearch();
                    searchInput.blur();
                }
            });
            
            // Focus automático en el campo de búsqueda
            searchInput.focus();
            
            // Atajos de teclado
            document.addEventListener('keydown', function(e) {
                // Ctrl/Cmd + K para enfocar búsqueda
                if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
                    e.preventDefault();
                    searchInput.focus();
                    searchInput.select();
                }
            });
        });
    </script>
</body>
</html> 