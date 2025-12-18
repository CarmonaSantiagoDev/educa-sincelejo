<?php
require_once 'config/database.php';

try {
    // Crear tabla de configuración
    $sql = "CREATE TABLE IF NOT EXISTS `configuracion` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `clave` varchar(100) NOT NULL,
        `valor` text NOT NULL,
        `descripcion` varchar(255) DEFAULT NULL,
        `fecha_creacion` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
        `fecha_actualizacion` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        UNIQUE KEY `clave` (`clave`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    
    $result = executeQuery($sql);
    
    if ($result) {
        echo "✅ Tabla de configuración creada exitosamente.<br>";
        
        // Insertar configuración inicial del chatbot
        $sql = "INSERT INTO `configuracion` (`clave`, `valor`, `descripcion`) VALUES
        ('contacto_chatbot', 'Para más información puedes contactarnos al teléfono (605) 123-4567 o al correo info@matriculas-sincelejo.com', 'Información de contacto para el chatbot')
        ON DUPLICATE KEY UPDATE `valor` = VALUES(`valor`)";
        
        $result = executeQuery($sql);
        
        if ($result) {
            echo "✅ Configuración inicial del chatbot insertada exitosamente.<br>";
            echo "<br>🎉 ¡Todo listo! Ahora puedes configurar el chatbot desde el panel de administración.<br>";
            echo "<a href='admin/configurar_chatbot.php'>Ir a Configurar Chatbot</a>";
        } else {
            echo "❌ Error al insertar la configuración inicial del chatbot.<br>";
        }
    } else {
        echo "❌ Error al crear la tabla de configuración.<br>";
    }
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage();
}
?> 