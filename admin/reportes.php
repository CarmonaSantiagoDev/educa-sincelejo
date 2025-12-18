<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
require_once __DIR__ . '/../includes/functions.php';

// Obtener estadísticas
$stats = getDashboardStats();

// Preinscripciones por estado
$sql = "SELECT estado, COUNT(*) as total FROM preinscripciones GROUP BY estado";
$preinsc_estado = getRows($sql);

// Cupos disponibles por colegio (filtrado por permisos)
if ($_SESSION['user_role'] === 'admin_colegio' && isset($_SESSION['colegio_id'])) {
    $sql = "SELECT co.nombre, SUM(c.cupos_disponibles) as disponibles FROM colegios co JOIN cupos c ON co.id = c.colegio_id WHERE co.activo = 1 AND co.id = ? GROUP BY co.id, co.nombre ORDER BY co.nombre";
    $cupos_colegio = getRows($sql, [$_SESSION['colegio_id']]);
} else {
    $sql = "SELECT co.nombre, SUM(c.cupos_disponibles) as disponibles FROM colegios co JOIN cupos c ON co.id = c.colegio_id WHERE co.activo = 1 GROUP BY co.id, co.nombre ORDER BY co.nombre";
    $cupos_colegio = getRows($sql);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Reportes</title>
    <link rel="icon" href="../matricula.ico" type="image/x-icon">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        body {
            background: linear-gradient(135deg, #1e293b 0%, #334155 100%);
            color: #f8fafc;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            margin: 0;
            min-height: 100vh;
            padding: 2rem;
        }
        
        h1 {
            color: #f1f5f9;
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 2rem;
            text-align: center;
            text-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        h2 {
            color: #f1f5f9;
            font-size: 1.8rem;
            font-weight: 600;
            margin: 2rem 0 1rem 0;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        
        .report-cards { 
            display: grid; 
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); 
            gap: 1.5rem; 
            margin-bottom: 3rem; 
        }
        
        .report-card { 
            background: #ffffff; 
            border-radius: 1.2rem; 
            box-shadow: 0 8px 32px rgba(0,0,0,0.12); 
            padding: 2rem; 
            text-align: center; 
            border: 1px solid rgba(255,255,255,0.2);
            transition: all 0.3s ease;
        }
        
        .report-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 40px rgba(0,0,0,0.15);
        }
        
        .report-card h2 { 
            font-size: 2.5rem; 
            margin: 0 0 0.5rem; 
            color: #1e293b; 
            font-weight: 700;
        }
        
        .report-card p { 
            margin: 0; 
            color: #64748b; 
            font-weight: 500;
            font-size: 1rem;
        }
        
        .report-card .icon {
            font-size: 2rem;
            margin-bottom: 1rem;
            color: #3b82f6;
        }
        
        .report-section {
            background: #ffffff;
            border-radius: 1.2rem;
            box-shadow: 0 8px 32px rgba(0,0,0,0.12);
            padding: 2rem;
            margin-bottom: 2rem;
            border: 1px solid rgba(255,255,255,0.2);
        }
        
        .report-table { 
            width: 100%; 
            border-collapse: collapse; 
            margin-top: 1rem; 
            background: #ffffff; 
            border-radius: 0.8rem; 
            overflow: hidden;
            box-shadow: 0 4px 16px rgba(0,0,0,0.08);
        }
        
        .report-table th, .report-table td { 
            padding: 1rem 1.5rem; 
            border-bottom: 1px solid #e2e8f0; 
            text-align: left; 
        }
        
        .report-table th { 
            background: linear-gradient(135deg, #1e40af 0%, #3b82f6 100%); 
            color: #ffffff; 
            font-weight: 700;
            font-size: 0.95rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .report-table tr:last-child td { 
            border-bottom: none; 
        }
        
        .report-table tr:hover {
            background: #f8fafc;
            transition: background 0.2s ease;
        }
        
        .report-table td {
            color: #374151;
            font-weight: 500;
        }
        
        .status-badge {
            padding: 0.5rem 1rem;
            border-radius: 2rem;
            font-size: 0.875rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .status-pendiente {
            background: #fef3c7;
            color: #92400e;
        }
        
        .status-aprobada {
            background: #d1fae5;
            color: #065f46;
        }
        
        .status-rechazada {
            background: #fee2e2;
            color: #991b1b;
        }
        
        .dashboard-link {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
            color: #fff;
            padding: 0.875rem 1.75rem;
            border-radius: 0.6rem;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.2s ease;
            margin-bottom: 2rem;
        }
        
        .dashboard-link:hover {
            background: linear-gradient(135deg, #1d4ed8 0%, #1e40af 100%);
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3);
        }
    </style>
</head>
<body>
    <h1>📊 Reportes del Sistema</h1>
    
    <a href="dashboard.php" class="dashboard-link">
        <i class="fas fa-tachometer-alt"></i> Volver al Dashboard
    </a>
    
    <div class="report-cards">
        <div class="report-card">
            <div class="icon">🏫</div>
            <h2><?php echo $stats['total_colegios']; ?></h2>
            <p>Colegios Activos</p>
        </div>
        <div class="report-card">
            <div class="icon">📝</div>
            <h2><?php echo $stats['total_preinscripciones']; ?></h2>
            <p>Total Preinscripciones</p>
        </div>
        <div class="report-card">
            <div class="icon">⏳</div>
            <h2><?php echo $stats['preinscripciones_pendientes']; ?></h2>
            <p>Pendientes de Revisión</p>
        </div>
        <div class="report-card">
            <div class="icon">🎯</div>
            <h2><?php echo $stats['cupos_disponibles']; ?></h2>
            <p>Cupos Disponibles</p>
        </div>
    </div>
    
    <div class="report-section">
        <h2><i class="fas fa-chart-pie"></i> Preinscripciones por Estado</h2>
        <table class="report-table">
            <thead>
                <tr>
                    <th>Estado</th>
                    <th>Total</th>
                    <th>Porcentaje</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $total_preinsc = array_sum(array_column($preinsc_estado, 'total'));
                foreach ($preinsc_estado as $row): 
                    $porcentaje = $total_preinsc > 0 ? round(($row['total'] / $total_preinsc) * 100, 1) : 0;
                ?>
                <tr>
                    <td>
                        <span class="status-badge status-<?php echo $row['estado']; ?>">
                            <?php echo ucfirst($row['estado']); ?>
                        </span>
                    </td>
                    <td><strong><?php echo $row['total']; ?></strong></td>
                    <td><?php echo $porcentaje; ?>%</td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    
    <div class="report-section">
        <h2><i class="fas fa-school"></i> Cupos Disponibles por Colegio</h2>
        <table class="report-table">
            <thead>
                <tr>
                    <th>Colegio</th>
                    <th>Cupos Disponibles</th>
                    <th>Estado</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($cupos_colegio as $row): ?>
                <tr>
                    <td><strong><?php echo htmlspecialchars($row['nombre']); ?></strong></td>
                    <td>
                        <span style="font-size: 1.2rem; font-weight: 700; color: <?php echo $row['disponibles'] > 0 ? '#16a34a' : '#dc2626'; ?>;">
                            <?php echo $row['disponibles']; ?>
                        </span>
                    </td>
                    <td>
                        <?php if ($row['disponibles'] > 0): ?>
                            <span style="color: #16a34a; font-weight: 600;">✅ Disponible</span>
                        <?php else: ?>
                            <span style="color: #dc2626; font-weight: 600;">❌ Sin cupos</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</body>
</html> 