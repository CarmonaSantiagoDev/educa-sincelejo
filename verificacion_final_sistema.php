<?php
/**
 * SCRIPT DE VERIFICACIÓN FINAL
 * 
 * Verifica que el sistema "Mis Solicitudes" funcione correctamente
 */

require_once 'config/database.php';

echo "=== VERIFICACIÓN FINAL DEL SISTEMA ===\n\n";

$pdo = getConnection();
if (!$pdo) {
    die("❌ Error: No se pudo conectar a la base de datos\n");
}

$errores = [];
$advertencias = [];
$exitos = [];

// ========================================
// TEST 1: VERIFICAR ESTRUCTURA DE BD
// ========================================
echo "TEST 1: Verificando estructura de base de datos...\n";

$tables = ['agendamientos', 'preinscripciones', 'usuarios'];
foreach ($tables as $table) {
    $exists = $pdo->query("SHOW TABLES LIKE '$table'")->fetch();
    if ($exists) {
        $exitos[] = "✅ Tabla '$table' existe";
        
        // Verificar columna usuario_id (excepto para usuarios que usa 'id')
        if ($table === 'usuarios') {
            $col = $pdo->query("SHOW COLUMNS FROM $table LIKE 'id'")->fetch();
            if ($col) {
                $exitos[] = "✅ Columna 'id' existe en '$table'";
            } else {
                $errores[] = "❌ Columna 'id' NO existe en '$table'";
            }
        } else {
            $col = $pdo->query("SHOW COLUMNS FROM $table LIKE 'usuario_id'")->fetch();
            if ($col) {
                $exitos[] = "✅ Columna 'usuario_id' existe en '$table'";
            } else {
                $errores[] = "❌ Columna 'usuario_id' NO existe en '$table'";
            }
        }
    } else {
        $errores[] = "❌ Tabla '$table' NO existe";
    }
}

echo "\n";

// ========================================
// TEST 2: VERIFICAR INTEGRIDAD DE DATOS
// ========================================
echo "TEST 2: Verificando integridad de datos...\n";

