<?php
require_once 'config/database.php';

echo "<h1>🔍 Verificación de Preinscripciones Respondidas</h1>";

// Preinscripciones que han sido revisadas (tienen fecha_revision) pero siguen en estado 'pendiente'
$sql = "SELECT id, nombre_estudiante, email_acudiente, estado, fecha_revision, fecha_solicitud, admin_revisor_id
        FROM preinscripciones
        WHERE fecha_revision IS NOT NULL AND estado = 'pendiente'
        ORDER BY fecha_revision DESC";

$result = getRows($sql);

echo "<h2>Preinscripciones revisadas pero en estado 'pendiente': " . count($result) . "</h2>";

if (count($result) > 0) {
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>ID</th><th>Estudiante</th><th>Email</th><th>Estado</th><th>Fecha Revisión</th><th>Fecha Solicitud</th><th>Admin Revisor</th></tr>";
    foreach($result as $row) {
        echo "<tr>";
        echo "<td>{$row['id']}</td>";
        echo "<td>{$row['nombre_estudiante']}</td>";
        echo "<td>{$row['email_acudiente']}</td>";
        echo "<td><strong style='color: red;'>{$row['estado']}</strong></td>";
        echo "<td>{$row['fecha_revision']}</td>";
        echo "<td>{$row['fecha_solicitud']}</td>";
        echo "<td>" . ($row['admin_revisor_id'] ?? 'NULL') . "</td>";
        echo "</tr>";
    }
    echo "</table>";

    echo "<h2>🛠️ Solución: Corregir estados</h2>";
    echo "<p>Estas preinscripciones han sido revisadas por un administrador pero su estado no se actualizó correctamente.</p>";
    echo "<p>Posibles causas:</p>";
    echo "<ul>";
    echo "<li>Error en el código de actualización de estado</li>";
    echo "<li>Transacción incompleta</li>";
    echo "<li>Problema de concurrencia</li>";
    echo "</ul>";

    echo "<form method='post' style='margin-top: 20px;'>";
    echo "<button type='submit' name='corregir_estados' style='background: #28a745; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer;'>";
    echo "🔧 Corregir Estados (Marcar como 'aprobada' si tienen fecha_revision)";
    echo "</button>";
    echo "</form>";
} else {
    echo "<p style='color: green;'>✅ No hay preinscripciones con este problema.</p>";
}

// Estadísticas generales
echo "<h2>📊 Estadísticas Generales</h2>";
$sql_stats = "SELECT estado, COUNT(*) as total FROM preinscripciones GROUP BY estado ORDER BY total DESC";
$stats = getRows($sql_stats);

echo "<table border='1' style='border-collapse: collapse; width: 50%;'>";
echo "<tr><th>Estado</th><th>Total</th></tr>";
foreach($stats as $stat) {
    echo "<tr><td>{$stat['estado']}</td><td>{$stat['total']}</td></tr>";
}
echo "</table>";

// Procesar corrección
if (isset($_POST['corregir_estados'])) {
    echo "<h3>🔄 Aplicando corrección...</h3>";

    // Para las preinscripciones que tienen fecha_revision pero estado 'pendiente',
    // las marcamos como 'aprobada' asumiendo que si fueron revisadas, fueron aprobadas
    $sql_update = "UPDATE preinscripciones SET estado = 'aprobada' WHERE fecha_revision IS NOT NULL AND estado = 'pendiente'";
    $result_update = executeQuery($sql_update);

    if ($result_update) {
        echo "<p style='color: green;'>✅ Estados corregidos exitosamente.</p>";
        echo "<p><a href=''>Recargar página</a> para ver los cambios.</p>";
    } else {
        echo "<p style='color: red;'>❌ Error al corregir estados.</p>";
    }
}
?>