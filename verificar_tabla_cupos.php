<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

echo "<h1>🔍 Verificación de Tabla Cupos</h1>";

try {
    $pdo = getConnection();
    
    // 1. Verificar si la tabla existe
    echo "<h2>1. Verificar existencia de tabla:</h2>";
    $sql = "SHOW TABLES LIKE 'cupos'";
    $result = $pdo->query($sql);
    $existeTabla = $result->rowCount() > 0;
    
    echo "<p><strong>Tabla cupos:</strong> " . ($existeTabla ? "✅ Existe" : "❌ No existe") . "</p>";
    
    if (!$existeTabla) {
        echo "<div style='background: #fef3c7; border: 1px solid #f59e0b; padding: 1rem; border-radius: 0.5rem; margin: 1rem 0;'>";
        echo "<h3>⚠️ Tabla cupos no existe</h3>";
        echo "<p>Necesitas crear la tabla cupos. Aquí está el SQL:</p>";
        echo "<pre style='background: #f3f4f6; padding: 1rem; border-radius: 0.5rem; overflow-x: auto;'>";
        echo "CREATE TABLE cupos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    colegio_id INT NOT NULL,
    grado VARCHAR(10) NOT NULL,
    etapa VARCHAR(20) NOT NULL,
    cupos_disponibles INT NOT NULL DEFAULT 0,
    cupos_ocupados INT NOT NULL DEFAULT 0,
    cupos_total INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (colegio_id) REFERENCES colegios(id) ON DELETE CASCADE,
    UNIQUE KEY unique_colegio_grado (colegio_id, grado)
);";
        echo "</pre>";
        echo "</div>";
        exit;
    }
    
    // 2. Verificar estructura de la tabla
    echo "<h2>2. Estructura de la tabla cupos:</h2>";
    $sql = "DESCRIBE cupos";
    $columnas = getRows($sql);
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>Campo</th><th>Tipo</th><th>Null</th><th>Key</th><th>Default</th></tr>";
    foreach ($columnas as $col) {
        echo "<tr>";
        echo "<td>" . $col['Field'] . "</td>";
        echo "<td>" . $col['Type'] . "</td>";
        echo "<td>" . $col['Null'] . "</td>";
        echo "<td>" . $col['Key'] . "</td>";
        echo "<td>" . $col['Default'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // 3. Verificar datos existentes
    echo "<h2>3. Datos existentes:</h2>";
    $totalCupos = getRow("SELECT COUNT(*) as total FROM cupos");
    echo "<p><strong>Total de cupos:</strong> {$totalCupos['total']}</p>";
    
    if ($totalCupos['total'] > 0) {
        echo "<h3>Muestra de cupos existentes:</h3>";
        $cupos = getRows("SELECT c.*, co.nombre as colegio_nombre FROM cupos c JOIN colegios co ON c.colegio_id = co.id LIMIT 10");
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr><th>ID</th><th>Colegio</th><th>Grado</th><th>Etapa</th><th>Disponibles</th><th>Ocupados</th><th>Total</th></tr>";
        foreach ($cupos as $cupo) {
            echo "<tr>";
            echo "<td>" . $cupo['id'] . "</td>";
            echo "<td>" . htmlspecialchars($cupo['colegio_nombre']) . "</td>";
            echo "<td>" . $cupo['grado'] . "</td>";
            echo "<td>" . $cupo['etapa'] . "</td>";
            echo "<td>" . $cupo['cupos_disponibles'] . "</td>";
            echo "<td>" . $cupo['cupos_ocupados'] . "</td>";
            echo "<td>" . $cupo['cupos_total'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p style='color: orange;'>⚠️ No hay cupos en la base de datos</p>";
        echo "<p>Ejecuta <a href='agregar_cupos_prueba.php'>agregar_cupos_prueba.php</a> para agregar datos de prueba</p>";
    }
    
    // 4. Verificar colegios disponibles
    echo "<h2>4. Colegios disponibles:</h2>";
    $colegios = getRows("SELECT id, nombre, tipo FROM colegios WHERE activo = 1");
    echo "<p><strong>Total de colegios activos:</strong> " . count($colegios) . "</p>";
    
    if (count($colegios) > 0) {
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr><th>ID</th><th>Nombre</th><th>Tipo</th></tr>";
        foreach ($colegios as $colegio) {
            echo "<tr>";
            echo "<td>" . $colegio['id'] . "</td>";
            echo "<td>" . htmlspecialchars($colegio['nombre']) . "</td>";
            echo "<td>" . $colegio['tipo'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
}

echo "<br><a href='index.php' style='padding: 10px 20px; background: #16a34a; color: white; text-decoration: none; border-radius: 5px;'>Volver al Index</a>";
echo "<br><a href='agregar_cupos_prueba.php' style='padding: 10px 20px; background: #2563eb; color: white; text-decoration: none; border-radius: 5px; margin-top: 10px;'>Agregar Cupos de Prueba</a>";
?> 