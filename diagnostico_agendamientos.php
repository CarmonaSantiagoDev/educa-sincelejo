<?php
require_once 'config/database.php';

echo "<!DOCTYPE html><html><head><meta charset='UTF-8'><title>Diagnóstico Agendamientos</title>";
echo "<style>body{font-family:Arial,sans-serif;padding:2rem;background:#f5f5f5;}table{border-collapse:collapse;width:100%;margin:1rem 0;}th,td{border:1px solid #ccc;padding:0.5rem;text-align:left;}th{background:#2563eb;color:white;}tr:nth-child(even){background:#f9f9f9;}.success{color:green;}.error{color:red;}.warning{color:orange;}.info{color:blue;}</style>";
echo "</head><body>";

echo "<h1>🔍 Diagnóstico de Agendamientos</h1>";

try {
    $pdo = getConnection();
    
    // 1. Verificar estructura de la tabla
    echo "<h2>📋 Estructura de la Tabla</h2>";
    $stmt = $pdo->query("DESCRIBE agendamientos");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table><tr><th>Campo</th><th>Tipo</th><th>Null</th><th>Key</th></tr>";
    foreach ($columns as $col) {
        echo "<tr>";
        echo "<td><strong>" . $col['Field'] . "</strong></td>";
        echo "<td>" . $col['Type'] . "</td>";
        echo "<td>" . $col['Null'] . "</td>";
        echo "<td>" . ($col['Key'] ?: 'No') . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // 2. Verificar valores de estado
    echo "<h2>📊 Estados en la Base de Datos</h2>";
    $stmt = $pdo->query("SELECT estado, COUNT(*) as total FROM agendamientos GROUP BY estado ORDER BY total DESC");
    $states = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table><tr><th>Estado</th><th>Total</th><th>Validez</th></tr>";
    $estados_validos = ['pendiente', 'aprobada', 'rechazada', 'confirmado', 'cancelado', 'aceptado_usuario', 'rechazado_usuario'];
    foreach ($states as $state) {
        $valido = in_array($state['estado'], $estados_validos);
        echo "<tr>";
        echo "<td><strong>" . ($state['estado'] ?: 'NULL') . "</strong></td>";
        echo "<td>" . $state['total'] . "</td>";
        echo "<td><span class='" . ($valido ? 'success' : 'error') . "'>" . ($valido ? '✅ Válido' : '❌ INVÁLIDO') . "</span></td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // 3. Verificar agendamientos recientes con estado actualizado
    echo "<h2>📅 Últimos 10 Agendamientos</h2>";
    $stmt = $pdo->query("SELECT id, nombre_estudiante, estado, fecha_solicitud, fecha_revision FROM agendamientos ORDER BY id DESC LIMIT 10");
    $recientes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table><tr><th>ID</th><th>Estudiante</th><th>Estado</th><th>Fecha Solicitud</th><th>Fecha Revisión</th><th>Responde?</th></tr>";
    foreach ($recientes as $ag) {
        $respondido = !empty($ag['fecha_revision']) ? 'Sí' : 'No';
        echo "<tr>";
        echo "<td>" . $ag['id'] . "</td>";
        echo "<td>" . htmlspecialchars($ag['nombre_estudiante']) . "</td>";
        echo "<td><strong>" . ($ag['estado'] ?: 'NULL') . "</strong></td>";
        echo "<td>" . $ag['fecha_solicitud'] . "</td>";
        echo "<td>" . ($ag['fecha_revision'] ?: 'N/A') . "</td>";
        echo "<td>" . $respondido . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // 4. Contar registros por estado después de actualización
    echo "<h2>📈 Resumen por Estado</h2>";
    $stmt = $pdo->query("SELECT 
        COUNT(*) as total,
        COUNT(CASE WHEN estado = 'pendiente' THEN 1 END) as pendientes,
        COUNT(CASE WHEN estado IN ('aprobada', 'confirmado') THEN 1 END) as confirmados,
        COUNT(CASE WHEN estado IN ('rechazada', 'cancelado') THEN 1 END) as cancelados,
        COUNT(CASE WHEN estado IN ('aceptado_usuario', 'rechazado_usuario') THEN 1 END) as respondidos_usuario
    FROM agendamientos");
    $summary = $stmt->fetch(PDO::FETCH_ASSOC);
    
    echo "<ul>";
    echo "<li><strong>Total Agendamientos:</strong> " . $summary['total'] . "</li>";
    echo "<li><strong>Pendientes:</strong> " . $summary['pendientes'] . "</li>";
    echo "<li><strong>Confirmados:</strong> " . $summary['confirmados'] . "</li>";
    echo "<li><strong>Cancelados:</strong> " . $summary['cancelados'] . "</li>";
    echo "<li><strong>Respondidos por Usuario:</strong> " . $summary['respondidos_usuario'] . "</li>";
    echo "</ul>";
    
    echo "<h2 style='color: green;'>✅ Diagnóstico Completado</h2>";
    
} catch (Exception $e) {
    echo "<h2 style='color: red;'>❌ Error</h2>";
    echo "<p class='error'>" . $e->getMessage() . "</p>";
}

echo "</body></html>";
?>
