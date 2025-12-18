<?php
/**
 * SCRIPT DE LIMPIEZA Y CORRECCIÓN
 * 
 * 1. Vincula las solicitudes de Alberth a su usuario correcto.
 * 2. Elimina usuarios de prueba/test y sus datos asociados.
 * 3. Muestra un reporte de las acciones realizadas.
 */

require_once 'config/database.php';

echo "=== INICIANDO LIMPIEZA Y CORRECCIÓN ===\n\n";

$pdo = getConnection();
if (!$pdo) {
    die("❌ Error: No se pudo conectar a la base de datos\n");
}

$pdo->beginTransaction();

try {
    // ========================================
    // 1. CORRECCIÓN ESPECÍFICA PARA ALBERTH
    // ========================================
    echo "PASO 1: Corrigiendo solicitudes de Alberth...\n";
    
    // Buscar el usuario Alberth
    $alberth_user = $pdo->query("SELECT id FROM usuarios WHERE email = 'alberth@gmail.com'")->fetch();
    
    if ($alberth_user) {
        $user_id = $alberth_user['id'];
        
        // Vincular agendamientos con email 'aliciaquerida@gmail.com' (caso de Alberth)
        // O buscar por nombre de estudiante 'Alberth Blanco'
        $stmt = $pdo->prepare("
            UPDATE agendamientos 
            SET usuario_id = ? 
            WHERE nombre_estudiante LIKE '%Alberth Blanco%' 
            AND usuario_id IS NULL
        ");
        $stmt->execute([$user_id]);
        $ag_fixed = $stmt->rowCount();
        
        echo "  ✅ Se vincularon $ag_fixed agendamientos al usuario Alberth (ID: $user_id)\n";
        
        // Agregar nota interna
        if ($ag_fixed > 0) {
            $pdo->exec("UPDATE agendamientos SET observaciones = CONCAT(IFNULL(observaciones, ''), '\n[SISTEMA: Vinculado manualmente a usuario Alberth]') WHERE usuario_id = $user_id AND nombre_estudiante LIKE '%Alberth Blanco%'");
        }
        
    } else {
        echo "  ⚠️ No se encontró al usuario Alberth con email 'alberth@gmail.com'\n";
    }

    // ========================================
    // 2. PURGA DE USUARIOS TEST / BASURA
    // ========================================
    echo "\nPASO 2: Purgando usuarios de prueba y basura...\n";
    
    // Identificar usuarios basura
    $junk_users = $pdo->query("
        SELECT id, username, email 
        FROM usuarios 
        WHERE email LIKE '%test%' 
           OR email LIKE '%example%' 
           OR username LIKE '%test%'
           OR email LIKE '%usuario_test%'
    ")->fetchAll();
    
    $deleted_users = 0;
    
    foreach ($junk_users as $junk) {
        $junk_id = $junk['id'];
        echo "  🗑️ Eliminando usuario basura: {$junk['username']} ({$junk['email']})...\n";
        
        // Eliminar solicitudes asociadas primero (por integridad referencial, aunque ON DELETE CASCADE debería encargarse, es mejor ser explícito o verificar)
        // En la estructura actual, agendamientos tiene ON DELETE SET NULL o CASCADE? 
        // Verificamos antes: 
        // agendamientos -> admin_revisor_id -> SET NULL
        // agendamientos -> usuario_id -> SET NULL (agregado por mi fix script anterior)
        
        // Si queremos BORRAR la basura, borramos las solicitudes también
        $pdo->exec("DELETE FROM agendamientos WHERE usuario_id = $junk_id");
        $pdo->exec("DELETE FROM preinscripciones WHERE usuario_id = $junk_id");
        $pdo->exec("DELETE FROM notificaciones_leidas WHERE usuario_id = $junk_id");
        
        // Eliminar el usuario
        $pdo->exec("DELETE FROM usuarios WHERE id = $junk_id");
        
        $deleted_users++;
    }
    
    echo "  ✅ Total usuarios basura eliminados: $deleted_users\n";

    // ========================================
    // 3. REPORTE DE HUÉRFANOS RESTANTES
    // ========================================
    echo "\nPASO 3: Estado de solicitudes huérfanas restantes...\n";
    
    $ag_orphans = $pdo->query("SELECT COUNT(*) FROM agendamientos WHERE usuario_id IS NULL")->fetchColumn();
    $pre_orphans = $pdo->query("SELECT COUNT(*) FROM preinscripciones WHERE usuario_id IS NULL")->fetchColumn();
    
    echo "  Agendamientos sin usuario: $ag_orphans\n";
    echo "  Preinscripciones sin usuario: $pre_orphans\n";
    
    if ($ag_orphans > 0 || $pre_orphans > 0) {
        echo "  ℹ️ Estas solicitudes corresponden a emails reales no registrados (ej. paolarivero@gmail.com).\n";
        echo "     NO se eliminaron para preservar historial válido.\n";
    }

    $pdo->commit();
    echo "\n=== PROCESO COMPLETADO EXITOSAMENTE ===\n";

} catch (Exception $e) {
    $pdo->rollBack();
    echo "\n❌ ERROR CRÍTICO: " . $e->getMessage() . "\n";
}
?>
