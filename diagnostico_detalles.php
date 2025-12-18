<?php
/**
 * DIAGNÓSTICO - Verificar qué pasa en las páginas de detalle
 */

session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

echo "🔍 DIAGNÓSTICO - Páginas de Detalle\n";
echo str_repeat("=", 40) . "\n\n";

try {
    $pdo = getConnection();

    // Verificar usuario en sesión
    if (!isset($_SESSION['user_id'])) {
        echo "❌ ERROR: No hay usuario en sesión\n";
        exit(1);
    }

    $user_id = $_SESSION['user_id'];
    $user_email = $_SESSION['user_email'];

    echo "👤 USUARIO EN SESIÓN:\n";
    echo "   ID: $user_id\n";
    echo "   Email: $user_email\n\n";

    // Simular acceso a un agendamiento (usando el ID 10 que sabemos que existe)
    $agendamiento_id = 10;

    echo "📅 SIMULANDO ACCESO A AGENDAMIENTO ID: $agendamiento_id\n";

    $sql = "SELECT a.*, c.nombre as colegio_nombre, c.direccion as colegio_direccion,
                   c.telefono as colegio_telefono, c.email as colegio_email
            FROM agendamientos a
            JOIN colegios c ON a.colegio_id = c.id
            WHERE a.id = ? AND (a.usuario_id = ? OR (a.usuario_id IS NULL AND a.email_acudiente = ?))";

    $agendamiento = getRow($sql, [$agendamiento_id, $user_id, $user_email]);

    if (!$agendamiento) {
        echo "❌ ERROR: No se encontró el agendamiento o no pertenece al usuario\n";

        // Verificar si el agendamiento existe
        $ag_existe = getRow("SELECT * FROM agendamientos WHERE id = ?", [$agendamiento_id]);
        if ($ag_existe) {
            echo "ℹ️  El agendamiento SÍ existe en la base de datos:\n";
            echo "   ID: {$ag_existe['id']}\n";
            echo "   Usuario_ID: " . ($ag_existe['usuario_id'] ?? 'NULL') . "\n";
            echo "   Email: {$ag_existe['email_acudiente']}\n";
            echo "   Estado: {$ag_existe['estado']}\n";
            echo "   Nombre estudiante: {$ag_existe['nombre_estudiante']}\n\n";

            echo "🔍 ANÁLISIS:\n";
            if ($ag_existe['usuario_id'] == $user_id) {
                echo "   ✅ El agendamiento pertenece al usuario actual\n";
            } elseif ($ag_existe['usuario_id'] === null && $ag_existe['email_acudiente'] == $user_email) {
                echo "   ✅ El agendamiento tiene email matching (usuario_id NULL)\n";
            } else {
                echo "   ❌ El agendamiento NO pertenece al usuario actual\n";
                echo "   ❌ Usuario actual ID: $user_id, Email: $user_email\n";
                echo "   ❌ Agendamiento Usuario_ID: " . ($ag_existe['usuario_id'] ?? 'NULL') . ", Email: {$ag_existe['email_acudiente']}\n";
            }
        } else {
            echo "❌ El agendamiento ni siquiera existe\n";
        }
    } else {
        echo "✅ AGENDAMIENTO ENCONTRADO:\n";
        echo "   ID: {$agendamiento['id']}\n";
        echo "   Estudiante: {$agendamiento['nombre_estudiante']}\n";
        echo "   Estado: {$agendamiento['estado']}\n";
        echo "   Colegio: {$agendamiento['colegio_nombre']}\n";
        echo "   Usuario_ID: " . ($agendamiento['usuario_id'] ?? 'NULL') . "\n";
        echo "   Email: {$agendamiento['email_acudiente']}\n\n";

        // Verificar si estos datos parecen ser de prueba
        $es_prueba = false;
        if (stripos($agendamiento['nombre_estudiante'], 'test') !== false ||
            stripos($agendamiento['nombre_estudiante'], 'prueba') !== false ||
            stripos($agendamiento['email_acudiente'], 'example.com') !== false) {
            $es_prueba = true;
        }

        if ($es_prueba) {
            echo "⚠️  ALERTA: Los datos mostrados parecen ser de PRUEBA\n";
            echo "   - Nombre contiene 'test' o 'prueba'\n";
            echo "   - Email contiene 'example.com'\n\n";
        } else {
            echo "✅ Los datos parecen ser REALES\n\n";
        }
    }

    // Verificar también una preinscripción
    $preinscripcion_id = 23;

    echo "📝 SIMULANDO ACCESO A PREINSCRIPCIÓN ID: $preinscripcion_id\n";

    $sql = "SELECT p.*, c.nombre as colegio_nombre, c.direccion as colegio_direccion,
                   c.telefono as colegio_telefono, c.email as colegio_email
            FROM preinscripciones p
            JOIN colegios c ON p.colegio_id = c.id
            WHERE p.id = ? AND (p.usuario_id = ? OR (p.usuario_id IS NULL AND p.email_acudiente = ?))";

    $preinscripcion = getRow($sql, [$preinscripcion_id, $user_id, $user_email]);

    if (!$preinscripcion) {
        echo "❌ ERROR: No se encontró la preinscripción o no pertenece al usuario\n";
    } else {
        echo "✅ PREINSCRIPCIÓN ENCONTRADA:\n";
        echo "   ID: {$preinscripcion['id']}\n";
        echo "   Estudiante: {$preinscripcion['nombre_estudiante']}\n";
        echo "   Estado: {$preinscripcion['estado']}\n";
        echo "   Colegio: {$preinscripcion['colegio_nombre']}\n\n";
    }

} catch (Exception $e) {
    echo "❌ ERROR: " . $e->getMessage() . "\n";
}
?>