<?php
require_once 'config/database.php';

echo "<h1>🔧 Actualización de Tabla Agendamientos</h1>";

try {
    $pdo = getConnection();
    
    // 1. Verificar la estructura actual del campo estado
    echo "<h2>📋 Verificando estructura actual...</h2>";
    $stmt = $pdo->query("DESCRIBE agendamientos");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $estado_column = null;
    foreach ($columns as $col) {
        if ($col['Field'] === 'estado') {
            $estado_column = $col;
            echo "<p><strong>Campo 'estado' actual:</strong></p>";
            echo "<pre>";
            print_r($col);
            echo "</pre>";
        }
    }
    
    // 2. Verificar si usuario_id existe
    $usuario_id_exists = false;
    foreach ($columns as $col) {
        if ($col['Field'] === 'usuario_id') {
            $usuario_id_exists = true;
            break;
        }
    }
    
    if (!$usuario_id_exists) {
        echo "<h2>➕ Agregando campo usuario_id...</h2>";
        $pdo->exec("ALTER TABLE agendamientos ADD COLUMN usuario_id INT NULL AFTER admin_revisor_id");
        $pdo->exec("ALTER TABLE agendamientos ADD FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL");
        echo "<p style='color: green;'>✅ Campo usuario_id agregado correctamente</p>";
    } else {
        echo "<p style='color: blue;'>ℹ️ Campo usuario_id ya existe</p>";
    }
    
    // 3. Actualizar el ENUM del campo estado
    echo "<h2>🔄 Actualizando tipo de datos del campo estado...</h2>";
    $pdo->exec("ALTER TABLE agendamientos MODIFY COLUMN estado ENUM('pendiente', 'aprobada', 'rechazada', 'confirmado', 'cancelado', 'aceptado_usuario', 'rechazado_usuario') DEFAULT 'pendiente'");
    echo "<p style='color: green;'>✅ Campo estado actualizado correctamente</p>";
    
    // 4. Validar registros actuales
    echo "<h2>📊 Validando registros actuales...</h2>";
    $stmt = $pdo->query("SELECT DISTINCT estado FROM agendamientos");
    $distinct_estados = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<p><strong>Estados encontrados en la tabla:</strong></p>";
    echo "<ul>";
    foreach ($distinct_estados as $row) {
        $estado = $row['estado'];
        echo "<li><strong>{$estado}</strong>";
        
        // Validar si es un estado válido
        $estados_validos = ['pendiente', 'aprobada', 'rechazada', 'confirmado', 'cancelado', 'aceptado_usuario', 'rechazado_usuario'];
        if (!in_array($estado, $estados_validos)) {
            echo " <span style='color: red;'>⚠️ INVÁLIDO</span>";
        } else {
            echo " <span style='color: green;'>✅ OK</span>";
        }
        echo "</li>";
    }
    echo "</ul>";
    
    // 5. Mostrar estadísticas
    echo "<h2>📈 Estadísticas de agendamientos:</h2>";
    $stmt = $pdo->query("SELECT estado, COUNT(*) as total FROM agendamientos GROUP BY estado");
    $stats = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' style='border-collapse: collapse; margin: 1rem 0;'>";
    echo "<tr><th style='padding: 0.5rem;'>Estado</th><th style='padding: 0.5rem;'>Total</th></tr>";
    foreach ($stats as $stat) {
        echo "<tr>";
        echo "<td style='padding: 0.5rem;'><strong>{$stat['estado']}</strong></td>";
        echo "<td style='padding: 0.5rem;'>{$stat['total']}</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<h2 style='color: green;'>✅ Actualización completada exitosamente</h2>";
    echo "<p><strong>La tabla agendamientos ahora puede almacenar todos los estados requeridos.</strong></p>";
    
} catch (Exception $e) {
    echo "<h2 style='color: red;'>❌ Error durante la actualización</h2>";
    echo "<p><strong>Error:</strong> " . $e->getMessage() . "</p>";
    echo "<p>Si el error indica que el enum ya existe, puede ignorarlo. La tabla ya está actualizada.</p>";
}
?>
