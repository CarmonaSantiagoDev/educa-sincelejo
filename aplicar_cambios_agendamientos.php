<?php
/**
 * Script para aplicar los cambios necesarios para el sistema de agendamientos
 * Este archivo debe ejecutarse una sola vez para actualizar la base de datos
 */

require_once 'config/database.php';

echo "<h2>🔧 Aplicando Cambios para Sistema de Agendamientos</h2>";

try {
    $pdo = getConnection();
    
    // Verificar si el campo ya existe
    $checkField = "SHOW COLUMNS FROM colegios LIKE 'agendamientos_activos'";
    $fieldExists = $pdo->query($checkField)->fetch();
    
    if ($fieldExists) {
        echo "<p>✅ El campo 'agendamientos_activos' ya existe en la tabla colegios.</p>";
    } else {
        // Agregar el campo agendamientos_activos
        echo "<p>📝 Agregando campo 'agendamientos_activos' a la tabla colegios...</p>";
        $sql = "ALTER TABLE colegios ADD COLUMN agendamientos_activos BOOLEAN DEFAULT TRUE";
        $pdo->exec($sql);
        echo "<p>✅ Campo 'agendamientos_activos' agregado exitosamente.</p>";
        
        // Actualizar colegios existentes
        echo "<p>📝 Actualizando colegios existentes...</p>";
        $sql = "UPDATE colegios SET agendamientos_activos = TRUE WHERE agendamientos_activos IS NULL";
        $affected = $pdo->exec($sql);
        echo "<p>✅ {$affected} colegios actualizados con agendamientos habilitados por defecto.</p>";
        
        // Crear índice para mejorar rendimiento
        echo "<p>📝 Creando índice para mejorar rendimiento...</p>";
        try {
            $sql = "CREATE INDEX idx_colegios_agendamientos_activos ON colegios(agendamientos_activos)";
            $pdo->exec($sql);
            echo "<p>✅ Índice creado exitosamente.</p>";
        } catch (Exception $e) {
            echo "<p>⚠️ El índice ya existe o no se pudo crear: " . $e->getMessage() . "</p>";
        }
    }
    
    // Verificar el estado final
    echo "<h3>📊 Estado Final de la Base de Datos:</h3>";
    $sql = "SELECT id, nombre, agendamientos_activos FROM colegios LIMIT 10";
    $colegios = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr style='background-color: #f0f0f0;'>";
    echo "<th>ID</th><th>Nombre</th><th>Agendamientos Activos</th>";
    echo "</tr>";
    
    foreach ($colegios as $colegio) {
        $estado = $colegio['agendamientos_activos'] ? '✅ Habilitado' : '❌ Deshabilitado';
        echo "<tr>";
        echo "<td>{$colegio['id']}</td>";
        echo "<td>{$colegio['nombre']}</td>";
        echo "<td>{$estado}</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Verificar total de colegios
    $sql = "SELECT COUNT(*) as total FROM colegios";
    $total = $pdo->query($sql)->fetch(PDO::FETCH_ASSOC)['total'];
    
    $sql = "SELECT COUNT(*) as habilitados FROM colegios WHERE agendamientos_activos = 1";
    $habilitados = $pdo->query($sql)->fetch(PDO::FETCH_ASSOC)['habilitados'];
    
    $sql = "SELECT COUNT(*) as deshabilitados FROM colegios WHERE agendamientos_activos = 0";
    $deshabilitados = $pdo->query($sql)->fetch(PDO::FETCH_ASSOC)['deshabilitados'];
    
    echo "<h3>📈 Resumen:</h3>";
    echo "<ul>";
    echo "<li>Total de colegios: <strong>{$total}</strong></li>";
    echo "<li>Agendamientos habilitados: <strong>{$habilitados}</strong></li>";
    echo "<li>Agendamientos deshabilitados: <strong>{$deshabilitados}</strong></li>";
    echo "</ul>";
    
    echo "<h3>🎉 ¡Cambios Aplicados Exitosamente!</h3>";
    echo "<p>El sistema ahora puede controlar qué colegios pueden recibir agendamientos.</p>";
    echo "<p>Puedes acceder a la gestión desde: <strong>admin/gestionar_agendamientos_colegios.php</strong></p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
    echo "<p>Verifica que la base de datos esté funcionando correctamente.</p>";
}

echo "<hr>";
echo "<p><small>Script ejecutado el: " . date('Y-m-d H:i:s') . "</small></p>";
?>
