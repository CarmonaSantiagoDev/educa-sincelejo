<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

echo "Iniciando inserción de datos de ejemplo...\n";

try {
    // Insertar usuarios administradores
    $adminPassword = hashPassword('admin123');
    
    $sql = "INSERT INTO usuarios (username, password, email, nombre, rol, activo) VALUES 
            ('admin_secretaria', ?, 'admin@sincelejo.edu.co', 'Administrador Secretaría', 'admin_secretaria', 1),
            ('admin_colegio1', ?, 'admin@colegio1.edu.co', 'Administrador Colegio 1', 'admin_colegio', 1),
            ('admin_colegio2', ?, 'admin@colegio2.edu.co', 'Administrador Colegio 2', 'admin_colegio', 1)";
    
    executeQuery($sql, [$adminPassword, $adminPassword, $adminPassword]);
    echo "✅ Usuarios administradores creados\n";
    
    // Insertar colegios de ejemplo
    $colegios = [
        [
            'nombre' => 'Institución Educativa Normal Superior de Sincelejo',
            'tipo' => 'publico',
            'direccion' => 'Calle 15 # 23-45, Centro',
            'telefono' => '(605) 123-4567',
            'email' => 'contacto@normal.edu.co',
            'zona' => 'centro',
            'jornada' => 'completa',
            'calendario' => 'A',
            'niveles_educativos' => json_encode(['preescolar', 'primaria', 'secundaria', 'media']),
            'descripcion' => 'Institución pública con más de 50 años de experiencia educativa'
        ],
        [
            'nombre' => 'Colegio San José de Sincelejo',
            'tipo' => 'privado',
            'direccion' => 'Carrera 25 # 12-34, Norte',
            'telefono' => '(605) 234-5678',
            'email' => 'info@sanjose.edu.co',
            'zona' => 'norte',
            'jornada' => 'mañana',
            'calendario' => 'B',
            'niveles_educativos' => json_encode(['preescolar', 'primaria', 'secundaria']),
            'descripcion' => 'Colegio privado con enfoque en valores cristianos'
        ],
        [
            'nombre' => 'Institución Educativa Técnica Comercial',
            'tipo' => 'publico',
            'direccion' => 'Calle 30 # 45-67, Sur',
            'telefono' => '(605) 345-6789',
            'email' => 'contacto@tecnica.edu.co',
            'zona' => 'sur',
            'jornada' => 'tarde',
            'calendario' => 'A',
            'niveles_educativos' => json_encode(['secundaria', 'media']),
            'descripcion' => 'Institución técnica con especialidades comerciales'
        ],
        [
            'nombre' => 'Colegio Bilingüe San Martín',
            'tipo' => 'privado',
            'direccion' => 'Carrera 40 # 67-89, Este',
            'telefono' => '(605) 456-7890',
            'email' => 'info@sanmartin.edu.co',
            'zona' => 'este',
            'jornada' => 'completa',
            'calendario' => 'B',
            'niveles_educativos' => json_encode(['preescolar', 'primaria', 'secundaria', 'media']),
            'descripcion' => 'Colegio bilingüe con programa internacional'
        ],
        [
            'nombre' => 'Institución Educativa San Francisco',
            'tipo' => 'publico',
            'direccion' => 'Calle 50 # 89-12, Oeste',
            'telefono' => '(605) 567-8901',
            'email' => 'contacto@sanfrancisco.edu.co',
            'zona' => 'oeste',
            'jornada' => 'mañana',
            'calendario' => 'A',
            'niveles_educativos' => json_encode(['preescolar', 'primaria', 'secundaria']),
            'descripcion' => 'Institución pública con enfoque en ciencias'
        ]
    ];
    
    foreach ($colegios as $colegio) {
        $sql = "INSERT INTO colegios (nombre, tipo, direccion, telefono, email, zona, jornada, calendario, niveles_educativos, descripcion) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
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
            $colegio['descripcion']
        ];
        
        insertAndGetId($sql, $params);
    }
    echo "✅ Colegios de ejemplo creados\n";
    
    // Insertar cupos de ejemplo
    $colegioIds = getRows("SELECT id FROM colegios WHERE activo = 1");
    $grados = ['preescolar', 'primaria', 'secundaria', 'media'];
    
    foreach ($colegioIds as $colegio) {
        foreach ($grados as $grado) {
            $cuposTotal = rand(20, 50);
            $cuposOcupados = rand(5, $cuposTotal - 5);
            $cuposDisponibles = $cuposTotal - $cuposOcupados;
            
            $sql = "INSERT INTO cupos (colegio_id, grado, cupos_disponibles, cupos_ocupados, cupos_total) 
                    VALUES (?, ?, ?, ?, ?)";
            
            executeQuery($sql, [
                $colegio['id'],
                $grado,
                $cuposDisponibles,
                $cuposOcupados,
                $cuposTotal
            ]);
        }
    }
    echo "✅ Cupos de ejemplo creados\n";
    
    // Insertar calificaciones de ejemplo
    $nombres = ['María González', 'Juan Pérez', 'Ana Rodríguez', 'Carlos López', 'Laura Martínez'];
    
    foreach ($colegioIds as $colegio) {
        for ($i = 0; $i < rand(3, 8); $i++) {
            $sql = "INSERT INTO calificaciones (colegio_id, nombre_usuario, calificacion, comentario) 
                    VALUES (?, ?, ?, ?)";
            
            $comentarios = [
                'Excelente institución, muy recomendada',
                'Buen nivel académico y buenos profesores',
                'Instalaciones adecuadas y personal amable',
                'Muy satisfecho con la educación de mi hijo',
                'Recomiendo esta institución'
            ];
            
            executeQuery($sql, [
                $colegio['id'],
                $nombres[array_rand($nombres)],
                rand(3, 5),
                $comentarios[array_rand($comentarios)]
            ]);
        }
    }
    echo "✅ Calificaciones de ejemplo creadas\n";
    
    // Insertar preinscripciones de ejemplo
    $estudiantes = [
        ['nombre' => 'Sofía García', 'documento' => '12345678'],
        ['nombre' => 'Diego Morales', 'documento' => '23456789'],
        ['nombre' => 'Valentina Ruiz', 'documento' => '34567890'],
        ['nombre' => 'Andrés Silva', 'documento' => '45678901'],
        ['nombre' => 'Camila Vargas', 'documento' => '56789012']
    ];
    
    $acudientes = [
        ['nombre' => 'Carlos García', 'telefono' => '3001234567', 'email' => 'carlos@email.com'],
        ['nombre' => 'Ana Morales', 'telefono' => '3002345678', 'email' => 'ana@email.com'],
        ['nombre' => 'Luis Ruiz', 'telefono' => '3003456789', 'email' => 'luis@email.com'],
        ['nombre' => 'Patricia Silva', 'telefono' => '3004567890', 'email' => 'patricia@email.com'],
        ['nombre' => 'Roberto Vargas', 'telefono' => '3005678901', 'email' => 'roberto@email.com']
    ];
    
    $estados = ['pendiente', 'aprobada', 'rechazada'];
    
    for ($i = 0; $i < 10; $i++) {
        $estudiante = $estudiantes[array_rand($estudiantes)];
        $acudiente = $acudientes[array_rand($acudientes)];
        $colegio = $colegioIds[array_rand($colegioIds)];
        $grado = $grados[array_rand($grados)];
        $estado = $estados[array_rand($estados)];
        
        $sql = "INSERT INTO preinscripciones (
                    nombre_estudiante, documento_estudiante, colegio_id, grado,
                    nombre_acudiente, telefono_acudiente, email_acudiente, direccion,
                    estado, observaciones
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        executeQuery($sql, [
            $estudiante['nombre'],
            $estudiante['documento'],
            $colegio['id'],
            $grado,
            $acudiente['nombre'],
            $acudiente['telefono'],
            $acudiente['email'],
            'Calle ' . rand(1, 100) . ' # ' . rand(1, 100) . '-' . rand(1, 100) . ', Sincelejo',
            $estado,
            'Preinscripción de ejemplo'
        ]);
    }
    echo "✅ Preinscripciones de ejemplo creadas\n";
    
    echo "\n🎉 ¡Datos de ejemplo insertados exitosamente!\n";
    echo "\nCredenciales de acceso:\n";
    echo "- Usuario: admin_secretaria\n";
    echo "- Contraseña: admin123\n";
    echo "\nURL del panel administrativo: http://localhost/matriculas/admin/login.php\n";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}
?> 