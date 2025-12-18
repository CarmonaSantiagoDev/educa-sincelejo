<?php
require_once 'config/database.php';

// Verificar conexión a la base de datos
try {
    $pdo = getConnection();
    if ($pdo === false) {
        die("Error: No se pudo conectar a la base de datos.");
    }
    
    echo "<h2>Verificación de la Base de Datos</h2>";
    
    // Verificar si las tablas existen
    $tables = ['colegios', 'usuarios', 'agendamientos'];
    
    foreach ($tables as $table) {
        $stmt = $pdo->query("SHOW TABLES LIKE '$table'");
        $exists = $stmt->rowCount() > 0;
        
        echo "<h3>Tabla: $table - " . ($exists ? '✅ Existe' : '❌ No existe') . "</h3>";
        
        if ($exists) {
            // Mostrar estructura de la tabla
            echo "<pre>Estructura de $table:\n";
            $result = $pdo->query("DESCRIBE $table");
            echo "<table border='1'>";
            echo "<tr><th>Campo</th><th>Tipo</th><th>Nulo</th><th>Clave</th><th>Valor por defecto</th><th>Extra</th></tr>";
            while ($row = $result->fetch(PDO::FETCH_ASSOC)) {
                echo "<tr>";
                foreach ($row as $key => $value) {
                    echo "<td>" . htmlspecialchars($value) . "</td>";
                }
                echo "</tr>";
            }
            echo "</table>";
            
            // Mostrar conteo de registros
            $count = $pdo->query("SELECT COUNT(*) as total FROM $table")->fetch(PDO::FETCH_ASSOC);
            echo "Total de registros: " . $count['total'] . "\n</pre>";
        }
    }
    
} catch (PDOException $e) {
    echo "<div style='color:red;'><h3>Error de base de datos:</h3>" . $e->getMessage() . "</div>";
}
?>
