<?php
/**
 * EJECUTAR MIGRACIÓN - Agregar campo last_login
 * Script para actualizar la estructura de la base de datos
 */

require_once 'config/database.php';

echo "<h1>🔄 EJECUTAR MIGRACIÓN - Campo last_login</h1>";
echo "<h2>Sistema Educa Sincelejo</h2>";
echo "<hr>";

// Verificar si el campo ya existe
try {
    $pdo = getConnection();

    // Verificar si el campo last_login existe
    $result = $pdo->query("SHOW COLUMNS FROM usuarios LIKE 'last_login'");
    $exists = $result->rowCount() > 0;

    if ($exists) {
        echo "<div style='background: #d1ecf1; border: 1px solid #bee5eb; border-radius: 0.5rem; padding: 1rem; margin: 1rem 0;'>";
        echo "<h4 style='color: #0c5460; margin-top: 0;'>✅ Campo last_login ya existe</h4>";
        echo "<p>El campo ya está presente en la tabla usuarios.</p>";
        echo "</div>";
    } else {
        // Agregar el campo
        echo "<div style='background: #fff3cd; border: 1px solid #ffeaa7; border-radius: 0.5rem; padding: 1rem; margin: 1rem 0;'>";
        echo "<h4 style='color: #856404; margin-top: 0;'>🔄 Agregando campo last_login...</h4>";
        echo "</div>";

        $sql = "ALTER TABLE usuarios ADD COLUMN last_login TIMESTAMP NULL AFTER updated_at";
        $pdo->exec($sql);

        // Crear índice
        $sqlIndex = "CREATE INDEX idx_usuarios_last_login ON usuarios(last_login)";
        $pdo->exec($sqlIndex);

        echo "<div style='background: #d4edda; border: 1px solid #c3e6cb; border-radius: 0.5rem; padding: 1rem; margin: 1rem 0;'>";
        echo "<h4 style='color: #155724; margin-top: 0;'>✅ Migración completada exitosamente</h4>";
        echo "<p>Se agregó el campo <code>last_login</code> a la tabla usuarios.</p>";
        echo "<p>Se creó el índice <code>idx_usuarios_last_login</code> para optimizar consultas.</p>";
        echo "</div>";
    }

    // Verificar estructura final
    echo "<h3>📋 Estructura Final de la Tabla usuarios</h3>";
    $result = $pdo->query("DESCRIBE usuarios");
    $columns = $result->fetchAll(PDO::FETCH_ASSOC);

    echo "<table style='width: 100%; border-collapse: collapse; margin: 1rem 0;'>";
    echo "<tr style='background: #f8f9fa;'><th style='border: 1px solid #dee2e6; padding: 0.5rem;'>Campo</th><th style='border: 1px solid #dee2e6; padding: 0.5rem;'>Tipo</th><th style='border: 1px solid #dee2e6; padding: 0.5rem;'>Null</th><th style='border: 1px solid #dee2e6; padding: 0.5rem;'>Default</th></tr>";

    foreach ($columns as $column) {
        echo "<tr>";
        echo "<td style='border: 1px solid #dee2e6; padding: 0.5rem;'><code>{$column['Field']}</code></td>";
        echo "<td style='border: 1px solid #dee2e6; padding: 0.5rem;'>{$column['Type']}</td>";
        echo "<td style='border: 1px solid #dee2e6; padding: 0.5rem;'>{$column['Null']}</td>";
        echo "<td style='border: 1px solid #dee2e6; padding: 0.5rem;'>{$column['Default']}</td>";
        echo "</tr>";
    }

    echo "</table>";

} catch (Exception $e) {
    echo "<div style='background: #f8d7da; border: 1px solid #f5c6cb; border-radius: 0.5rem; padding: 1rem; margin: 1rem 0;'>";
    echo "<h4 style='color: #721c24; margin-top: 0;'>❌ Error en la migración</h4>";
    echo "<p>" . $e->getMessage() . "</p>";
    echo "</div>";
}

echo "<hr>";
echo "<h3>📋 Próximos Pasos</h3>";
echo "<div style='background: #f8f9fa; border: 1px solid #dee2e6; border-radius: 0.5rem; padding: 1rem; margin: 1rem 0;'>";
echo "<ol>";
echo "<li><strong>Probar el login:</strong> Inicia sesión como visitante para verificar que se registra el last_login</li>";
echo "<li><strong>Verificar dashboard:</strong> El campo 'Última sesión' debería mostrar la hora correcta</li>";
echo "<li><strong>Probar notificaciones:</strong> Las notificaciones deberían aparecer en el dashboard</li>";
echo "</ol>";
echo "</div>";
?>