// Verificar que no haya registros con usuario_id inválido
$invalid_ag = $pdo->query("
    SELECT COUNT(*) as total
    FROM agendamientos a
    LEFT JOIN usuarios u ON a.usuario_id = u.id
    WHERE a.usuario_id IS NOT NULL AND u.id IS NULL
")->fetchColumn();

if ($invalid_ag == 0) {
    $exitos[] = "✅ No hay agendamientos con usuario_id inválido";
} else {
    $errores[] = "❌ Hay $invalid_ag agendamientos con usuario_id inválido";
}

$invalid_pre = $pdo->query("
    SELECT COUNT(*) as total
    FROM preinscripciones p
    LEFT JOIN usuarios u ON p.usuario_id = u.id
    WHERE p.usuario_id IS NOT NULL AND u.id IS NULL
")->fetchColumn();

if ($invalid_pre == 0) {
    $exitos[] = "✅ No hay preinscripciones con usuario_id inválido";
} else {
    $errores[] = "❌ Hay $invalid_pre preinscripciones con usuario_id inválido";
}

// Verificar que usuario_id coincida con email
$mismatch_ag = $pdo->query("
    SELECT COUNT(*) as total
    FROM agendamientos a
    JOIN usuarios u ON a.usuario_id = u.id
    WHERE LOWER(a.email_acudiente) != LOWER(u.email)
")->fetchColumn();

if ($mismatch_ag == 0) {
    $exitos[] = "✅ Todos los agendamientos con usuario_id tienen email coincidente";
} else {
    $errores[] = "❌ Hay $mismatch_ag agendamientos con email no coincidente";
}

$mismatch_pre = $pdo->query("
    SELECT COUNT(*) as total
    FROM preinscripciones p
    JOIN usuarios u ON p.usuario_id = u.id
    WHERE LOWER(p.email_acudiente) != LOWER(u.email)
")->fetchColumn();

if ($mismatch_pre == 0) {
    $exitos[] = "✅ Todas las preinscripciones con usuario_id tienen email coincidente";
} else {
    $errores[] = "❌ Hay $mismatch_pre preinscripciones con email no coincidente";
}

echo "\n";

// ========================================
// TEST 3: VERIFICAR CÓDIGO DE dashboard_visitante.php
// ========================================
echo "TEST 3: Verificando código de dashboard_visitante.php...\n";

$dashboard_code = file_get_contents('dashboard_visitante.php');

if (strpos($dashboard_code, 'LOWER(a.email_acudiente) = LOWER(?)') !== false) {
    $exitos[] = "✅ dashboard_visitante.php usa comparación case-insensitive para agendamientos";
} else {
    $errores[] = "❌ dashboard_visitante.php NO usa comparación case-insensitive para agendamientos";
}

if (strpos($dashboard_code, 'LOWER(p.email_acudiente) = LOWER(?)') !== false) {
    $exitos[] = "✅ dashboard_visitante.php usa comparación case-insensitive para preinscripciones";
} else {
    $errores[] = "❌ dashboard_visitante.php NO usa comparación case-insensitive para preinscripciones";
}

echo "\n";

// ========================================
// TEST 4: VERIFICAR API
// ========================================
echo "TEST 4: Verificando API de agendamientos...\n";

$api_code = file_get_contents('api/agendamientos.php');

if (strpos($api_code, 'LOWER(email_acudiente) = LOWER(?)') !== false) {
    $exitos[] = "✅ API usa comparación case-insensitive";
} else {
    $errores[] = "❌ API NO usa comparación case-insensitive";
}

echo "\n";

// ========================================
// TEST 5: SIMULAR CONSULTA DE USUARIO
// ========================================
echo "TEST 5: Simulando consulta de 'Mis Solicitudes'...\n";

$usuarios = $pdo->query("SELECT id, email, nombre FROM usuarios WHERE rol = 'visitante' LIMIT 3")->fetchAll();

foreach ($usuarios as $user) {
    echo "\n  Usuario: {$user['nombre']} ({$user['email']})\n";
    
    // Simular consulta de agendamientos
    $ag_con_usuario = $pdo->prepare("
        SELECT COUNT(*) as total
        FROM agendamientos
        WHERE usuario_id = ? AND usuario_id IS NOT NULL
    ");
    $ag_con_usuario->execute([$user['id']]);
    $ag_con = $ag_con_usuario->fetchColumn();
    
    $ag_sin_usuario = $pdo->prepare("
        SELECT COUNT(*) as total
        FROM agendamientos
        WHERE usuario_id IS NULL AND LOWER(email_acudiente) = LOWER(?)
    ");
    $ag_sin_usuario->execute([$user['email']]);
    $ag_sin = $ag_sin_usuario->fetchColumn();
    
    $total_ag = $ag_con + $ag_sin;
    
    echo "    - Agendamientos: $total_ag (con usuario_id: $ag_con, por email: $ag_sin)\n";
    
    // Simular consulta de preinscripciones
    $pre_con_usuario = $pdo->prepare("
        SELECT COUNT(*) as total
        FROM preinscripciones
        WHERE usuario_id = ? AND usuario_id IS NOT NULL
    ");
    $pre_con_usuario->execute([$user['id']]);
    $pre_con = $pre_con_usuario->fetchColumn();
    
    $pre_sin_usuario = $pdo->prepare("
        SELECT COUNT(*) as total
        FROM preinscripciones
        WHERE usuario_id IS NULL AND LOWER(email_acudiente) = LOWER(?)
    ");
    $pre_sin_usuario->execute([$user['email']]);
    $pre_sin = $pre_sin_usuario->fetchColumn();
    
    $total_pre = $pre_con + $pre_sin;
    
    echo "    - Preinscripciones: $total_pre (con usuario_id: $pre_con, por email: $pre_sin)\n";
    
    if ($total_ag > 0 || $total_pre > 0) {
        $exitos[] = "✅ Usuario '{$user['nombre']}' puede ver sus solicitudes";
    }
}

echo "\n";

// ========================================
// TEST 6: VERIFICAR SOLICITUDES HUÉRFANAS
// ========================================
echo "TEST 6: Verificando solicitudes huérfanas...\n";

$ag_huerfanos = $pdo->query("SELECT COUNT(*) FROM agendamientos WHERE usuario_id IS NULL")->fetchColumn();
$pre_huerfanas = $pdo->query("SELECT COUNT(*) FROM preinscripciones WHERE usuario_id IS NULL")->fetchColumn();

if ($ag_huerfanos > 0 || $pre_huerfanas > 0) {
    $advertencias[] = "⚠️  Hay " . ($ag_huerfanos + $pre_huerfanas) . " solicitudes huérfanas (sin usuario_id)";
    echo "  ℹ️  Esto es normal si esos emails no tienen usuarios registrados\n";
} else {
    $exitos[] = "✅ No hay solicitudes huérfanas";
}

echo "\n";

// ========================================
// REPORTE FINAL
// ========================================
echo "\n";
echo "╔════════════════════════════════════════════════════════════╗\n";
echo "║              REPORTE DE VERIFICACIÓN FINAL                 ║\n";
echo "╚════════════════════════════════════════════════════════════╝\n";

echo "\n✅ ÉXITOS (" . count($exitos) . "):\n";
foreach ($exitos as $exito) {
    echo "  $exito\n";
}

if (count($advertencias) > 0) {
    echo "\n⚠️  ADVERTENCIAS (" . count($advertencias) . "):\n";
    foreach ($advertencias as $advertencia) {
        echo "  $advertencia\n";
    }
}

if (count($errores) > 0) {
    echo "\n❌ ERRORES (" . count($errores) . "):\n";
    foreach ($errores as $error) {
        echo "  $error\n";
    }
    echo "\n🚨 ATENCIÓN: Hay errores que deben ser corregidos\n";
} else {
    echo "\n🎉 ¡SISTEMA FUNCIONANDO CORRECTAMENTE!\n";
    echo "\nEl sistema 'Mis Solicitudes' está operativo y seguro.\n";
    echo "Los usuarios pueden ver todas sus solicitudes correctamente.\n";
}

echo "\n=== FIN DE LA VERIFICACIÓN ===\n";
?>
