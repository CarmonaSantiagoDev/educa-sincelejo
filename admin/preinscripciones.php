<?php
session_start();
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['user_role'], ['admin_secretaria', 'admin_colegio'])) {
    header('Location: login.php');
    exit;
}
require_once __DIR__ . '/../includes/functions.php';

// --- INICIO PAGINACIÓN Y FILTROS ---
// Parámetros de paginación
$registros_por_pagina = 10;
$pagina_actual = isset($_GET['pagina']) ? max(1, intval($_GET['pagina'])) : 1;
$offset = ($pagina_actual - 1) * $registros_por_pagina;

// Filtros
$filtros = [];
$params = [];
if (!empty($_GET['buscar'])) {
    $filtros[] = "(p.nombre_estudiante LIKE ? OR p.documento_estudiante LIKE ? )";
    $params[] = '%' . $_GET['buscar'] . '%';
    $params[] = '%' . $_GET['buscar'] . '%';
}
// Restricción por colegio para admin_colegio
if ($_SESSION['user_role'] === 'admin_colegio') {
    $filtros[] = "p.colegio_id = ?";
    $params[] = $_SESSION['colegio_id'];
} else if (!empty($_GET['colegio_id'])) {
    $filtros[] = "p.colegio_id = ?";
    $params[] = $_GET['colegio_id'];
}
if (!empty($_GET['estado'])) {
    $filtros[] = "p.estado = ?";
    $params[] = $_GET['estado'];
}
$where = $filtros ? ('WHERE ' . implode(' AND ', $filtros)) : '';

// Contar total de registros para paginación
$sql_count = "SELECT COUNT(*) as total FROM preinscripciones p $where";
$total_registros = getRow($sql_count, $params)['total'];
$total_paginas = ceil($total_registros / $registros_por_pagina);

// Obtener preinscripciones paginadas
$sql = "SELECT p.id, p.nombre_estudiante, p.documento_estudiante, p.grado, p.fecha_solicitud, p.estado, p.fecha_revision, co.nombre as colegio_nombre
        FROM preinscripciones p
        JOIN colegios co ON p.colegio_id = co.id
        $where
        ORDER BY p.fecha_solicitud DESC
        LIMIT $registros_por_pagina OFFSET $offset";
$preinscripciones = getRows($sql, $params);
// --- FIN PAGINACIÓN Y FILTROS ---

function estadoLabel($estado) {
    switch ($estado) {
        case 'pendiente': return 'Pendiente';
        case 'aprobada': return 'Aprobada';
        case 'rechazada': return 'Rechazada';
        default: return htmlspecialchars($estado);
    }
}

