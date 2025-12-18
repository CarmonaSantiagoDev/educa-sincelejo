<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

echo "<h1>🔧 Agregando Cupos de Prueba</h1>";

try {
    $pdo = getConnection();
    
    // Obtener todos los colegios activos
    $colegios = getRows("SELECT id, nombre FROM colegios WHERE activo = 1");
    
    if (empty($colegios)) {
        echo "<p style='color: red;'>❌ No hay colegios activos en la base de datos</p>";
        exit;
    }
    
    echo "<p>📚 Encontrados " . count($colegios) . " colegios activos</p>";
    
    // Grados por etapa
    $gradosPorEtapa = [
        'Preescolar' => ['Transición', '1'],
        'Primaria' => ['2', '3', '4', '5', '6'],
        'Secundaria' => ['7', '8', '9', '10', '11']
    ];
    
    $cuposAgregados = 0;
    
    foreach ($colegios as $colegio) {
        echo "<h3>🏫 {$colegio['nombre']}</h3>";
        
        foreach ($gradosPorEtapa as $etapa => $grados) {
            foreach ($grados as $grado) {
                // Verificar si ya existe un cupo para este colegio y grado
                $existe = getRow("SELECT id FROM cupos WHERE colegio_id = ? AND grado = ?", [$colegio['id'], $grado]);
                
                if (!$existe) {
                    // Generar cupos aleatorios
                    $cuposTotal = rand(20, 40);
                    $cuposOcupados = rand(0, $cuposTotal * 0.7); // Máximo 70% ocupados
                    $cuposDisponibles = $cuposTotal - $cuposOcupados;
                    
                    // Insertar cupo
                    $sql = "INSERT INTO cupos (colegio_id, grado, cupos_disponibles, cupos_ocupados, cupos_total, etapa) VALUES (?, ?, ?, ?, ?, ?)";
                    $params = [$colegio['id'], $grado, $cuposDisponibles, $cuposOcupados, $cuposTotal, $etapa];
                    
                    $resultado = insertAndGetId($sql, $params);
                    
                    if ($resultado) {
                        echo "<p style='color: green;'>✅ Grado {$grado} ({$etapa}): {$cuposDisponibles} disponibles, {$cuposOcupados} ocupados, {$cuposTotal} total</p>";
                        $cuposAgregados++;
                    } else {
                        echo "<p style='color: red;'>❌ Error al agregar cupo para Grado {$grado}</p>";
                    }
                } else {
                    echo "<p style='color: orange;'>⚠️ Grado {$grado} ya existe</p>";
                }
            }
        }
    }
    
    echo "<h2>🎉 Resumen</h2>";
    echo "<p>✅ Se agregaron {$cuposAgregados} cupos de prueba</p>";
    
    // Verificar que se agregaron correctamente
    $totalCupos = getRow("SELECT COUNT(*) as total FROM cupos");
    echo "<p>📊 Total de cupos en la base de datos: {$totalCupos['total']}</p>";
    
    echo "<br><a href='index.php' style='padding: 10px 20px; background: #16a34a; color: white; text-decoration: none; border-radius: 5px;'>Volver al Index</a>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
}
?> 