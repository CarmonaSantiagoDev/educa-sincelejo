<?php
/**
 * SCRIPT DE MANTENIMIENTO AUTOMÁTICO
 *
 * Este script se puede ejecutar periódicamente para asegurar que
 * todos los usuarios tengan datos de prueba y el sistema funcione correctamente.
 */

require_once 'config/database.php';
require_once 'includes/functions.php';
require_once 'poblador_datos_prueba.php';

echo "=== MANTENIMIENTO AUTOMÁTICO DEL SISTEMA ===\n";
echo "Fecha: " . date('d/m/Y H:i:s') . "\n\n";

try {
    $pdo = getConnection();

    // 1. Poblar usuarios sin datos
    echo "1. POBLANDO USUARIOS SIN DATOS:\n";
    $poblador = new PobladorDatosPrueba();
    $poblador->poblarUsuariosSinDatos();

    // 2. Verificar integridad de datos
    echo "2. VERIFICANDO INTEGRIDAD DE DATOS:\n";

    // Usuarios sin registros
    $sql = "SELECT COUNT(*) as total FROM usuarios u
            LEFT JOIN agendamientos a ON u.id = a.usuario_id
            LEFT JOIN preinscripciones p ON u.id = p.usuario_id
            WHERE a.id IS NULL AND p.id IS NULL AND u.activo = 1";
    $sinRegistros = getRow($sql);
    echo "✓ Usuarios sin registros: {$sinRegistros['total']}\n";

    // Registros sin usuario asignado
    $sql = "SELECT COUNT(*) as total FROM agendamientos WHERE usuario_id IS NULL";
    $ag_sin_usuario = getRow($sql);
    echo "✓ Agendamientos sin usuario: {$ag_sin_usuario['total']}\n";

    $sql = "SELECT COUNT(*) as total FROM preinscripciones WHERE usuario_id IS NULL";
    $pre_sin_usuario = getRow($sql);
    echo "✓ Preinscripciones sin usuario: {$pre_sin_usuario['total']}\n";

    // 3. Estadísticas generales
    echo "3. ESTADÍSTICAS GENERALES:\n";

    $sql = "SELECT COUNT(*) as total FROM usuarios WHERE activo = 1";
    $total_usuarios = getRow($sql);
    echo "✓ Total usuarios activos: {$total_usuarios['total']}\n";

    $sql = "SELECT COUNT(*) as total FROM agendamientos";
    $total_agendamientos = getRow($sql);
    echo "✓ Total agendamientos: {$total_agendamientos['total']}\n";

    $sql = "SELECT COUNT(*) as total FROM preinscripciones";
    $total_preinscripciones = getRow($sql);
    echo "✓ Total preinscripciones: {$total_preinscripciones['total']}\n";

    // 4. Verificar funcionamiento de notificaciones
    echo "4. PRUEBA DE NOTIFICACIONES:\n";

    // Obtener un usuario de prueba
    $sql = "SELECT id, nombre, email FROM usuarios WHERE activo = 1 LIMIT 1";
    $usuario_prueba = getRow($sql);

    if ($usuario_prueba) {
        echo "Probando notificaciones para: {$usuario_prueba['nombre']} (ID: {$usuario_prueba['id']})\n";

        // Simular sesión
        $_SESSION['usuario_id'] = $usuario_prueba['id'];
        $_SESSION['email'] = $usuario_prueba['email'];

        // Contar notificaciones
        $sql = "
            SELECT COUNT(*) as total FROM (
                SELECT 'agendamiento' as tipo, a.id
                FROM agendamientos a
                WHERE a.usuario_id = ?
                UNION ALL
                SELECT 'preinscripcion' as tipo, p.id
                FROM preinscripciones p
                WHERE p.usuario_id = ?
            ) as notificaciones";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([$usuario_prueba['id'], $usuario_prueba['id']]);
        $notificaciones = $stmt->fetch();

        echo "✓ Notificaciones encontradas: {$notificaciones['total']}\n";
    }

    echo "\n=== MANTENIMIENTO COMPLETADO EXITOSAMENTE ===\n";

} catch (Exception $e) {
    echo "❌ ERROR EN MANTENIMIENTO: " . $e->getMessage() . "\n";
}
?>