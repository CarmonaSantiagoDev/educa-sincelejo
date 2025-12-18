<?php
session_start();
require_once '../config/database.php';

// Verificar autenticación
if (!isset($_SESSION['user_id'])) {
    die('No autenticado');
}

$colegioId = $_SESSION['colegio_id'] ?? null;

if ($_SESSION['user_role'] === 'admin_colegio' && $colegioId) {
    $sql = "SELECT id, nombre_estudiante, documento_estudiante, estado, fecha_visita, hora_visita 
            FROM agendamientos 
            WHERE colegio_id = ? 
            ORDER BY estado, fecha_solicitud DESC";
    $agendamientos = getRows($sql, [$colegioId]);
} else {
    $sql = "SELECT id, nombre_estudiante, documento_estudiante, estado, fecha_visita, hora_visita, colegio_id
            FROM agendamientos 
            ORDER BY estado, fecha_solicitud DESC";
    $agendamientos = getRows($sql);
}

// Contar por estado
$estados = [];
foreach ($agendamientos as $a) {
    $estado = $a['estado'];
    if (!isset($estados[$estado])) {
        $estados[$estado] = 0;
    }
    $estados[$estado]++;
}

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Diagnóstico de Estados</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body { font-family: Arial; margin: 20px; }
        .container { max-width: 1200px; margin: 0 auto; }
        .stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .stat-card { padding: 20px; background: #f5f5f5; border-radius: 8px; }
        .stat-card h3 { margin: 0 0 10px 0; }
        .stat-card .count { font-size: 2em; font-weight: bold; color: #667eea; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background: #667eea; color: white; }
        tr:hover { background: #f5f5f5; }
        .estado { padding: 4px 8px; border-radius: 4px; font-weight: bold; }
        .pendiente { background: #fff3cd; color: #856404; }
        .aprobada { background: #d4edda; color: #155724; }
        .confirmado { background: #d4edda; color: #155724; }
        .rechazada { background: #f8d7da; color: #721c24; }
        .cancelado { background: #f8d7da; color: #721c24; }
    </style>
</head>
<body>
    <div class="container">
        <h1><i class="fas fa-stethoscope"></i> Diagnóstico de Estados de Agendamientos</h1>
        
        <div class="stats">
            <?php foreach ($estados as $estado => $cantidad): ?>
            <div class="stat-card">
                <h3><?php echo ucfirst($estado); ?></h3>
                <div class="count"><?php echo $cantidad; ?></div>
            </div>
            <?php endforeach; ?>
        </div>
        
        <h2>Listado completo de agendamientos</h2>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Estudiante</th>
                    <th>Documento</th>
                    <th>Estado</th>
                    <th>Fecha Visita</th>
                    <th>Hora</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($agendamientos as $a): ?>
                <tr>
                    <td><?php echo $a['id']; ?></td>
                    <td><?php echo $a['nombre_estudiante']; ?></td>
                    <td><?php echo $a['documento_estudiante']; ?></td>
                    <td><span class="estado <?php echo strtolower($a['estado']); ?>"><?php echo ucfirst($a['estado']); ?></span></td>
                    <td><?php echo date('d/m/Y', strtotime($a['fecha_visita'])); ?></td>
                    <td><?php echo date('H:i', strtotime($a['hora_visita'])); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</body>
</html>
