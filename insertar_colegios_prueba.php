<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

// Verificar si ya existen colegios
$colegiosExistentes = getColegios();

if (!empty($colegiosExistentes)) {
    echo "<h2>✅ Ya existen colegios en la base de datos</h2>";
    echo "<p>Total de colegios: " . count($colegiosExistentes) . "</p>";
    echo "<a href='verificar_colegios.php'>Ver colegios</a>";
    exit;
}

// Datos de colegios de prueba
$colegiosPrueba = [
    [
        'nombre' => 'Institución Educativa San José',
        'tipo' => 'publico',
        'direccion' => 'Calle 15 # 23-45, Barrio Centro',
        'telefono' => '3001234567',
        'email' => 'san.jose@edu.gov.co',
        'zona' => 'norte',
        'jornada' => 'mañana',
        'calendario' => 'A',
        'niveles_educativos' => json_encode(['primaria', 'secundaria']),
        'descripcion' => 'Institución educativa pública con excelente nivel académico',
        'inscripciones_activas' => 1,
        'fecha_inicio_inscripcion' => '2024-01-15',
        'fecha_fin_inscripcion' => '2024-12-31'
    ],
    [
        'nombre' => 'Colegio San Francisco de Asís',
        'tipo' => 'privado',
        'direccion' => 'Carrera 8 # 12-34, Barrio San Francisco',
        'telefono' => '3002345678',
        'email' => 'info@sanfrancisco.edu.co',
        'zona' => 'sur',
        'jornada' => 'completa',
        'calendario' => 'B',
        'niveles_educativos' => json_encode(['preescolar', 'primaria', 'secundaria']),
        'descripcion' => 'Colegio privado con formación integral y valores cristianos',
        'inscripciones_activas' => 1,
        'fecha_inicio_inscripcion' => '2024-01-01',
        'fecha_fin_inscripcion' => '2024-11-30',
        'valor_matricula' => 500000,
        'costo_mensual' => 350000
    ],
    [
        'nombre' => 'Institución Educativa María Auxiliadora',
        'tipo' => 'publico',
        'direccion' => 'Calle 20 # 15-67, Barrio María Auxiliadora',
        'telefono' => '3003456789',
        'email' => 'maria.auxiliadora@edu.gov.co',
        'zona' => 'este',
        'jornada' => 'tarde',
        'calendario' => 'A',
        'niveles_educativos' => json_encode(['primaria', 'secundaria']),
        'descripcion' => 'Institución pública con enfoque en ciencias y tecnología',
        'inscripciones_activas' => 1,
        'fecha_inicio_inscripcion' => '2024-02-01',
        'fecha_fin_inscripcion' => '2024-12-15'
    ],
    [
        'nombre' => 'Colegio Bilingüe Santa Ana',
        'tipo' => 'privado',
        'direccion' => 'Carrera 12 # 25-89, Barrio Santa Ana',
        'telefono' => '3004567890',
        'email' => 'admisiones@santana.edu.co',
        'zona' => 'oeste',
        'jornada' => 'completa',
        'calendario' => 'B',
        'niveles_educativos' => json_encode(['preescolar', 'primaria', 'secundaria']),
        'descripcion' => 'Colegio privado bilingüe con excelencia académica',
        'inscripciones_activas' => 1,
        'fecha_inicio_inscripcion' => '2024-01-10',
        'fecha_fin_inscripcion' => '2024-10-31',
        'valor_matricula' => 800000,
        'costo_mensual' => 450000
    ],
    [
        'nombre' => 'Institución Educativa San Pedro Claver',
        'tipo' => 'publico',
        'direccion' => 'Calle 8 # 18-90, Barrio San Pedro',
        'telefono' => '3005678901',
        'email' => 'san.pedro@edu.gov.co',
        'zona' => 'centro',
        'jornada' => 'mañana',
        'calendario' => 'A',
        'niveles_educativos' => json_encode(['primaria', 'secundaria']),
        'descripcion' => 'Institución pública con tradición y calidad educativa',
        'inscripciones_activas' => 1,
        'fecha_inicio_inscripcion' => '2024-01-20',
        'fecha_fin_inscripcion' => '2024-12-20'
    ]
];

// Insertar colegios
$colegiosInsertados = 0;
$errores = [];

foreach ($colegiosPrueba as $colegio) {
    try {
        $sql = "INSERT INTO colegios (
            nombre, tipo, direccion, telefono, email, zona, jornada, calendario,
            niveles_educativos, descripcion, inscripciones_activas,
            fecha_inicio_inscripcion, fecha_fin_inscripcion,
            valor_matricula, costo_mensual, activo
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)";
        
        $params = [
            $colegio['nombre'],
            $colegio['tipo'],
            $colegio['direccion'],
            $colegio['telefono'],
            $colegio['email'],
            $colegio['zona'],
            $colegio['jornada'],
            $colegio['calendario'],
            $colegio['niveles_educativos'],
            $colegio['descripcion'],
            $colegio['inscripciones_activas'],
            $colegio['fecha_inicio_inscripcion'],
            $colegio['fecha_fin_inscripcion'],
            $colegio['valor_matricula'] ?? null,
            $colegio['costo_mensual'] ?? null
        ];
        
        $result = insertAndGetId($sql, $params);
        
        if ($result) {
            $colegiosInsertados++;
            echo "✅ Colegio insertado: {$colegio['nombre']} (ID: $result)<br>";
        } else {
            $errores[] = "Error insertando: {$colegio['nombre']}";
        }
    } catch (Exception $e) {
        $errores[] = "Error en {$colegio['nombre']}: " . $e->getMessage();
    }
}

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Insertar Colegios de Prueba</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 800px;
            margin: 0 auto;
            padding: 20px;
            background-color: #f5f5f5;
        }
        .container {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .success {
            background: #d4edda;
            color: #155724;
            padding: 15px;
            border-radius: 5px;
            margin: 10px 0;
        }
        .error {
            background: #f8d7da;
            color: #721c24;
            padding: 15px;
            border-radius: 5px;
            margin: 10px 0;
        }
        .btn {
            background: #007bff;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            margin: 5px;
        }
        .btn:hover {
            background: #0056b3;
        }
        .btn-success {
            background: #28a745;
        }
        .btn-success:hover {
            background: #218838;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>📚 Insertar Colegios de Prueba</h1>
        
        <?php if ($colegiosInsertados > 0): ?>
            <div class="success">
                <h3>✅ Colegios Insertados Exitosamente</h3>
                <p>Se insertaron <strong><?php echo $colegiosInsertados; ?></strong> colegios de prueba en la base de datos.</p>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($errores)): ?>
            <div class="error">
                <h3>❌ Errores Encontrados</h3>
                <ul>
                    <?php foreach ($errores as $error): ?>
                        <li><?php echo htmlspecialchars($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
        
        <div style="margin-top: 30px;">
            <h3>🔧 Acciones Disponibles</h3>
            <a href="verificar_colegios.php" class="btn btn-success">Ver Colegios Insertados</a>
            <a href="test_dashboard_fix.html" class="btn">Probar Dashboard Fix</a>
            <a href="test_conexion_simple.php" class="btn">Probar Conexión</a>
            <a href="dashboard_visitante.php" class="btn">Ir al Dashboard</a>
        </div>
    </div>
</body>
</html> 