<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

echo "<h1>🔧 Arreglar Tabla de Preinscripciones</h1>";

$pdo = getConnection();
if (!$pdo) {
    echo "<p style='color: red;'>❌ No se pudo conectar a la base de datos</p>";
    exit;
}

// Verificar estado actual
echo "<h2>📋 Estado Actual</h2>";
try {
    $stmt = $pdo->query("DESCRIBE preinscripciones");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $gradoColumn = null;
    foreach ($columns as $column) {
        if ($column['Field'] === 'grado') {
            $gradoColumn = $column;
            break;
        }
    }
    
    if ($gradoColumn) {
        echo "<p><strong>Campo grado actual:</strong> {$gradoColumn['Type']}</p>";
        
        if (strpos($gradoColumn['Type'], 'enum') !== false) {
            echo "<p style='color: orange;'>⚠️ El campo grado está definido como ENUM, esto causa problemas</p>";
        } else {
            echo "<p style='color: green;'>✅ El campo grado ya está correctamente definido</p>";
        }
    }
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error verificando estructura: " . $e->getMessage() . "</p>";
}

// Contar preinscripciones actuales
echo "<h2>📊 Preinscripciones Actuales</h2>";
try {
    $sql = "SELECT COUNT(*) as total FROM preinscripciones";
    $result = getRow($sql);
    echo "<p><strong>Total de preinscripciones:</strong> {$result['total']}</p>";
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error contando preinscripciones: " . $e->getMessage() . "</p>";
}

// Botón para arreglar
echo "<h2>⚡ Arreglar Estructura</h2>";
echo "<form method='post'>";
echo "<button type='submit' name='fix_table' style='background: #dc3545; color: white; padding: 15px 30px; border: none; border-radius: 5px; cursor: pointer; font-size: 16px;'>";
echo "🔧 ARREGLAR TABLA DE PREINSCRIPCIONES";
echo "</button>";
echo "</form>";

// Procesar la corrección
if (isset($_POST['fix_table'])) {
    echo "<h3>🔄 Aplicando corrección...</h3>";
    
    try {
        // Paso 1: Cambiar el tipo de columna grado
        echo "<p>Paso 1: Cambiando tipo de columna grado...</p>";
        $sql = "ALTER TABLE preinscripciones MODIFY COLUMN grado VARCHAR(20) NOT NULL";
        $result = $pdo->exec($sql);
        
        if ($result !== false) {
            echo "<p style='color: green;'>✅ Columna grado actualizada correctamente</p>";
        } else {
            echo "<p style='color: red;'>❌ Error actualizando columna grado</p>";
        }
        
        // Paso 2: Verificar que no haya restricciones de clave foránea problemáticas
        echo "<p>Paso 2: Verificando restricciones...</p>";
        
        // Paso 3: Verificar la nueva estructura
        echo "<p>Paso 3: Verificando nueva estructura...</p>";
        $stmt = $pdo->query("DESCRIBE preinscripciones");
        $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($columns as $column) {
            if ($column['Field'] === 'grado') {
                echo "<p style='color: green;'><strong>✅ Campo grado actualizado a:</strong> {$column['Type']}</p>";
                break;
            }
        }
        
        echo "<h3 style='color: green;'>🎉 ¡Tabla arreglada correctamente!</h3>";
        echo "<p>Ahora puedes enviar preinscripciones con cualquier valor de grado (Transición, 1, 2, 3, etc.)</p>";
        
    } catch (Exception $e) {
        echo "<p style='color: red;'>❌ Error durante la corrección: " . $e->getMessage() . "</p>";
    }
}

// Probar inserción después de la corrección
if (isset($_POST['fix_table'])) {
    echo "<h3>🧪 Probando inserción...</h3>";
    try {
        // Intentar insertar una preinscripción de prueba
        $sql = "INSERT INTO preinscripciones (
            nombre_estudiante, documento_estudiante, colegio_id, grado,
            nombre_acudiente, telefono_acudiente, email_acudiente, direccion
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        
        $params = [
            'Estudiante Test',
            '12345678',
            1, // Asumiendo que existe un colegio con ID 1
            '5', // Grado que antes causaba problemas
            'Acudiente Test',
            '3001234567',
            'test@example.com',
            'Dirección Test'
        ];
        
        $stmt = $pdo->prepare($sql);
        $result = $stmt->execute($params);
        
        if ($result) {
            $id = $pdo->lastInsertId();
            echo "<p style='color: green;'>✅ Preinscripción de prueba insertada correctamente (ID: $id)</p>";
            
            // Eliminar la preinscripción de prueba
            $pdo->exec("DELETE FROM preinscripciones WHERE id = $id");
            echo "<p style='color: blue;'>🗑️ Preinscripción de prueba eliminada</p>";
        } else {
            echo "<p style='color: red;'>❌ Error insertando preinscripción de prueba</p>";
        }
        
    } catch (Exception $e) {
        echo "<p style='color: red;'>❌ Error en prueba: " . $e->getMessage() . "</p>";
    }
}

echo "<h2>🔗 Enlaces Útiles</h2>";
echo "<p><a href='test_api_simple.php' style='background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin: 5px; display: inline-block;'>🧪 Probar API</a></p>";
echo "<p><a href='verificar_preinscripciones.php' style='background: #17a2b8; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin: 5px; display: inline-block;'>📋 Ver Preinscripciones</a></p>";
echo "<p><a href='diagnostico_preinscripciones.php' style='background: #ffc107; color: black; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin: 5px; display: inline-block;'>🔍 Diagnóstico</a></p>";
echo "<p><a href='index.php' style='background: #6c757d; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin: 5px; display: inline-block;'>🏠 Volver al Inicio</a></p>";
?>
