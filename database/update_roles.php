<?php
require_once __DIR__ . '/../config/database.php';

try {
    // Actualizar la estructura de la tabla usuarios para incluir el rol 'visitante'
    $sql = "ALTER TABLE usuarios MODIFY COLUMN rol ENUM('admin_colegio', 'admin_secretaria', 'visitante') NOT NULL";
    executeQuery($sql);
    
    echo "✅ Estructura de la tabla usuarios actualizada correctamente.\n";
    
    // Verificar si ya existen usuarios visitantes
    $sql = "SELECT COUNT(*) as total FROM usuarios WHERE rol = 'visitante'";
    $result = getRow($sql);
    
    if ($result['total'] == 0) {
        echo "ℹ️ No se encontraron usuarios visitantes existentes.\n";
        echo "Los nuevos usuarios registrados desde la página principal tendrán el rol 'visitante'.\n";
    } else {
        echo "ℹ️ Se encontraron {$result['total']} usuarios visitantes existentes.\n";
    }
    
    echo "\n🎉 Actualización completada exitosamente.\n";
    
} catch (Exception $e) {
    echo "❌ Error durante la actualización: " . $e->getMessage() . "\n";
}
?> 