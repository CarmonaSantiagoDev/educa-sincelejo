<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

echo "<h1>Verificación de Colegios</h1>";

// Verificar si existen colegios
$colegios = getRows("SELECT id, nombre, inscripciones_activas FROM colegios WHERE activo = 1");

if (empty($colegios)) {
    echo "<p>❌ No hay colegios en la base de datos. Creando colegios de prueba...</p>";
    
    // Crear colegios de prueba
    $sql = "INSERT INTO colegios (nombre, tipo, direccion, telefono, email, zona, jornada, calendario, niveles_educativos, descripcion, inscripciones_activas) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    
    $colegios_prueba = [
        [
            'Colegio Test 1',
            'privado',
            'Calle 123 #45-67, Sincelejo',
            '3001234567',
            'test1@colegio.com',
            'Centro',
            'mañana',
            'A',
            json_encode(['preescolar', 'primaria', 'secundaria']),
            'Colegio de prueba para testing',
            1
        ],
        [
            'Colegio Test 2',
            'publico',
            'Calle 456 #78-90, Sincelejo',
            '3009876543',
            'test2@colegio.com',
            'Norte',
            'completa',
            'B',
            json_encode(['primaria', 'secundaria']),
            'Otro colegio de prueba',
            1
        ]
    ];
    
    foreach ($colegios_prueba as $colegio) {
        $result = executeQuery($sql, $colegio);
        if ($result) {
            echo "<p>✅ Colegio creado: {$colegio[0]}</p>";
        } else {
            echo "<p>❌ Error creando colegio: {$colegio[0]}</p>";
        }
    }
    
    // Verificar nuevamente
    $colegios = getRows("SELECT id, nombre, inscripciones_activas FROM colegios WHERE activo = 1");
}

echo "<h2>Colegios Disponibles:</h2>";
if (!empty($colegios)) {
    echo "<ul>";
    foreach ($colegios as $colegio) {
        $estado = $colegio['inscripciones_activas'] ? '✅ Activas' : '❌ Inactivas';
        echo "<li><strong>ID {$colegio['id']}:</strong> {$colegio['nombre']} - Inscripciones: {$estado}</li>";
    }
    echo "</ul>";
} else {
    echo "<p>❌ Aún no hay colegios disponibles.</p>";
}

echo "<h2>Estado de la Base de Datos:</h2>";
$pdo = getConnection();
if ($pdo) {
    echo "<p>✅ Conexión a la base de datos exitosa</p>";
    
    // Verificar tablas
    $tablas = ['colegios', 'preinscripciones', 'usuarios', 'cupos'];
    foreach ($tablas as $tabla) {
        $existe = tableExists($tabla);
        echo "<p>" . ($existe ? "✅" : "❌") . " Tabla {$tabla}: " . ($existe ? "Existe" : "No existe") . "</p>";
    }
} else {
    echo "<p>❌ Error conectando a la base de datos</p>";
}

echo "<p><a href='test_api_simple.php'>🧪 Ir al Test de API</a></p>";
echo "<p><a href='index.php'>🏠 Volver al Inicio</a></p>";
?> 