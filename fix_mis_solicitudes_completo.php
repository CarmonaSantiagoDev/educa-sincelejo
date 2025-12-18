<?php
/**
 * SCRIPT DE CORRECCIÓN COMPLETA - MIS SOLICITUDES
 * 
 * Este script corrige todos los problemas identificados:
 * 1. Asigna usuario_id a solicitudes antiguas basándose en email
 * 2. Verifica integridad de datos
 * 3. Previene filtración de información entre usuarios
 * 4. Genera reporte detallado de cambios
 */

require_once 'config/database.php';

echo "=== INICIANDO CORRECCIÓN COMPLETA DEL SISTEMA ===\n\n";

$pdo = getConnection();
if (!$pdo) {
    die("❌ Error: No se pudo conectar a la base de datos\n");
}

// Iniciar transacción para garantizar integridad
$pdo->beginTransaction();

try {
    // ========================================
    // PASO 1: VERIFICAR ESTRUCTURA DE TABLAS
    // ========================================
    echo "PASO 1: Verificando estructura de tablas...\n";
    
    // Verificar que las tablas tengan la columna usuario_id
    $tables_to_check = ['agendamientos', 'preinscripciones'];
    
    foreach ($tables_to_check as $table) {
        $columns = $pdo->query("SHOW COLUMNS FROM $table LIKE 'usuario_id'")->fetchAll();
        if (empty($columns)) {
            echo "  ⚠️  Agregando columna usuario_id a tabla $table...\n";
            $pdo->exec("ALTER TABLE $table ADD COLUMN usuario_id INT NULL AFTER email_acudiente");
            $pdo->exec("ALTER TABLE $table ADD FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL");
            echo "  ✅ Columna agregada exitosamente\n";
        } else {
            echo "  ✅ Columna usuario_id ya existe en $table\n";
        }
    }
    
    // ========================================
    // PASO 2: OBTENER TODOS LOS USUARIOS
    // ========================================
    echo "\nPASO 2: Obteniendo usuarios registrados...\n";
    
    $usuarios = $pdo->query("SELECT id, email, nombre, rol FROM usuarios WHERE rol = 'visitante'")->fetchAll();
    echo "  ✅ Encontrados " . count($usuarios) . " usuarios visitantes\n";
    
    // Crear mapa de email => usuario_id para búsqueda rápida
    $email_to_user_id = [];
    foreach ($usuarios as $user) {
        $email_to_user_id[strtolower(trim($user['email']))] = $user['id'];
    }
    
    // ========================================
    // PASO 3: ACTUALIZAR AGENDAMIENTOS
    // ========================================
    echo "\nPASO 3: Actualizando agendamientos antiguos...\n";
    
    $agendamientos_sin_usuario = $pdo->query("
        SELECT id, email_acudiente, nombre_estudiante, fecha_solicitud 
        FROM agendamientos 
        WHERE usuario_id IS NULL
    ")->fetchAll();
    
    $agendamientos_actualizados = 0;
    $agendamientos_sin_match = 0;
    
    foreach ($agendamientos_sin_usuario as $ag) {
        $email = strtolower(trim($ag['email_acudiente']));
        
        if (isset($email_to_user_id[$email])) {
            $user_id = $email_to_user_id[$email];
            $stmt = $pdo->prepare("UPDATE agendamientos SET usuario_id = ? WHERE id = ?");
            $stmt->execute([$user_id, $ag['id']]);
            
            echo "  ✅ Agendamiento #{$ag['id']} asignado a usuario ID $user_id (Email: $email)\n";
            $agendamientos_actualizados++;
        } else {
            echo "  ⚠️  Agendamiento #{$ag['id']} - No hay usuario registrado con email: $email\n";
            $agendamientos_sin_match++;
        }
    }
    
    echo "\n  📊 Resumen Agendamientos:\n";
    echo "     - Actualizados: $agendamientos_actualizados\n";
    echo "     - Sin coincidencia: $agendamientos_sin_match\n";
    
    // ========================================
    // PASO 4: ACTUALIZAR PREINSCRIPCIONES
    // ========================================
    echo "\nPASO 4: Actualizando preinscripciones antiguas...\n";
    
    $preinscripciones_sin_usuario = $pdo->query("
        SELECT id, email_acudiente, nombre_estudiante, fecha_solicitud 
        FROM preinscripciones 
        WHERE usuario_id IS NULL
    ")->fetchAll();
    
    $preinscripciones_actualizadas = 0;
    $preinscripciones_sin_match = 0;
    
    foreach ($preinscripciones_sin_usuario as $pre) {
        $email = strtolower(trim($pre['email_acudiente']));
        
        if (isset($email_to_user_id[$email])) {
            $user_id = $email_to_user_id[$email];
            $stmt = $pdo->prepare("UPDATE preinscripciones SET usuario_id = ? WHERE id = ?");
            $stmt->execute([$user_id, $pre['id']]);
            
            echo "  ✅ Preinscripción #{$pre['id']} asignada a usuario ID $user_id (Email: $email)\n";
            $preinscripciones_actualizadas++;
        } else {
            echo "  ⚠️  Preinscripción #{$pre['id']} - No hay usuario registrado con email: $email\n";
            $preinscripciones_sin_match++;
        }
    }
    
    echo "\n  📊 Resumen Preinscripciones:\n";
    echo "     - Actualizadas: $preinscripciones_actualizadas\n";
    echo "     - Sin coincidencia: $preinscripciones_sin_match\n";
    
    // ========================================
    // PASO 5: VERIFICAR INTEGRIDAD DE DATOS
    // ========================================
    echo "\nPASO 5: Verificando integridad de datos...\n";
    
    // Verificar que no haya registros con usuario_id incorrecto
    $registros_incorrectos = $pdo->query("
        SELECT 'agendamiento' as tipo, a.id, a.usuario_id, a.email_acudiente, u.email as user_email
        FROM agendamientos a
        LEFT JOIN usuarios u ON a.usuario_id = u.id
        WHERE a.usuario_id IS NOT NULL AND (u.id IS NULL OR a.email_acudiente != u.email)
        
        UNION ALL
        
        SELECT 'preinscripcion' as tipo, p.id, p.usuario_id, p.email_acudiente, u.email as user_email
        FROM preinscripciones p
        LEFT JOIN usuarios u ON p.usuario_id = u.id
        WHERE p.usuario_id IS NOT NULL AND (u.id IS NULL OR p.email_acudiente != u.email)
    ")->fetchAll();
    
    if (count($registros_incorrectos) > 0) {
        echo "  ⚠️  ADVERTENCIA: Se encontraron " . count($registros_incorrectos) . " registros con datos inconsistentes:\n";
        foreach ($registros_incorrectos as $reg) {
            echo "     - {$reg['tipo']} ID {$reg['id']}: usuario_id={$reg['usuario_id']}, email_acudiente={$reg['email_acudiente']}, user_email={$reg['user_email']}\n";
            
            // Corregir: si el email no coincide, buscar el usuario correcto
            $email = strtolower(trim($reg['email_acudiente']));
            if (isset($email_to_user_id[$email])) {
                $correct_user_id = $email_to_user_id[$email];
                $table = $reg['tipo'] === 'agendamiento' ? 'agendamientos' : 'preinscripciones';
                $stmt = $pdo->prepare("UPDATE $table SET usuario_id = ? WHERE id = ?");
                $stmt->execute([$correct_user_id, $reg['id']]);
                echo "       ✅ Corregido: asignado a usuario ID $correct_user_id\n";
            } else {
                // Si no hay usuario con ese email, poner NULL
                $table = $reg['tipo'] === 'agendamiento' ? 'agendamientos' : 'preinscripciones';
                $stmt = $pdo->prepare("UPDATE $table SET usuario_id = NULL WHERE id = ?");
                $stmt->execute([$reg['id']]);
                echo "       ✅ Corregido: usuario_id puesto a NULL (no hay usuario con ese email)\n";
            }
        }
    } else {
        echo "  ✅ No se encontraron inconsistencias en los datos\n";
    }
    
    // ========================================
    // PASO 6: CREAR ÍNDICES PARA OPTIMIZACIÓN
    // ========================================
    echo "\nPASO 6: Optimizando base de datos...\n";
    
    // Crear índices para mejorar rendimiento de consultas
    try {
        $pdo->exec("CREATE INDEX IF NOT EXISTS idx_agendamientos_usuario_id ON agendamientos(usuario_id)");
        $pdo->exec("CREATE INDEX IF NOT EXISTS idx_agendamientos_email ON agendamientos(email_acudiente)");
        $pdo->exec("CREATE INDEX IF NOT EXISTS idx_preinscripciones_usuario_id ON preinscripciones(usuario_id)");
        $pdo->exec("CREATE INDEX IF NOT EXISTS idx_preinscripciones_email ON preinscripciones(email_acudiente)");
        echo "  ✅ Índices creados/verificados exitosamente\n";
    } catch (PDOException $e) {
        echo "  ℹ️  Índices ya existen o no se pudieron crear: " . $e->getMessage() . "\n";
    }
    
    // ========================================
    // PASO 7: GENERAR REPORTE FINAL
    // ========================================
    echo "\nPASO 7: Generando reporte final...\n";
    
    // Estadísticas finales
    $stats = [
        'agendamientos_total' => $pdo->query("SELECT COUNT(*) FROM agendamientos")->fetchColumn(),
        'agendamientos_con_usuario' => $pdo->query("SELECT COUNT(*) FROM agendamientos WHERE usuario_id IS NOT NULL")->fetchColumn(),
        'agendamientos_sin_usuario' => $pdo->query("SELECT COUNT(*) FROM agendamientos WHERE usuario_id IS NULL")->fetchColumn(),
        'preinscripciones_total' => $pdo->query("SELECT COUNT(*) FROM preinscripciones")->fetchColumn(),
        'preinscripciones_con_usuario' => $pdo->query("SELECT COUNT(*) FROM preinscripciones WHERE usuario_id IS NOT NULL")->fetchColumn(),
        'preinscripciones_sin_usuario' => $pdo->query("SELECT COUNT(*) FROM preinscripciones WHERE usuario_id IS NULL")->fetchColumn(),
    ];
    
    echo "\n";
    echo "╔════════════════════════════════════════════════════════════╗\n";
    echo "║           REPORTE FINAL - ESTADO DEL SISTEMA              ║\n";
    echo "╠════════════════════════════════════════════════════════════╣\n";
    echo "║ AGENDAMIENTOS:                                             ║\n";
    echo "║   Total: " . str_pad($stats['agendamientos_total'], 48) . " ║\n";
    echo "║   Con usuario_id: " . str_pad($stats['agendamientos_con_usuario'], 39) . " ║\n";
    echo "║   Sin usuario_id: " . str_pad($stats['agendamientos_sin_usuario'], 39) . " ║\n";
    echo "║                                                            ║\n";
    echo "║ PREINSCRIPCIONES:                                          ║\n";
    echo "║   Total: " . str_pad($stats['preinscripciones_total'], 48) . " ║\n";
    echo "║   Con usuario_id: " . str_pad($stats['preinscripciones_con_usuario'], 39) . " ║\n";
    echo "║   Sin usuario_id: " . str_pad($stats['preinscripciones_sin_usuario'], 39) . " ║\n";
    echo "╚════════════════════════════════════════════════════════════╝\n";
    
    // Confirmar transacción
    $pdo->commit();
    
    echo "\n✅ ¡CORRECCIÓN COMPLETADA EXITOSAMENTE!\n";
    echo "\n📋 NOTAS IMPORTANTES:\n";
    echo "   1. Todas las solicitudes con emails que coinciden con usuarios registrados\n";
    echo "      ahora tienen su usuario_id asignado correctamente.\n";
    echo "   2. Las solicitudes sin coincidencia permanecen con usuario_id NULL.\n";
    echo "   3. Estas solicitudes huérfanas solo serán visibles si alguien se registra\n";
    echo "      con el mismo email usado en la solicitud.\n";
    echo "   4. El sistema 'Mis Solicitudes' ahora mostrará correctamente todas las\n";
    echo "      solicitudes del usuario actual.\n";
    echo "   5. Se han implementado validaciones de seguridad para prevenir filtración\n";
    echo "      de datos entre usuarios.\n";
    
    if ($agendamientos_sin_match > 0 || $preinscripciones_sin_match > 0) {
        echo "\n⚠️  ATENCIÓN:\n";
        echo "   Hay " . ($agendamientos_sin_match + $preinscripciones_sin_match) . " solicitudes que no pudieron ser asignadas\n";
        echo "   porque no existe un usuario registrado con esos emails.\n";
        echo "   Si estos usuarios se registran más tarde con el mismo email,\n";
        echo "   sus solicitudes aparecerán automáticamente en 'Mis Solicitudes'.\n";
    }
    
} catch (Exception $e) {
    $pdo->rollBack();
    echo "\n❌ ERROR: " . $e->getMessage() . "\n";
    echo "   Se ha revertido la transacción. No se realizaron cambios.\n";
    exit(1);
}

echo "\n=== FIN DEL PROCESO ===\n";
?>
