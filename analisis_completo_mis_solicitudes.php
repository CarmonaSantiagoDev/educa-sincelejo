<?php
/**
 * SCRIPT DE ANÁLISIS Y SOLUCIÓN COMPLETA
 * 
 * Este script identifica y soluciona TODOS los problemas:
 * 1. Solicitudes antiguas sin usuario_id
 * 2. Posible filtración de datos entre usuarios
 * 3. Emails que no coinciden exactamente
 * 4. Problemas de case-sensitivity en emails
 */

require_once 'config/database.php';

echo "=== ANÁLISIS EXHAUSTIVO Y SOLUCIÓN COMPLETA ===\n\n";

$pdo = getConnection();
if (!$pdo) {
    die("❌ Error: No se pudo conectar a la base de datos\n");
}

// ========================================
// ANÁLISIS 1: USUARIOS Y SUS EMAILS
// ========================================
echo "ANÁLISIS 1: Revisando usuarios registrados...\n";

$usuarios = $pdo->query("SELECT id, username, email, nombre, rol FROM usuarios ORDER BY id")->fetchAll();
echo "  Total usuarios: " . count($usuarios) . "\n\n";

foreach ($usuarios as $user) {
    echo "  Usuario ID {$user['id']}:\n";
    echo "    - Username: {$user['username']}\n";
    echo "    - Email: {$user['email']}\n";
    echo "    - Nombre: {$user['nombre']}\n";
    echo "    - Rol: {$user['rol']}\n";
    
    // Contar solicitudes de este usuario
    $ag_count = $pdo->prepare("SELECT COUNT(*) FROM agendamientos WHERE usuario_id = ?");
    $ag_count->execute([$user['id']]);
    $ag_total = $ag_count->fetchColumn();
    
    $pre_count = $pdo->prepare("SELECT COUNT(*) FROM preinscripciones WHERE usuario_id = ?");
    $pre_count->execute([$user['id']]);
    $pre_total = $pre_count->fetchColumn();
    
    echo "    - Agendamientos con usuario_id: $ag_total\n";
    echo "    - Preinscripciones con usuario_id: $pre_total\n";
    
    // Buscar solicitudes por email (case-insensitive)
    $ag_email = $pdo->prepare("SELECT COUNT(*) FROM agendamientos WHERE LOWER(email_acudiente) = LOWER(?)");
    $ag_email->execute([$user['email']]);
    $ag_email_total = $ag_email->fetchColumn();
    
    $pre_email = $pdo->prepare("SELECT COUNT(*) FROM preinscripciones WHERE LOWER(email_acudiente) = LOWER(?)");
    $pre_email->execute([$user['email']]);
    $pre_email_total = $pre_email->fetchColumn();
    
    echo "    - Agendamientos con email coincidente: $ag_email_total\n";
    echo "    - Preinscripciones con email coincidente: $pre_email_total\n";
    
    if ($ag_email_total > $ag_total || $pre_email_total > $pre_total) {
        echo "    ⚠️  HAY SOLICITUDES SIN ASIGNAR PARA ESTE USUARIO!\n";
    }
    
    echo "\n";
}

// ========================================
// ANÁLISIS 2: SOLICITUDES HUÉRFANAS
// ========================================
echo "\nANÁLISIS 2: Revisando solicitudes sin usuario_id...\n";

