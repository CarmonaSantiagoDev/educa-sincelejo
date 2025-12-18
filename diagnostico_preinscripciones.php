<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

echo "<h1>🔍 Diagnóstico de Preinscripciones</h1>";

// Verificar estructura de la tabla
echo "<h2>📋 Estructura de la Tabla</h2>";
$pdo = getConnection();
if ($pdo) {
    try {
        $stmt = $pdo->query("DESCRIBE preinscripciones");
        $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr><th>Campo</th><th>Tipo</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
        foreach ($columns as $column) {
            echo "<tr>";
            echo "<td>{$column['Field']}</td>";
            echo "<td>{$column['Type']}</td>";
            echo "<td>{$column['Null']}</td>";
            echo "<td>{$column['Key']}</td>";
            echo "<td>{$column['Default']}</td>";
            echo "<td>{$column['Extra']}</td>";
            echo "</tr>";
        }
        echo "</table>";
    } catch (Exception $e) {
        echo "<p>❌ Error obteniendo estructura: " . $e->getMessage() . "</p>";
    }
}

// Verificar datos actuales
echo "<h2>📊 Datos Actuales</h2>";
try {
    $sql = "SELECT COUNT(*) as total FROM preinscripciones";
    $result = getRow($sql);
    echo "<p><strong>Total de preinscripciones:</strong> {$result['total']}</p>";
    
    $sql = "SELECT estado, COUNT(*) as cantidad FROM preinscripciones GROUP BY estado";
    $estados = getRows($sql);
    echo "<p><strong>Por estado:</strong></p>";
    echo "<ul>";
    foreach ($estados as $estado) {
        echo "<li>{$estado['estado']}: {$estado['cantidad']}</li>";
    }
    echo "</ul>";
    
    $sql = "SELECT grado, COUNT(*) as cantidad FROM preinscripciones GROUP BY grado";
    $grados = getRows($sql);
    echo "<p><strong>Por grado:</strong></p>";
    echo "<ul>";
    foreach ($grados as $grado) {
        echo "<li>{$grado['grado']}: {$grado['cantidad']}</li>";
    }
    echo "</ul>";
    
} catch (Exception $e) {
    echo "<p>❌ Error consultando datos: " . $e->getMessage() . "</p>";
}

// Verificar si hay problemas con los grados
echo "<h2>🔍 Problema de Grados</h2>";
echo "<p>El problema principal es que la tabla está definida con:</p>";
echo "<ul>";
echo "<li><strong>Definición actual:</strong> ENUM('preescolar', 'primaria', 'secundaria', 'media')</li>";
echo "<li><strong>Valores que se están usando:</strong> 'Transición', '1', '2', '3', etc.</li>";
echo "</ul>";

echo "<p>Esto causa que las preinscripciones no se inserten correctamente.</p>";

// Proponer solución
echo "<h2>🛠️ Solución</h2>";
echo "<p>Necesitamos actualizar la estructura de la tabla para permitir los grados correctos:</p>";

echo "<h3>Opción 1: Actualizar la tabla (Recomendado)</h3>";
echo "<pre>";
echo "ALTER TABLE preinscripciones MODIFY COLUMN grado VARCHAR(20) NOT NULL;";
echo "</pre>";

echo "<h3>Opción 2: Usar los valores del ENUM</h3>";
echo "<p>Cambiar en el código para usar: 'preescolar', 'primaria', 'secundaria', 'media'</p>";

// Botón para aplicar la solución
echo "<h2>⚡ Aplicar Solución</h2>";
echo "<form method='post'>";
echo "<button type='submit' name='fix_grados' style='background: #007bff; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer;'>";
echo "🔧 Arreglar Estructura de Grados";
echo "</button>";
echo "</form>";

// Procesar la solución
if (isset($_POST['fix_grados'])) {
    echo "<h3>🔄 Aplicando solución...</h3>";
    try {
        $sql = "ALTER TABLE preinscripciones MODIFY COLUMN grado VARCHAR(20) NOT NULL";
        $result = executeQuery($sql);
        
        if ($result) {
            echo "<p style='color: green;'>✅ Estructura de tabla actualizada correctamente</p>";
            echo "<p>Ahora la tabla acepta cualquier valor de grado como 'Transición', '1', '2', etc.</p>";
        } else {
            echo "<p style='color: red;'>❌ Error actualizando la tabla</p>";
        }
    } catch (Exception $e) {
        echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
    }
}

// Verificar después de la corrección
if (isset($_POST['fix_grados'])) {
    echo "<h3>✅ Verificación después de la corrección</h3>";
    try {
        $stmt = $pdo->query("DESCRIBE preinscripciones");
        $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($columns as $column) {
            if ($column['Field'] === 'grado') {
                echo "<p><strong>Campo grado actualizado a:</strong> {$column['Type']}</p>";
                break;
            }
        }
    } catch (Exception $e) {
        echo "<p>❌ Error en verificación: " . $e->getMessage() . "</p>";
    }
}

echo "<h2>🧪 Probar Preinscripción</h2>";
echo "<p><a href='test_api_simple.php' style='background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Probar API</a></p>";
echo "<p><a href='verificar_preinscripciones.php' style='background: #17a2b8; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Ver Preinscripciones</a></p>";
echo "<p><a href='index.php' style='background: #6c757d; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Volver al Inicio</a></p>";
?>
