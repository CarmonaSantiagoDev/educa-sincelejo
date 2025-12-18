<?php
require_once 'config/database.php';

echo "<h1>Verificación de Campos en Tabla Colegios</h1>";

try {
    $pdo = getConnection();
    
    // Verificar estructura de la tabla
    $sql = "DESCRIBE colegios";
    $stmt = $pdo->query($sql);
    $campos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<h2>Campos existentes en la tabla colegios:</h2>";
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
    
    // Verificar datos de un colegio
    echo "<h2>Datos de ejemplo de un colegio:</h2>";
    $sql = "SELECT * FROM colegios LIMIT 1";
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
    } else {
        echo "<p>No hay colegios en la base de datos.</p>";
    }
    
    // Verificar si faltan campos
    $campos_esperados = [
        'valor_matricula',
        'costo_mensual',
        'fecha_inicio_inscripcion',
        'fecha_fin_inscripcion',
        'inscripciones_activas'
    ];
    
    $campos_existentes = array_column($campos, 'Field');
    
    echo "<h2>Verificación de campos esperados:</h2>";
    foreach ($campos_esperados as $campo) {
        if (in_array($campo, $campos_existentes)) {
            echo "<p style='color: green;'>✅ Campo '$campo' existe</p>";
        } else {
            echo "<p style='color: red;'>❌ Campo '$campo' NO existe</p>";
        }
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}
?> 