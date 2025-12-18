<?php
// Script para corregir los registros existentes asignando usuario_id correcto
require_once 'config/database.php';
require_once 'includes/functions.php';

try {
    $pdo = getConnection();
    echo "=== CORRECCIÓN DE REGISTROS EXISTENTES ===\n\n";

    // 1. Crear usuarios para emails existentes en agendamientos
    echo "1. CREANDO USUARIOS PARA AGENDAMIENTOS EXISTENTES:\n";
    $emails = ['sharithnagera2025@gmail.com', 'yosely@gmail.com', 'yulisacorpas@gmail.com'];

    foreach ($emails as $email) {
        $existing = getRow("SELECT id FROM usuarios WHERE email = ?", [$email]);
        if (!$existing) {
            // Crear usuario básico
            $username = explode('@', $email)[0] . rand(100, 999); // username único
            $sql = "INSERT INTO usuarios (username, nombre, email, password, rol, activo)
                    VALUES (?, ?, ?, ?, 'visitante', 1)";
            $pdo->prepare($sql)->execute([
                $username,
                ucfirst(explode('@', $email)[0]), // nombre basado en email
                $email,
                password_hash('123456', PASSWORD_DEFAULT) // password temporal
            ]);
            echo "   ✓ Usuario creado: $email (username: $username)\n";
        } else {
            echo "   - Usuario ya existe: $email\n";
        }
    }

    // 2. Actualizar agendamientos existentes
    echo "\n2. ACTUALIZANDO AGENDAMIENTOS:\n";
    $agendamientos = $pdo->query("SELECT id, email_acudiente FROM agendamientos WHERE usuario_id IS NULL")->fetchAll();

    foreach ($agendamientos as $ag) {
        // Buscar usuario por email
        $usuario = getRow("SELECT id FROM usuarios WHERE email = ?", [$ag['email_acudiente']]);
        if ($usuario) {
            $pdo->prepare("UPDATE agendamientos SET usuario_id = ? WHERE id = ?")->execute([$usuario['id'], $ag['id']]);
            echo "   ✓ Agendamiento ID {$ag['id']} asignado a usuario {$usuario['id']}\n";
        } else {
            echo "   - Agendamiento ID {$ag['id']} - No se encontró usuario para {$ag['email_acudiente']}\n";
        }
    }

    // 3. Actualizar preinscripciones existentes
    echo "\n3. ACTUALIZANDO PREINSCRIPCIONES:\n";
    $preinscripciones = $pdo->query("SELECT id, email_acudiente FROM preinscripciones WHERE usuario_id IS NULL")->fetchAll();

    foreach ($preinscripciones as $pre) {
        // Buscar usuario por email
        $usuario = getRow("SELECT id FROM usuarios WHERE email = ?", [$pre['email_acudiente']]);
        if ($usuario) {
            $pdo->prepare("UPDATE preinscripciones SET usuario_id = ? WHERE id = ?")->execute([$usuario['id'], $pre['id']]);
            echo "   ✓ Preinscripción ID {$pre['id']} asignada a usuario {$usuario['id']}\n";
        } else {
            echo "   - Preinscripción ID {$pre['id']} - No se encontró usuario para {$pre['email_acudiente']}\n";
        }
    }

    // 3. Crear usuarios para emails existentes en agendamientos
    echo "\n3. CREANDO USUARIOS PARA AGENDAMIENTOS EXISTENTES:\n";
    $emails = ['sharithnagera2025@gmail.com', 'yosely@gmail.com', 'yulisacorpas@gmail.com'];

    foreach ($emails as $email) {
        $existing = getRow("SELECT id FROM usuarios WHERE email = ?", [$email]);
        if (!$existing) {
            // Crear usuario básico
            $sql = "INSERT INTO usuarios (nombre, email, password, rol, activo, fecha_registro)
                    VALUES (?, ?, ?, 'visitante', 1, NOW())";
            $pdo->prepare($sql)->execute([
                ucfirst(explode('@', $email)[0]), // nombre basado en email
                $email,
                password_hash('123456', PASSWORD_DEFAULT) // password temporal
            ]);
            echo "   ✓ Usuario creado: $email\n";
        } else {
            echo "   - Usuario ya existe: $email\n";
        }
    }

    // 4. Ahora asignar usuario_id a agendamientos
    echo "\n4. ASIGNANDO USUARIO_ID A AGENDAMIENTOS:\n";
    $agendamientos = $pdo->query("SELECT id, email_acudiente FROM agendamientos WHERE usuario_id IS NULL")->fetchAll();

    foreach ($agendamientos as $ag) {
        // Buscar usuario por email
        $usuario = getRow("SELECT id FROM usuarios WHERE email = ?", [$ag['email_acudiente']]);
        if ($usuario) {
            $pdo->prepare("UPDATE agendamientos SET usuario_id = ? WHERE id = ?")->execute([$usuario['id'], $ag['id']]);
            echo "   ✓ Agendamiento ID {$ag['id']} asignado a usuario {$usuario['id']}\n";
        } else {
            echo "   - Agendamiento ID {$ag['id']} - No se encontró usuario para {$ag['email_acudiente']}\n";
        }
    }

    // 5. Crear preinscripciones de prueba
    echo "\n5. CREANDO PREINSCRIPCIONES DE PRUEBA:\n";

    // Obtener usuarios visitantes
    $usuarios = $pdo->query("SELECT id, nombre, email FROM usuarios WHERE rol = 'visitante' LIMIT 3")->fetchAll();

    if (count($usuarios) > 0) {
        foreach ($usuarios as $usuario) {
            // Crear preinscripción de prueba con colegio_id válido
            $sql = "INSERT INTO preinscripciones (
                nombre_estudiante, documento_estudiante, colegio_id, grado,
                nombre_acudiente, telefono_acudiente, email_acudiente, usuario_id,
                direccion, estado, fecha_solicitud, fecha_revision, mensaje_aprobacion
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW(), ?)";

            $pdo->prepare($sql)->execute([
                'Estudiante ' . $usuario['nombre'],
                'DOC' . rand(100000, 999999),
                14, // colegio_id válido
                '1°', // grado
                $usuario['nombre'], // nombre_acudiente
                '3001234567', // telefono
                $usuario['email'], // email_acudiente
                $usuario['id'], // usuario_id
                'Dirección de prueba', // direccion
                'aprobada', // estado
                '¡Felicidades! Tu preinscripción ha sido aprobada exitosamente.' // mensaje
            ]);

            echo "   ✓ Preinscripción de prueba creada para {$usuario['nombre']} ({$usuario['email']})\n";
        }
    }

    // 4. Verificar resultados
    echo "\n4. VERIFICACIÓN FINAL:\n";
    $result1 = $pdo->query("SELECT COUNT(*) as total FROM agendamientos WHERE usuario_id IS NOT NULL");
    $count1 = $result1->fetch()['total'];
    echo "   - Agendamientos con usuario_id: $count1\n";

    $result2 = $pdo->query("SELECT COUNT(*) as total FROM preinscripciones WHERE usuario_id IS NOT NULL");
    $count2 = $result2->fetch()['total'];
    echo "   - Preinscripciones con usuario_id: $count2\n";

    $result3 = $pdo->query("SELECT COUNT(*) as total FROM preinscripciones");
    $count3 = $result3->fetch()['total'];
    echo "   - Total preinscripciones: $count3\n";

} catch (Exception $e) {
    echo "✗ Error: " . $e->getMessage() . "\n";
}

echo "\n=== CORRECCIÓN COMPLETADA ===\n";
?>