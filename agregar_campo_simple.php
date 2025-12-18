<?php
require_once 'config/database.php';

try {
    $pdo = getConnection();

    echo "Verificando campo usuario_id en preinscripciones...\n";

    // Verificar si ya existe
    $result = $pdo->query("SHOW COLUMNS FROM preinscripciones LIKE 'usuario_id'");
    $exists = $result->rowCount() > 0;

    if ($exists) {
        echo "✅ El campo usuario_id ya existe en preinscripciones\n";
    } else {
        echo "Agregando campo usuario_id...\n";

        // Agregar el campo
        $pdo->exec("ALTER TABLE preinscripciones ADD COLUMN usuario_id INT NULL AFTER email_acudiente");

        // Agregar clave foránea
        $pdo->exec("ALTER TABLE preinscripciones ADD CONSTRAINT fk_preinscripciones_usuario_id FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL");

        // Crear índice
        $pdo->exec("CREATE INDEX idx_preinscripciones_usuario_id ON preinscripciones(usuario_id)");

        echo "✅ Campo usuario_id agregado exitosamente\n";

        // Verificar
        $result = $pdo->query("SHOW COLUMNS FROM preinscripciones LIKE 'usuario_id'");
        $existsAfter = $result->rowCount() > 0;

        if ($existsAfter) {
            echo "✅ Verificación exitosa: campo agregado correctamente\n";
        } else {
            echo "❌ Error: campo no se agregó correctamente\n";
        }
    }

    // Mostrar estructura final
    echo "\nEstructura final de preinscripciones:\n";
    $result = $pdo->query("DESCRIBE preinscripciones");
    while ($row = $result->fetch(PDO::FETCH_ASSOC)) {
        echo "- {$row['Field']}: {$row['Type']} ({$row['Null']}) [{$row['Key']}]\n";
    }

} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}
?>