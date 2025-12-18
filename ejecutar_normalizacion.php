<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

header('Content-Type: text/html; charset=UTF-8');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Normalización de Base de Datos</title>
    <style>
        body { font-family: monospace; padding: 20px; background: #1a1a1a; color: #0f0; }
        .success { color: #0f0; }
        .error { color: #f00; }
        .info { color: #0ff; }
    </style>
</head>
<body>
    <h1>Ejecutando Normalización...</h1>
<?php

try {
    $pdo = getConnection();
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Leer el archivo SQL
    $sqlFile = 'normalizar_bd.sql';
    if (!file_exists($sqlFile)) {
        throw new Exception("El archivo $sqlFile no existe.");
    }
    
    $sqlContent = file_get_contents($sqlFile);
    
    // Separar sentencias (esto es básico, asume ; al final de línea)
    // Para ser más robusto, leemos sentencia por sentencia o ejecutamos todo si el driver lo permite.
    // PDO no soporta múltiples sentencias en una llamada prepare/execute de forma estándar confiable en todos los drivers
    // pero MySQL suele permitirlo. Sin embargo, para control de errores, dividiremos.
    
    // Remover comentarios simples
    $sqlContent = preg_replace('/^--.*$/m', '', $sqlContent);
    // Eliminar saltos de línea vacíos
    $sqlContent = preg_replace('/^\s*$/m', '', $sqlContent);
    
    $statements = explode(';', $sqlContent);
    
    foreach ($statements as $statement) {
        $statement = trim($statement);
        if (empty($statement)) continue;
        
        try {
            echo "<p class='info'>Ejecutando: " . substr($statement, 0, 100) . "...</p>";
            $pdo->exec($statement);
            echo "<p class='success'>OK</p>";
        } catch (PDOException $e) {
            // Ignorar errores de "Duplicate key" o "Column already exists" si son benignos
            // Pero "Key column '...' doesn't exist" es crítico.
            // "Duplicate entry" podría ser por constraints.
            
            // Si el error es "Duplicate column name", lo ignoramos
            if (strpos($e->getMessage(), "Duplicate column name") !== false) {
                 echo "<p class='info'>Columna ya existe (Ignorado).</p>";
            } 
            // Si el error es "Duplicate key name", lo ignoramos
            elseif (strpos($e->getMessage(), "Duplicate key name") !== false || strpos($e->getMessage(), "already exists") !== false) {
                 echo "<p class='info'>Llave/Constraint ya existe (Ignorado).</p>";
            }
            else {
                echo "<p class='error'>Error: " . $e->getMessage() . "</p>";
            }
        }
    }
    
    echo "<h2>Proceso Finalizado.</h2>";
    echo "<p>Verificando estado de tablas...</p>";
    
    $tables = ['agendamientos', 'colegios', 'usuarios', 'cupos', 'calificaciones'];
    foreach ($tables as $table) {
        $stmt = $pdo->query("SHOW TABLE STATUS LIKE '$table'");
        $status = $stmt->fetch(PDO::FETCH_ASSOC);
        echo "<p>Tabla <strong>$table</strong>: Motor = " . $status['Engine'] . "</p>";
    }

} catch (Exception $e) {
    echo "<h2 class='error'>Error Crítico: " . $e->getMessage() . "</h2>";
}
?>
</body>
</html>
