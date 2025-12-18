<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

echo "<h1>🔍 Verificación de Campos de Costos</h1>";

try {
    $pdo = getConnection();
    
    // 1. Verificar si los campos existen
    echo "<h2>1. Verificar existencia de campos:</h2>";
    
    $sql = "SHOW COLUMNS FROM colegios LIKE 'valor_matricula'";
    $result = $pdo->query($sql);
    $existeValorMatricula = $result->rowCount() > 0;
    
    $sql = "SHOW COLUMNS FROM colegios LIKE 'costo_mensual'";
    $result = $pdo->query($sql);
    $existeCostoMensual = $result->rowCount() > 0;
    
    echo "<p><strong>Campo valor_matricula:</strong> " . ($existeValorMatricula ? "✅ Existe" : "❌ No existe") . "</p>";
    echo "<p><strong>Campo costo_mensual:</strong> " . ($existeCostoMensual ? "✅ Existe" : "❌ No existe") . "</p>";
    
    // Si no existen los campos, mostrar instrucciones
    if (!$existeValorMatricula || !$existeCostoMensual) {
        echo "<div style='background: #fef3c7; border: 1px solid #f59e0b; padding: 1rem; border-radius: 0.5rem; margin: 1rem 0;'>";
        echo "<h3>⚠️ Campos de costos no existen</h3>";
        echo "<p>Los campos de costos no están en la base de datos. Necesitas:</p>";
        echo "<ol>";
        echo "<li>Ir a <a href='aplicar_cambios_costos.php'>aplicar_cambios_costos.php</a></li>";
        echo "<li>Hacer clic en 'Aplicar Cambios'</li>";
        echo "<li>Volver aquí para verificar</li>";
        echo "</ol>";
        echo "</div>";
    }
    
    // 2. Verificar colegios privados con costos
    echo "<h2>2. Colegios privados con información de costos:</h2>";
    
    if ($existeValorMatricula && $existeCostoMensual) {
        $sql = "SELECT id, nombre, tipo, valor_matricula, costo_mensual FROM colegios WHERE tipo = 'privado' AND (valor_matricula IS NOT NULL OR costo_mensual IS NOT NULL)";
        $colegiosConCostos = getRows($sql);
        
        if (count($colegiosConCostos) > 0) {
            echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
            echo "<tr><th>ID</th><th>Nombre</th><th>Valor Matrícula</th><th>Costo Mensual</th></tr>";
            foreach ($colegiosConCostos as $colegio) {
                echo "<tr>";
                echo "<td>" . $colegio['id'] . "</td>";
                echo "<td>" . htmlspecialchars($colegio['nombre']) . "</td>";
                echo "<td>" . ($colegio['valor_matricula'] ? '$' . number_format($colegio['valor_matricula'], 0, ',', '.') : 'No definido') . "</td>";
                echo "<td>" . ($colegio['costo_mensual'] ? '$' . number_format($colegio['costo_mensual'], 0, ',', '.') : 'No definido') . "</td>";
                echo "</tr>";
            }
            echo "</table>";
        } else {
            echo "<p style='color: orange;'>⚠️ No hay colegios privados con información de costos</p>";
        }
    }
    
    // 3. Verificar todos los colegios privados
    echo "<h2>3. Todos los colegios privados:</h2>";
    $sql = "SELECT id, nombre, tipo, valor_matricula, costo_mensual FROM colegios WHERE tipo = 'privado'";
    $todosPrivados = getRows($sql);
    
    if (count($todosPrivados) > 0) {
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr><th>ID</th><th>Nombre</th><th>Valor Matrícula</th><th>Costo Mensual</th></tr>";
        foreach ($todosPrivados as $colegio) {
            echo "<tr>";
            echo "<td>" . $colegio['id'] . "</td>";
            echo "<td>" . htmlspecialchars($colegio['nombre']) . "</td>";
            echo "<td>" . ($colegio['valor_matricula'] ? '$' . number_format($colegio['valor_matricula'], 0, ',', '.') : 'NULL') . "</td>";
            echo "<td>" . ($colegio['costo_mensual'] ? '$' . number_format($colegio['costo_mensual'], 0, ',', '.') : 'NULL') . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p style='color: red;'>❌ No hay colegios privados en la base de datos</p>";
    }
    
    // 4. Probar función getColegios
    echo "<h2>4. Prueba de función getColegios():</h2>";
    $colegios = getColegios();
    $colegiosPrivados = array_filter($colegios, function($c) { return $c['tipo'] === 'privado'; });
    
    echo "<p>Total de colegios: " . count($colegios) . "</p>";
    echo "<p>Colegios privados: " . count($colegiosPrivados) . "</p>";
    
    if (count($colegiosPrivados) > 0) {
        echo "<h3>Primer colegio privado de getColegios():</h3>";
        $primerPrivado = array_values($colegiosPrivados)[0];
        echo "<pre>" . print_r($primerPrivado, true) . "</pre>";
        
        // Verificar específicamente los campos de costos
        echo "<h3>Verificación de campos de costos:</h3>";
        echo "<p><strong>valor_matricula:</strong> " . (isset($primerPrivado['valor_matricula']) ? $primerPrivado['valor_matricula'] : 'NO EXISTE') . "</p>";
        echo "<p><strong>costo_mensual:</strong> " . (isset($primerPrivado['costo_mensual']) ? $primerPrivado['costo_mensual'] : 'NO EXISTE') . "</p>";
    }
    
    // 5. Verificar estructura completa de la tabla
    echo "<h2>5. Estructura completa de la tabla colegios:</h2>";
    $sql = "DESCRIBE colegios";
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
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
}

echo "<br><a href='index.php'>Volver al Index</a>";
echo "<br><a href='aplicar_cambios_costos.php'>Aplicar Cambios de Costos</a>";
?> 