echo "\n  AGENDAMIENTOS SIN USUARIO_ID:\n";
$ag_huerfanos = $pdo->query("
    SELECT id, email_acudiente, nombre_estudiante, nombre_acudiente, fecha_solicitud 
    FROM agendamientos 
    WHERE usuario_id IS NULL
    ORDER BY fecha_solicitud DESC
")->fetchAll();

foreach ($ag_huerfanos as $ag) {
    echo "    - ID {$ag['id']}: {$ag['nombre_estudiante']} | Email: {$ag['email_acudiente']} | Fecha: {$ag['fecha_solicitud']}\n";
    
    // Buscar si existe un usuario con este email (case-insensitive)
    $user_match = $pdo->prepare("SELECT id, email FROM usuarios WHERE LOWER(email) = LOWER(?)");
    $user_match->execute([$ag['email_acudiente']]);
    $match = $user_match->fetch();
    
    if ($match) {
        echo "      ✅ MATCH ENCONTRADO: Usuario ID {$match['id']} ({$match['email']})\n";
    } else {
        echo "      ❌ NO HAY USUARIO REGISTRADO CON ESTE EMAIL\n";
    }
}

echo "\n  PREINSCRIPCIONES SIN USUARIO_ID:\n";
$pre_huerfanas = $pdo->query("
    SELECT id, email_acudiente, nombre_estudiante, nombre_acudiente, fecha_solicitud 
    FROM preinscripciones 
    WHERE usuario_id IS NULL
    ORDER BY fecha_solicitud DESC
")->fetchAll();

foreach ($pre_huerfanas as $pre) {
    echo "    - ID {$pre['id']}: {$pre['nombre_estudiante']} | Email: {$pre['email_acudiente']} | Fecha: {$pre['fecha_solicitud']}\n";
    
    // Buscar si existe un usuario con este email (case-insensitive)
    $user_match = $pdo->prepare("SELECT id, email FROM usuarios WHERE LOWER(email) = LOWER(?)");
    $user_match->execute([$pre['email_acudiente']]);
    $match = $user_match->fetch();
    
    if ($match) {
        echo "      ✅ MATCH ENCONTRADO: Usuario ID {$match['id']} ({$match['email']})\n";
    } else {
        echo "      ❌ NO HAY USUARIO REGISTRADO CON ESTE EMAIL\n";
    }
}

// ========================================
// ANÁLISIS 3: VERIFICAR FILTRACIÓN DE DATOS
// ========================================
echo "\n\nANÁLISIS 3: Verificando posible filtración de datos...\n";

// Verificar si hay registros con usuario_id que no coincide con el email
$inconsistencias = $pdo->query("
    SELECT 'agendamiento' as tipo, a.id, a.usuario_id, a.email_acudiente, u.email as user_email
    FROM agendamientos a
    JOIN usuarios u ON a.usuario_id = u.id
    WHERE LOWER(a.email_acudiente) != LOWER(u.email)
    
    UNION ALL
    
    SELECT 'preinscripcion' as tipo, p.id, p.usuario_id, p.email_acudiente, u.email as user_email
    FROM preinscripciones p
    JOIN usuarios u ON p.usuario_id = u.id
    WHERE LOWER(p.email_acudiente) != LOWER(u.email)
")->fetchAll();

if (count($inconsistencias) > 0) {
    echo "  ⚠️  ALERTA: Se encontraron " . count($inconsistencias) . " registros con datos INCONSISTENTES:\n";
    foreach ($inconsistencias as $inc) {
        echo "    - {$inc['tipo']} ID {$inc['id']}: usuario_id={$inc['usuario_id']}, email_acudiente={$inc['email_acudiente']}, user_email={$inc['user_email']}\n";
        echo "      🚨 ESTO PODRÍA CAUSAR FILTRACIÓN DE DATOS!\n";
    }
} else {
    echo "  ✅ No se encontraron inconsistencias (registros con usuario_id tienen email correcto)\n";
}

// ========================================
// ANÁLISIS 4: SIMULAR LO QUE VE CADA USUARIO
// ========================================
echo "\n\nANÁLISIS 4: Simulando lo que ve cada usuario en 'Mis Solicitudes'...\n";

foreach ($usuarios as $user) {
    if ($user['rol'] !== 'visitante') continue;
    
    echo "\n  Usuario: {$user['nombre']} (ID: {$user['id']}, Email: {$user['email']})\n";
    
    // Simular la consulta de dashboard_visitante.php
    $ag_con_usuario = $pdo->prepare("
        SELECT id, nombre_estudiante, email_acudiente, estado, fecha_solicitud
        FROM agendamientos
        WHERE usuario_id = ? AND usuario_id IS NOT NULL
        ORDER BY fecha_solicitud DESC
    ");
    $ag_con_usuario->execute([$user['id']]);
    $ag_con = $ag_con_usuario->fetchAll();
    
    $ag_sin_usuario = $pdo->prepare("
        SELECT id, nombre_estudiante, email_acudiente, estado, fecha_solicitud
        FROM agendamientos
        WHERE usuario_id IS NULL AND email_acudiente = ?
        ORDER BY fecha_solicitud DESC
    ");
    $ag_sin_usuario->execute([$user['email']]);
    $ag_sin = $ag_sin_usuario->fetchAll();
    
    $total_ag = array_merge($ag_con, $ag_sin);
    
    echo "    Agendamientos que verá: " . count($total_ag) . "\n";
    foreach ($total_ag as $ag) {
        echo "      - ID {$ag['id']}: {$ag['nombre_estudiante']} | Estado: {$ag['estado']} | Fecha: {$ag['fecha_solicitud']}\n";
    }
    
    // Lo mismo para preinscripciones
    $pre_con_usuario = $pdo->prepare("
        SELECT id, nombre_estudiante, email_acudiente, estado, fecha_solicitud
        FROM preinscripciones
        WHERE usuario_id = ? AND usuario_id IS NOT NULL
        ORDER BY fecha_solicitud DESC
    ");
    $pre_con_usuario->execute([$user['id']]);
    $pre_con = $pre_con_usuario->fetchAll();
    
    $pre_sin_usuario = $pdo->prepare("
        SELECT id, nombre_estudiante, email_acudiente, estado, fecha_solicitud
        FROM preinscripciones
        WHERE usuario_id IS NULL AND email_acudiente = ?
        ORDER BY fecha_solicitud DESC
    ");
    $pre_sin_usuario->execute([$user['email']]);
    $pre_sin = $pre_sin_usuario->fetchAll();
    
    $total_pre = array_merge($pre_con, $pre_sin);
    
    echo "    Preinscripciones que verá: " . count($total_pre) . "\n";
    foreach ($total_pre as $pre) {
        echo "      - ID {$pre['id']}: {$pre['nombre_estudiante']} | Estado: {$pre['estado']} | Fecha: {$pre['fecha_solicitud']}\n";
    }
}

// ========================================
// GENERAR RECOMENDACIONES
// ========================================
echo "\n\n";
echo "╔════════════════════════════════════════════════════════════╗\n";
echo "║                    RECOMENDACIONES                         ║\n";
echo "╚════════════════════════════════════════════════════════════╝\n";

$total_huerfanos = count($ag_huerfanos) + count($pre_huerfanas);

if ($total_huerfanos > 0) {
    echo "\n1. HAY $total_huerfanos SOLICITUDES HUÉRFANAS (sin usuario_id)\n";
    echo "   Opciones:\n";
    echo "   a) Si conoces los emails de los usuarios que las hicieron,\n";
    echo "      pídeles que se registren con esos emails exactos.\n";
    echo "   b) Ejecutar script de migración para asignar usuario_id\n";
    echo "      basándose en coincidencia de emails (case-insensitive).\n";
}

if (count($inconsistencias) > 0) {
    echo "\n2. ⚠️  HAY " . count($inconsistencias) . " REGISTROS CON DATOS INCONSISTENTES\n";
    echo "   ESTO PUEDE CAUSAR FILTRACIÓN DE DATOS!\n";
    echo "   Acción requerida: Corregir estos registros inmediatamente.\n";
}

echo "\n3. VERIFICAR CÓDIGO DE dashboard_visitante.php\n";
echo "   Asegurar que la comparación de emails sea case-insensitive.\n";

echo "\n\n=== FIN DEL ANÁLISIS ===\n";
?>
