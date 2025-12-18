<?php
require_once 'config/database.php';

try {
    $conn = new PDO("mysql:host=localhost;dbname=matriculas_sincelejo", "root", "");
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // 1. Add usuario_id if it doesn't exist
    try {
        $conn->exec("ALTER TABLE preinscripciones ADD COLUMN usuario_id INT NULL DEFAULT NULL AFTER colegio_id");
        echo "Columna usuario_id agregada correctamente.\n";
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), "Duplicate column") !== false) {
            echo "La columna usuario_id ya existe.\n";
        } else {
            throw $e;
        }
    }
    
    // 2. Add fecha_visita if it doesn't exist
    try {
        $conn->exec("ALTER TABLE preinscripciones ADD COLUMN fecha_visita DATE NULL DEFAULT NULL AFTER fecha_solicitud");
        echo "Columna fecha_visita agregada correctamente.\n";
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), "Duplicate column") !== false) {
            echo "La columna fecha_visita ya existe.\n";
        } else {
            throw $e;
        }
    }

    // 3. Add hora_visita if it doesn't exist
    try {
        $conn->exec("ALTER TABLE preinscripciones ADD COLUMN hora_visita TIME NULL DEFAULT NULL AFTER fecha_visita");
        echo "Columna hora_visita agregada correctamente.\n";
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), "Duplicate column") !== false) {
            echo "La columna hora_visita ya existe.\n";
        } else {
            throw $e;
        }
    }
    
    // 4. Add foreign key for usuario_id
    try {
        $conn->exec("ALTER TABLE preinscripciones ADD CONSTRAINT fk_preinscripciones_usuarios FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL");
        echo "Foreign key para usuario_id agregada correctamente.\n";
    } catch (PDOException $e) {
        // Ignorar si ya existe o si falla por datos existentes (aunque es nullable)
        echo "Nota sobre FK: " . $e->getMessage() . "\n";
    }

    echo "Actualización de base de datos completada.";

} catch(PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>
