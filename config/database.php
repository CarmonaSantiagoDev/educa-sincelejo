<?php
// Configuración de la base de datos para WAMP Server
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'matriculas_sincelejo');

// Crear conexión
function getConnection() {
    try {
        $pdo = new PDO(
            "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
            DB_USER,
            DB_PASS,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false
            ]
        );
        return $pdo;
    } catch (PDOException $e) {
        error_log("Error de conexión a la base de datos: " . $e->getMessage());
        return false;
    }
}

// Función para ejecutar consultas
function executeQuery($sql, $params = []) {
    try {
        $pdo = getConnection();
        if (!$pdo) {
            return false;
        }
        $stmt = $pdo->prepare($sql);
        $result = $stmt->execute($params);
        return $result ? $stmt : false;
    } catch (PDOException $e) {
        error_log("Error en executeQuery: " . $e->getMessage());
        return false;
    }
}

// Función para obtener una fila
function getRow($sql, $params = []) {
    $stmt = executeQuery($sql, $params);
    if ($stmt === false) {
        return null;
    }
    return $stmt->fetch();
}

// Función para obtener múltiples filas
function getRows($sql, $params = []) {
    $stmt = executeQuery($sql, $params);
    if ($stmt === false) {
        return [];
    }
    return $stmt->fetchAll();
}

// Función para insertar y obtener el ID
function insertAndGetId($sql, $params = []) {
    try {
        $pdo = getConnection();
        if (!$pdo) {
            return false;
        }
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $pdo->lastInsertId();
    } catch (PDOException $e) {
        error_log("Error en insertAndGetId: " . $e->getMessage());
        return false;
    }
}

// Función para verificar si la tabla existe
function tableExists($tableName) {
    $sql = "SHOW TABLES LIKE ?";
    $result = getRow($sql, [$tableName]);
    return !empty($result);
}

// Función para crear las tablas si no existen
function createTablesIfNotExist() {
    $pdo = getConnection();
    
    // Tabla de usuarios (administradores)
    $sql_users = "CREATE TABLE IF NOT EXISTS usuarios (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        email VARCHAR(100) UNIQUE NOT NULL,
        nombre VARCHAR(100) NOT NULL,
        rol ENUM('admin_colegio', 'admin_secretaria', 'visitante') NOT NULL,
        colegio_id INT NULL,
        activo BOOLEAN DEFAULT TRUE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";
    
    // Tabla de colegios
    $sql_colegios = "CREATE TABLE IF NOT EXISTS colegios (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nombre VARCHAR(200) NOT NULL,
        tipo ENUM('publico', 'privado') NOT NULL,
        direccion TEXT NOT NULL,
        telefono VARCHAR(20),
        email VARCHAR(100),
        zona VARCHAR(50),
        jornada ENUM('mañana', 'tarde', 'completa') NOT NULL,
        calendario ENUM('A', 'B') NOT NULL,
        niveles_educativos JSON,
        descripcion TEXT,
        imagen VARCHAR(255),
        activo BOOLEAN DEFAULT TRUE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";
    
    // Tabla de cupos
    $sql_cupos = "CREATE TABLE IF NOT EXISTS cupos (
        id INT AUTO_INCREMENT PRIMARY KEY,
        colegio_id INT NOT NULL,
        grado ENUM('preescolar', 'primaria', 'secundaria', 'media') NOT NULL,
        cupos_disponibles INT DEFAULT 0,
        cupos_ocupados INT DEFAULT 0,
        cupos_total INT DEFAULT 0,
        fecha_actualizacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (colegio_id) REFERENCES colegios(id) ON DELETE CASCADE
    )";
    
    // Tabla de agendamientos
    $sql_agendamientos = "CREATE TABLE IF NOT EXISTS agendamientos (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nombre_estudiante VARCHAR(200) NOT NULL,
        documento_estudiante VARCHAR(20) NOT NULL,
        colegio_id INT NOT NULL,
        grado VARCHAR(20) NOT NULL,
        nombre_acudiente VARCHAR(200) NOT NULL,
        telefono_acudiente VARCHAR(20) NOT NULL,
        email_acudiente VARCHAR(100) NOT NULL,
        direccion TEXT NOT NULL,
        fecha_visita DATE NOT NULL,
        hora_visita TIME NOT NULL,
        observaciones TEXT,
        estado ENUM('pendiente', 'aprobada', 'rechazada', 'confirmado', 'cancelado', 'aceptado_usuario', 'rechazado_usuario') DEFAULT 'pendiente',
        mensaje_confirmacion TEXT NULL,
        fecha_solicitud TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        fecha_revision TIMESTAMP NULL,
        admin_revisor_id INT NULL,
        usuario_id INT NULL,
        FOREIGN KEY (colegio_id) REFERENCES colegios(id) ON DELETE CASCADE,
        FOREIGN KEY (admin_revisor_id) REFERENCES usuarios(id) ON DELETE SET NULL,
        FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL
    )";
    
    // Tabla de calificaciones y opiniones
    $sql_calificaciones = "CREATE TABLE IF NOT EXISTS calificaciones (
        id INT AUTO_INCREMENT PRIMARY KEY,
        colegio_id INT NOT NULL,
        nombre_usuario VARCHAR(100) NOT NULL,
        calificacion INT NOT NULL CHECK (calificacion >= 1 AND calificacion <= 5),
        comentario TEXT,
        fecha_calificacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (colegio_id) REFERENCES colegios(id) ON DELETE CASCADE
    )";
    
    try {
        $pdo->exec($sql_users);
        $pdo->exec($sql_colegios);
        $pdo->exec($sql_cupos);
        $pdo->exec($sql_agendamientos);
        $pdo->exec($sql_calificaciones);
        
        // echo "✅ Tablas creadas correctamente\n";
    } catch (PDOException $e) {
        // echo "❌ Error creando tablas: " . $e->getMessage() . "\n";
    }
}

// Crear tablas al incluir este archivo
createTablesIfNotExist();
?> 