function getEstadoClass($estado) {
    switch ($estado) {
        case 'pendiente': return 'estado-pendiente';
        case 'aprobada': return 'estado-aprobada';
        case 'rechazada': return 'estado-rechazada';
        default: return '';
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Preinscripciones</title>
    <link rel="icon" href="../matricula.ico" type="image/x-icon">
    <link rel="stylesheet" href="../assets/css/style.css">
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
        
        .pre-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1rem;
            background: #ffffff;
            border-radius: 1.2rem;
            overflow: hidden;
            box-shadow: 0 8px 32px rgba(0,0,0,0.12);
        }
        
        .pre-table th {
            background: linear-gradient(135deg, #1e40af 0%, #3b82f6 100%);
            color: #ffffff;
            padding: 1rem 1.2rem;
            text-align: left;
            font-weight: 700;
            font-size: 0.95rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .pre-table td {
            padding: 1rem 1.2rem;
            border-bottom: 1px solid #e2e8f0;
            font-size: 0.9rem;
            color: #374151;
            font-weight: 500;
        }
        
        .pre-table tr:last-child td {
            border-bottom: none;
        }
        
        .pre-table tr:hover {
            background: #f8fafc;
            transition: background 0.2s ease;
        }
        
        .estado-pendiente {
            background: #f59e0b;
            color: #ffffff;
            padding: 0.5rem 1rem;
            border-radius: 1rem;
            font-size: 0.85rem;
            font-weight: 700;
            box-shadow: 0 2px 8px rgba(245,158,11,0.3);
            text-shadow: 0 1px 2px rgba(0,0,0,0.2);
            display: inline-block;
            min-width: 80px;
            text-align: center;
        }
        
        .estado-aprobada {
            background: #16a34a;
            color: #ffffff;
            padding: 0.5rem 1rem;
            border-radius: 1rem;
            font-size: 0.85rem;
            font-weight: 700;
            box-shadow: 0 2px 8px rgba(22,163,74,0.3);
            text-shadow: 0 1px 2px rgba(0,0,0,0.2);
            display: inline-block;
            min-width: 80px;
            text-align: center;
        }
        
        .estado-rechazada {
            background: #dc2626;
            color: #ffffff;
            padding: 0.5rem 1rem;
            border-radius: 1rem;
            font-size: 0.85rem;
            font-weight: 700;
            box-shadow: 0 2px 8px rgba(220,38,38,0.3);
            text-shadow: 0 1px 2px rgba(0,0,0,0.2);
            display: inline-block;
            min-width: 80px;
            text-align: center;
        }
        
        .btn-action {
            padding: 0.5rem 0.8rem;
            border: none;
            border-radius: 0.5rem;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            margin: 0 0.25rem;
            transition: all 0.2s ease;
            font-weight: 600;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .btn-view {
            background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);
            color: #ffffff;
        }
        
        .btn-view:hover {
            background: linear-gradient(135deg, #1d4ed8 0%, #1e40af 100%);
            transform: translateY(-1px);
            box-shadow: 0 4px 8px rgba(37,99,235,0.3);
        }
        
        .empty-state {
            text-align: center;
            padding: 3rem;
            color: #64748b;
            background: #ffffff;
            border-radius: 1.2rem;
            box-shadow: 0 8px 32px rgba(0,0,0,0.12);
        }
        
        .empty-state i {
            font-size: 3rem;
            margin-bottom: 1rem;
            color: #cbd5e1;
        }
        
        .empty-state h3 {
            color: #374151;
            font-weight: 600;
        }
        
        /* Estilos para formularios y filtros */
        form {
            background: #ffffff;
            padding: 1.5rem;
            border-radius: 1rem;
            box-shadow: 0 4px 16px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
        }
        
        input[type="text"], select {
            padding: 0.75rem 1rem;
            border: 1.5px solid #e2e8f0;
            border-radius: 0.5rem;
            font-size: 0.95rem;
            background: #ffffff;
            color: #374151;
            transition: all 0.2s ease;
        }
        
        input[type="text"]:focus, select:focus {
            outline: none;
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59,130,246,0.1);
        }
        
        button[type="submit"] {
            background: linear-gradient(135deg, #16a34a 0%, #059669 100%);
            color: #ffffff;
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 0.6rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
            box-shadow: 0 4px 12px rgba(22,163,74,0.25);
        }
        
        button[type="submit"]:hover {
            background: linear-gradient(135deg, #059669 0%, #047857 100%);
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(22,163,74,0.35);
        }
        
        /* Paginación */
        .pagination {
            display: flex;
            gap: 0.5rem;
            justify-content: center;
            flex-wrap: wrap;
            margin: 2rem 0;
        }
        
        .pagination a {
            padding: 0.75rem 1rem;
            border-radius: 0.5rem;
            border: 1.5px solid #3b82f6;
            background: #ffffff;
            color: #3b82f6;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.2s ease;
        }
        
        .pagination a:hover {
            background: #3b82f6;
            color: #ffffff;
            transform: translateY(-1px);
        }
        
        .pagination a.active {
            background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
            color: #ffffff;
            border-color: #3b82f6;
        }
    </style>
</head>
<body>
    <h1>Preinscripciones</h1>
    <form method="get" style="display:flex;gap:1rem;flex-wrap:wrap;align-items:center;">
        <input type="text" name="buscar" placeholder="Buscar por nombre o documento" value="<?php echo htmlspecialchars($_GET['buscar'] ?? ''); ?>">
        <?php if ($_SESSION['user_role'] === 'admin_secretaria'): ?>
        <select name="colegio_id">
            <option value="">Todos los colegios</option>
            <?php foreach (getColegios(['todos'=>true]) as $c): ?>
                <option value="<?php echo $c['id']; ?>" <?php if (!empty($_GET['colegio_id']) && $_GET['colegio_id'] == $c['id']) echo 'selected'; ?>><?php echo htmlspecialchars($c['nombre']); ?></option>
            <?php endforeach; ?>
        </select>
        <?php endif; ?>
        <select name="estado">
            <option value="">Todos los estados</option>
            <option value="pendiente" <?php if (!empty($_GET['estado']) && $_GET['estado']=='pendiente') echo 'selected'; ?>>Pendiente</option>
            <option value="aprobada" <?php if (!empty($_GET['estado']) && $_GET['estado']=='aprobada') echo 'selected'; ?>>Aprobada</option>
            <option value="rechazada" <?php if (!empty($_GET['estado']) && $_GET['estado']=='rechazada') echo 'selected'; ?>>Rechazada</option>
        </select>
        <button type="submit">Filtrar</button>
    </form>
    <div style="display:flex;justify-content:flex-end;align-items:center;gap:1rem;margin-bottom:2rem;">
        <a href="dashboard.php" class="btn-action" style="background:linear-gradient(135deg,#2563eb 0%,#1d4ed8 100%);color:#fff;padding:0.75rem 1.5rem;border-radius:0.6rem;text-decoration:none;font-weight:700;display:inline-block;min-width:160px;text-align:center;box-shadow:0 4px 12px rgba(37,99,235,0.25);transition:all 0.2s ease;" onmouseover="this.style.transform='translateY(-2px)';this.style.boxShadow='0 6px 16px rgba(37,99,235,0.35)'" onmouseout="this.style.transform='translateY(0)';this.style.boxShadow='0 4px 12px rgba(37,99,235,0.25)'">Ir al Dashboard</a>
    </div>
    
    <?php if (empty($preinscripciones)): ?>
        <div class="empty-state">
            <i class="fas fa-file-alt"></i>
            <h3>No hay preinscripciones</h3>
            <p>No se han encontrado preinscripciones para revisar.</p>
        </div>
    <?php else: ?>
        <table class="pre-table">
            <thead>
                <tr>
                    <th><i class="fas fa-user"></i> Estudiante</th>
                    <th><i class="fas fa-id-card"></i> Documento</th>
                    <th><i class="fas fa-school"></i> Colegio</th>
                    <th><i class="fas fa-graduation-cap"></i> Grado</th>
                    <th><i class="fas fa-info-circle"></i> Estado</th>
                    <th><i class="fas fa-calendar"></i> Fecha Solicitud</th>
                    <th><i class="fas fa-clock"></i> Fecha Revisión</th>
                    <th><i class="fas fa-cogs"></i> Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($preinscripciones as $pre): ?>
                <tr>
                    <td><strong><?php echo htmlspecialchars($pre['nombre_estudiante']); ?></strong></td>
                    <td><?php echo htmlspecialchars($pre['documento_estudiante']); ?></td>
                    <td><?php echo htmlspecialchars($pre['colegio_nombre']); ?></td>
                    <td>Grado <?php echo ucfirst($pre['grado']); ?></td>
                    <td><span class="<?php echo getEstadoClass($pre['estado']); ?>"><?php echo estadoLabel($pre['estado']); ?></span></td>
                    <td><?php echo date('d/m/Y H:i', strtotime($pre['fecha_solicitud'])); ?></td>
                    <td>
                        <?php if ($pre['fecha_revision']): ?>
                            <?php echo date('d/m/Y H:i', strtotime($pre['fecha_revision'])); ?>
                        <?php else: ?>
                            <span style="color: #94a3b8;">Pendiente</span>
                        <?php endif; ?>
                    </td>
                    <td class="actions">
                        <a class="btn-action btn-view" title="Ver Detalles" href="ver_preinscripcion.php?id=<?php echo $pre['id']; ?>">
                            <i class="fas fa-eye"></i>
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <!-- Paginación -->
        <div class="pagination">
            <?php for ($i = 1; $i <= $total_paginas; $i++): ?>
                <a href="?<?php echo http_build_query(array_merge($_GET, ['pagina'=>$i])); ?>" <?php echo $i==$pagina_actual ? 'class="active"' : ''; ?>> <?php echo $i; ?> </a>
            <?php endfor; ?>
        </div>
    <?php endif; ?>
    
    <!-- Loader global -->
    <div id="global-loader" class="global-loader">
        <div class="loader-animation">
            <span></span><span></span><span></span><span></span>
        </div>
    </div>
    <script>
    // Ocultar loader al cargar la página
    window.addEventListener('DOMContentLoaded', function() {
        var loader = document.getElementById('global-loader');
        if (loader) loader.classList.add('hide');
    });
    // Loader para botones de editar, eliminar, cerrar sesión e iniciar sesión
    function showLoader() {
        var loader = document.getElementById('global-loader');
        if (loader) {
            loader.classList.remove('hide');
        }
        setTimeout(function() {
            if (loader) loader.classList.add('hide');
        }, 4000);
    }
    // Editar
    Array.from(document.querySelectorAll('.btn-edit')).forEach(function(btn) {
        btn.addEventListener('click', showLoader);
    });
    // Eliminar
    Array.from(document.querySelectorAll('.btn-delete')).forEach(function(btn) {
        btn.addEventListener('click', showLoader);
    });
    // Cerrar sesión
    Array.from(document.querySelectorAll('a.logout-btn')).forEach(function(btn) {
        btn.addEventListener('click', showLoader);
    });
    // Iniciar sesión (si hay botón en esta página)
    Array.from(document.querySelectorAll('.btn-login')).forEach(function(btn) {
        btn.addEventListener('click', showLoader);
    });
    </script>
</body>
</html> 