<?php
/**
 * SCRIPT FINAL DE MIGRACIÓN - ASIGNACIÓN DE usuario_id
 * 
 * Este script asigna usuario_id a todas las solicitudes antiguas
 * que tienen emails coincidentes con usuarios registrados.
 * Usa comparación case-insensitive para máxima compatibilidad.
 */

require_once 'config/database.php';

echo "=== MIGRACIÓN FINAL: ASIGNACIÓN DE usuario_id ===\n\n";

$pdo = getConnection();
if (!$pdo) {
    die("❌ Error: No se pudo conectar a la base de datos\n");
}

// Iniciar transacción
$pdo->beginTransaction();

try {
    // ========================================
    // PASO 1: OBTENER TODOS LOS USUARIOS
    // ========================================
    echo "PASO 1: Obteniendo usuarios...\n";
    
    $usuarios = $pdo->query("SELECT id, email FROM usuarios")->fetchAll();
    echo "  ✅ Encontrados " . count($usuarios) . " usuarios\n\n";
    
    // ========================================
    // PASO 2: ACTUALIZAR AGENDAMIENTOS
    // ========================================
    echo "PASO 2: Actualizando agendamientos...\n";
    
    $total_actualizados = 0;
    
    foreach ($usuarios as $user) {
        // Buscar agendamientos sin usuario_id que coincidan con el email (case-insensitive)
        $stmt = $pdo->prepare("
            UPDATE agendamientos 
            SET usuario_id = ? 
            WHERE usuario_id IS NULL 
            AND LOWER(email_acudiente) = LOWER(?)
        ");
        $stmt->execute([$user['id'], $user['email']]);
        $affected = $stmt->rowCount();
        
        if ($affected > 0) {
            echo "  ✅ Usuario ID {$user['id']} ({$user['email']}): {$affected} agendamientos actualizados\n";
            $total_actualizados += $affected;
        }
    }
    
    echo "\n  📊 Total agendamientos actualizados: $total_actualizados\n\n";
    
    // ========================================
    // PASO 3: ACTUALIZAR PREINSCRIPCIONES
    // ========================================
    echo "PASO 3: Actualizando preinscripciones...\n";
    
    $total_actualizados_pre = 0;
    
    foreach ($usuarios as $user) {
        // Buscar preinscripciones sin usuario_id que coincidan con el email (case-insensitive)
        $stmt = $pdo->prepare("
            UPDATE preinscripciones 
            SET usuario_id = ? 
            WHERE usuario_id IS NULL 
            AND LOWER(email_acudiente) = LOWER(?)
        ");
        $stmt->execute([$user['id'], $user['email']]);
        $affected = $stmt->rowCount();
        
        if ($affected > 0) {
            echo "  ✅ Usuario ID {$user['id']} ({$user['email']}): {$affected} preinscripciones actualizadas\n";
            $total_actualizados_pre += $affected;
        }
    }
    
    echo "\n  📊 Total preinscripciones actualizadas: $total_actualizados_pre\n\n";
    
    // ========================================
    // PASO 4: VERIFICAR RESULTADOS
    // ========================================
    echo "PASO 4: Verificando resultados...\n";
    
    $ag_sin_usuario = $pdo->query("SELECT COUNT(*) FROM agendamientos WHERE usuario_id IS NULL")->fetchColumn();
    $pre_sin_usuario = $pdo->query("SELECT COUNT(*) FROM preinscripciones WHERE usuario_id IS NULL")->fetchColumn();
    
    echo "  Agendamientos sin usuario_id restantes: $ag_sin_usuario\n";
    echo "  Preinscripciones sin usuario_id restantes: $pre_sin_usuario\n\n";
    
    if ($ag_sin_usuario > 0 || $pre_sin_usuario > 0) {
        echo "  ℹ️  Las solicitudes restantes sin usuario_id son de emails que no\n";
        echo "     tienen un usuario registrado en el sistema.\n\n";
        
        // Mostrar los emails huérfanos
        echo "  Emails sin usuario registrado:\n";
        
        $emails_huerfanos = $pdo->query("
            SELECT DISTINCT email_acudiente 
            FROM (
                SELECT email_acudiente FROM agendamientos WHERE usuario_id IS NULL
                UNION
                SELECT email_acudiente FROM preinscripciones WHERE usuario_id IS NULL
            ) AS emails
            ORDER BY email_acudiente
        ")->fetchAll(PDO::FETCH_COLUMN);
        
        foreach ($emails_huerfanos as $email) {
            echo "    - $email\n";
        }
    }
    
    // ========================================
    // PASO 5: CONFIRMAR TRANSACCIÓN
    // ========================================
    $pdo->commit();
    
    echo "\n";
    echo "╔════════════════════════════════════════════════════════════╗\n";
    echo "║              MIGRACIÓN COMPLETADA EXITOSAMENTE             ║\n";
    echo "╠════════════════════════════════════════════════════════════╣\n";
    echo "║ Agendamientos actualizados: " . str_pad($total_actualizados, 27) . " ║\n";
    echo "║ Preinscripciones actualizadas: " . str_pad($total_actualizados_pre, 24) . " ║\n";
    echo "║                                                            ║\n";
    echo "║ Agendamientos sin asignar: " . str_pad($ag_sin_usuario, 28) . " ║\n";
    echo "║ Preinscripciones sin asignar: " . str_pad($pre_sin_usuario, 25) . " ║\n";
    echo "╚════════════════════════════════════════════════════════════╝\n";
    
    echo "\n✅ ¡MIGRACIÓN COMPLETADA!\n\n";
    
    echo "📋 PRÓXIMOS PASOS:\n";
    echo "   1. Verifica que los usuarios puedan ver sus solicitudes en 'Mis Solicitudes'\n";
    echo "   2. Las solicitudes huérfanas aparecerán automáticamente cuando alguien\n";
    echo "      se registre con esos emails\n";
    echo "   3. El sistema ahora usa comparación case-insensitive para emails,\n";
    echo "      lo que previene problemas futuros\n";
    
} catch (Exception $e) {
    $pdo->rollBack();
    echo "\n❌ ERROR: " . $e->getMessage() . "\n";
    echo "   La transacción ha sido revertida.\n";
    exit(1);
}

echo "\n=== FIN DE LA MIGRACIÓN ===\n";
?>
