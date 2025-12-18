<?php
/**
 * EJECUTAR MIGRACIÓN - Agregar usuario_id a preinscripciones
 * Sistema Educa Sincelejo
 */

require_once 'config/database.php';

echo "<h1>🔄 EJECUTAR MIGRACIÓN - Campo usuario_id en preinscripciones</h1>";
echo "<h2>Sistema Educa Sincelejo</h2>";
echo "<hr>";

// Verificar si el campo ya existe
try {
    $pdo = getConnection();

    // Verificar si el campo usuario_id ya existe
    $result = $pdo->query("SHOW COLUMNS FROM preinscripciones LIKE 'usuario_id'");
    $usuarioIdExists = $result->rowCount() > 0;

    if ($usuarioIdExists) {
        echo "<div style='background: #d4edda; border: 1px solid #c3e6cb; border-radius: 0.5rem; padding: 1rem; margin: 1rem 0;'>";
        echo "<h4 style='color: #155724; margin-top: 0;'>✅ Campo usuario_id ya existe</h4>";
        echo "<p>El campo ya está presente en la tabla preinscripciones.</p>";
        echo "</div>";
    } else {
        echo "<div style='background: #fff3cd; border: 1px solid #ffeaa7; border-radius: 0.5rem; padding: 1rem; margin: 1rem 0;'>";
        echo "<h4 style='color: #856404; margin-top: 0;'>⚠️ Campo usuario_id faltante</h4>";
        echo "<p>Ejecutando migración...</p>";
        echo "</div>";

        // Ejecutar la migración
        $sql = file_get_contents(__DIR__ . '/agregar_usuario_id_preinscripciones.sql');

        // Ejecutar cada statement por separado
        $statements = array_filter(array_map('trim', explode(';', $sql)));

        foreach ($statements as $statement) {
            if (!empty($statement) && !preg_match('/^--/', $statement)) {
                try {
                    $pdo->exec($statement);
                    echo "<div style='background: #d1ecf1; border: 1px solid #bee5eb; border-radius: 0.5rem; padding: 0.5rem; margin: 0.5rem 0;'>";
                    echo "<p style='color: #0c5460; margin: 0;'>✅ Ejecutado: " . substr($statement, 0, 50) . "...</p>";
                    echo "</div>";
                } catch (Exception $e) {
                    echo "<div style='background: #f8d7da; border: 1px solid #f5c6cb; border-radius: 0.5rem; padding: 0.5rem; margin: 0.5rem 0;'>";
                    echo "<p style='color: #721c24; margin: 0;'>❌ Error en: " . substr($statement, 0, 50) . "...<br>" . $e->getMessage() . "</p>";
                    echo "</div>";
                }
            }
        }

        // Verificar que se aplicó correctamente
        $result = $pdo->query("SHOW COLUMNS FROM preinscripciones LIKE 'usuario_id'");
        $usuarioIdExistsAfter = $result->rowCount() > 0;

        if ($usuarioIdExistsAfter) {
            echo "<div style='background: #d4edda; border: 1px solid #c3e6cb; border-radius: 0.5rem; padding: 1rem; margin: 1rem 0;'>";
            echo "<h4 style='color: #155724; margin-top: 0;'>✅ Migración completada exitosamente</h4>";
            echo "<p>El campo usuario_id ha sido agregado a la tabla preinscripciones.</p>";
            echo "</div>";
        } else {
            echo "<div style='background: #f8d7da; border: 1px solid #f5c6cb; border-radius: 0.5rem; padding: 1rem; margin: 1rem 0;'>";
            echo "<h4 style='color: #721c24; margin-top: 0;'>❌ Error en la migración</h4>";
            echo "<p>El campo usuario_id no se pudo agregar correctamente.</p>";
            echo "</div>";
        }
    }

} catch (Exception $e) {
    echo "<div style='background: #f8d7da; border: 1px solid #f5c6cb; border-radius: 0.5rem; padding: 1rem; margin: 1rem 0;'>";
    echo "<h4 style='color: #721c24; margin-top: 0;'>❌ Error de conexión a BD</h4>";
    echo "<p>" . $e->getMessage() . "</p>";
    echo "</div>";
}

// Mostrar estructura final de la tabla
echo "<h3>📋 Estructura Final de la Tabla preinscripciones</h3>";
try {
    $pdo = getConnection();
    $result = $pdo->query("DESCRIBE preinscripciones");

    echo "<table style='width: 100%; border-collapse: collapse; margin: 1rem 0;'>";
    echo "<tr style='background: #f8f9fa;'><th style='border: 1px solid #dee2e6; padding: 0.5rem;'>Campo</th><th style='border: 1px solid #dee2e6; padding: 0.5rem;'>Tipo</th><th style='border: 1px solid #dee2e6; padding: 0.5rem;'>Null</th><th style='border: 1px solid #dee2e6; padding: 0.5rem;'>Key</th><th style='border: 1px solid #dee2e6; padding: 0.5rem;'>Default</th></tr>";

    while ($row = $result->fetch(PDO::FETCH_ASSOC)) {
        echo "<tr>";
        echo "<td style='border: 1px solid #dee2e6; padding: 0.5rem;'><code>{$row['Field']}</code></td>";
        echo "<td style='border: 1px solid #dee2e6; padding: 0.5rem;'>{$row['Type']}</td>";
        echo "<td style='border: 1px solid #dee2e6; padding: 0.5rem;'>{$row['Null']}</td>";
        echo "<td style='border: 1px solid #dee2e6; padding: 0.5rem;'>{$row['Key']}</td>";
        echo "<td style='border: 1px solid #dee2e6; padding: 0.5rem;'>{$row['Default']}</td>";
        echo "</tr>";
    }

    echo "</table>";

} catch (Exception $e) {
    echo "<div style='background: #f8d7da; border: 1px solid #f5c6cb; border-radius: 0.5rem; padding: 1rem; margin: 1rem 0;'>";
    echo "<h4 style='color: #721c24; margin-top: 0;'>❌ Error al mostrar estructura</h4>";
    echo "<p>" . $e->getMessage() . "</p>";
    echo "</div>";
}

echo "<hr>";
echo "<h3>📋 Próximos Pasos</h3>";
echo "<div style='background: #f8f9fa; border: 1px solid #dee2e6; border-radius: 0.5rem; padding: 1rem; margin: 1rem 0;'>";
echo "<ol>";
echo "<li><strong>Actualizar funciones:</strong> Modificar las funciones que crean preinscripciones para incluir usuario_id</li>";
echo "<li><strong>Actualizar APIs:</strong> Asegurar que las APIs de preinscripciones manejen el usuario_id correctamente</li>";
echo "<li><strong>Actualizar notificaciones:</strong> Las notificaciones ahora funcionarán para preinscripciones</li>";
echo "<li><strong>Probar sistema:</strong> Crear preinscripciones como usuario autenticado y verificar notificaciones</li>";
echo "</ol>";
echo "</div>";
?>