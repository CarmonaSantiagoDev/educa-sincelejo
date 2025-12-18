<?php
require_once 'config/database.php';

echo "<h1>Ejecutando Cambios en la Base de Datos</h1>";

try {
    $pdo = getConnection();
    
    // Array de campos a agregar
    $campos = [
        'valor_matricula' => 'DECIMAL(10,2) DEFAULT 0.00 COMMENT "Valor de la matrícula en pesos colombianos"',
        'costo_mensual' => 'DECIMAL(10,2) DEFAULT 0.00 COMMENT "Costo mensual en pesos colombianos"',
        'fecha_inicio_inscripcion' => 'DATE NULL COMMENT "Fecha de inicio de inscripciones"',
        'fecha_fin_inscripcion' => 'DATE NULL COMMENT "Fecha de fin de inscripciones"',
        'inscripciones_activas' => 'BOOLEAN DEFAULT TRUE COMMENT "Indica si las inscripciones están activas"'
    ];
    
    foreach ($campos as $campo => $definicion) {
        // Verificar si el campo existe
        $sql = "SELECT COUNT(*) as existe FROM INFORMATION_SCHEMA.COLUMNS 
                WHERE TABLE_SCHEMA = DATABASE() 
                AND TABLE_NAME = 'colegios' 
                AND COLUMN_NAME = ?";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$campo]);
        $resultado = $stmt->fetch();
        
        if ($resultado['existe'] == 0) {
            // Campo no existe, agregarlo
            $sql = "ALTER TABLE colegios ADD COLUMN $campo $definicion";
            $pdo->exec($sql);
            echo "<p style='color: green;'>✅ Campo '$campo' agregado correctamente</p>";
        } else {
            echo "<p style='color: blue;'>ℹ️ Campo '$campo' ya existe</p>";
        }
    }
    
    // Crear índices si no existen
    $indices = [
        'idx_inscripciones_fechas' => '(fecha_inicio_inscripcion, fecha_fin_inscripcion, inscripciones_activas)',
        'idx_colegio_tipo' => '(tipo)',
        'idx_colegio_activo' => '(activo)'
    ];
    
    foreach ($indices as $indice => $columnas) {
        try {
            $sql = "CREATE INDEX $indice ON colegios $columnas";
            $pdo->exec($sql);
            echo "<p style='color: green;'>✅ Índice '$indice' creado correctamente</p>";
        } catch (Exception $e) {
            if (strpos($e->getMessage(), 'Duplicate key name') !== false) {
                echo "<p style='color: blue;'>ℹ️ Índice '$indice' ya existe</p>";
            } else {
                echo "<p style='color: orange;'>⚠️ Error con índice '$indice': " . $e->getMessage() . "</p>";
            }
        }
    }

    // ========================
    // Cambios en tabla CUPOS
    // ========================
    echo "<h2>Actualizando estructura de la tabla cupos</h2>";

    // 1) Agregar columna 'etapa' si no existe
    $sqlCheckEtapa = "SELECT COUNT(*) AS existe FROM INFORMATION_SCHEMA.COLUMNS
                      WHERE TABLE_SCHEMA = DATABASE()
                      AND TABLE_NAME = 'cupos'
                      AND COLUMN_NAME = 'etapa'";
    $stmt = $pdo->query($sqlCheckEtapa);
    $existeEtapa = (int)$stmt->fetch(PDO::FETCH_ASSOC)['existe'] === 1;

    if (!$existeEtapa) {
        try {
            $pdo->exec("ALTER TABLE cupos ADD COLUMN etapa ENUM('Preescolar','Primaria','Secundaria','Media') NULL AFTER colegio_id");
            echo "<p style='color: green;'>✅ Columna 'etapa' agregada a 'cupos'</p>";

            // Migrar datos desde la columna 'grado' cuando contiene etapas
            $pdo->exec("UPDATE cupos SET etapa = CASE LOWER(grado)
                WHEN 'preescolar' THEN 'Preescolar'
                WHEN 'primaria'   THEN 'Primaria'
                WHEN 'secundaria' THEN 'Secundaria'
                WHEN 'media'      THEN 'Media'
                ELSE NULL END");
            echo "<p style='color: green;'>✅ Datos migrados de 'grado' a 'etapa' (cuando aplicaba)</p>";
        } catch (Exception $e) {
            echo "<p style='color: red;'>❌ Error agregando/migrando 'etapa': " . $e->getMessage() . "</p>";
        }
    } else {
        echo "<p style='color: blue;'>ℹ️ Columna 'etapa' ya existe</p>";
    }

    // 2) Modificar tipo de 'grado' a VARCHAR(20) NOT NULL (si no lo es)
    try {
        $stmt = $pdo->query("SELECT DATA_TYPE, COLUMN_TYPE, IS_NULLABLE FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cupos' AND COLUMN_NAME = 'grado'");
        $colInfo = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($colInfo) {
            $needsAlter = !($colInfo['DATA_TYPE'] === 'varchar' && stripos($colInfo['COLUMN_TYPE'], 'varchar(20)') !== false && $colInfo['IS_NULLABLE'] === 'NO');
            if ($needsAlter) {
                $pdo->exec("ALTER TABLE cupos MODIFY grado VARCHAR(20) NOT NULL");
                echo "<p style='color: green;'>✅ Columna 'grado' cambiada a VARCHAR(20) NOT NULL</p>";
            } else {
                echo "<p style='color: blue;'>ℹ️ Columna 'grado' ya es VARCHAR(20) NOT NULL</p>";
            }
        }
    } catch (Exception $e) {
        echo "<p style='color: orange;'>⚠️ No se pudo verificar/modificar 'grado': " . $e->getMessage() . "</p>";
    }

    // 3) Crear índice único (colegio_id, etapa, grado) para upsert
    try {
        $pdo->exec("ALTER TABLE cupos ADD UNIQUE KEY uq_cupos_colegio_etapa_grado (colegio_id, etapa, grado)");
        echo "<p style='color: green;'>✅ Índice único 'uq_cupos_colegio_etapa_grado' creado</p>";
    } catch (Exception $e) {
        if (strpos($e->getMessage(), 'Duplicate key name') !== false) {
            echo "<p style='color: blue;'>ℹ️ Índice único 'uq_cupos_colegio_etapa_grado' ya existe</p>";
        } else {
            echo "<p style='color: orange;'>⚠️ Error creando índice único: " . $e->getMessage() . "</p>";
        }
    }

    // =============================
    // Tablas faltantes necesarias
    // =============================
    echo "<h2>Creando tablas faltantes</h2>";

    // Tabla preinscripciones
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS preinscripciones (
            id INT AUTO_INCREMENT PRIMARY KEY,
            nombre_estudiante VARCHAR(200) NOT NULL,
            documento_estudiante VARCHAR(20) NOT NULL,
            colegio_id INT NOT NULL,
            grado VARCHAR(20) NOT NULL,
            nombre_acudiente VARCHAR(200) NOT NULL,
            telefono_acudiente VARCHAR(20) NOT NULL,
            email_acudiente VARCHAR(100) NOT NULL,
            direccion TEXT NOT NULL,
            documentos JSON NOT NULL,
            observaciones TEXT NULL,
            mensaje_aprobacion TEXT NULL,
            estado ENUM('pendiente','aprobada','rechazada') DEFAULT 'pendiente',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (colegio_id) REFERENCES colegios(id) ON DELETE CASCADE
        )");
        echo "<p style='color: green;'>✅ Tabla 'preinscripciones' lista</p>";
    } catch (Exception $e) {
        echo "<p style='color: orange;'>⚠️ Error creando 'preinscripciones': " . $e->getMessage() . "</p>";
    }

    // Tabla configuracion
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS configuracion (
            id INT AUTO_INCREMENT PRIMARY KEY,
            clave VARCHAR(100) NOT NULL UNIQUE,
            valor TEXT NOT NULL,
            descripcion VARCHAR(255) NULL,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )");
        echo "<p style='color: green;'>✅ Tabla 'configuracion' lista</p>";

        // Seed de contacto_chatbot
        $stmt = $pdo->prepare("INSERT INTO configuracion (clave, valor, descripcion) VALUES (?, ?, ?) 
                                ON DUPLICATE KEY UPDATE valor = VALUES(valor)");
        $stmt->execute([
            'contacto_chatbot',
            'Para más información puedes contactarnos al teléfono (605) 123-4567 o al correo info@matriculas-sincelejo.com',
            'Información de contacto para el chatbot'
        ]);
        echo "<p style='color: green;'>✅ Valor inicial de 'contacto_chatbot' establecido</p>";
    } catch (Exception $e) {
        echo "<p style='color: orange;'>⚠️ Error creando/configurando 'configuracion': " . $e->getMessage() . "</p>";
    }

    // Mostrar estructura final
    echo "<h2>Estructura final de la tabla colegios:</h2>";
    $sql = "DESCRIBE colegios";
    $stmt = $pdo->query($sql);
    $campos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr style='background: #f0f0f0;'>";
    echo "<th>Campo</th>";
    echo "<th>Tipo</th>";
    echo "<th>Null</th>";
    echo "<th>Key</th>";
    echo "<th>Default</th>";
    echo "<th>Extra</th>";
    echo "</tr>";
    
    foreach ($campos as $campo) {
        echo "<tr>";
        echo "<td>" . $campo['Field'] . "</td>";
        echo "<td>" . $campo['Type'] . "</td>";
        echo "<td>" . $campo['Null'] . "</td>";
        echo "<td>" . $campo['Key'] . "</td>";
        echo "<td>" . $campo['Default'] . "</td>";
        echo "<td>" . $campo['Extra'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Mostrar datos de ejemplo
    echo "<h2>Datos de ejemplo de un colegio:</h2>";
    $sql = "SELECT id, nombre, tipo, valor_matricula, costo_mensual, fecha_inicio_inscripcion, fecha_fin_inscripcion, inscripciones_activas FROM colegios LIMIT 1";
    $stmt = $pdo->query($sql);
    $colegio = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($colegio) {
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr style='background: #f0f0f0;'>";
        echo "<th>Campo</th>";
        echo "<th>Valor</th>";
        echo "</tr>";
        
        foreach ($colegio as $campo => $valor) {
            echo "<tr>";
            echo "<td>" . $campo . "</td>";
            echo "<td>" . (is_null($valor) ? 'NULL' : htmlspecialchars($valor)) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
    echo "<h2>✅ Cambios completados exitosamente</h2>";
    echo "<p><a href='dashboard_visitante_colegios.php' target='_blank'>🔗 Ver colegios con nueva información</a></p>";
    echo "<p><a href='admin/gestionar_fechas_inscripcion.php' target='_blank'>🔗 Gestionar fechas de inscripción</a></p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
}
?> 