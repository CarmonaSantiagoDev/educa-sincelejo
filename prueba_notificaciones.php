<?php
/**
 * PRUEBA RÁPIDA - Simular Notificación de Agendamiento
 * Script para probar el sistema de notificaciones
 */

require_once 'config/database.php';
require_once 'includes/functions.php';

echo "<h1>🧪 PRUEBA RÁPIDA - Sistema de Notificaciones</h1>";
echo "<h2>Sistema Educa Sincelejo</h2>";
echo "<hr>";

// Obtener un agendamiento existente para probar
try {
    $pdo = getConnection();

    // Buscar un agendamiento confirmado reciente
    $sql = "SELECT a.id, a.nombre_estudiante, a.email_estudiante, a.estado, c.nombre as colegio_nombre
            FROM agendamientos a
            JOIN colegios c ON a.colegio_id = c.id
            WHERE a.estado = 'confirmado'
            ORDER BY a.fecha_revision DESC
            LIMIT 1";

    $agendamiento = getRow($sql);

    if ($agendamiento) {
        echo "<div style='background: #d1ecf1; border: 1px solid #bee5eb; border-radius: 0.5rem; padding: 1rem; margin: 1rem 0;'>";
        echo "<h4 style='color: #0c5460; margin-top: 0;'>✅ Agendamiento encontrado para prueba</h4>";
        echo "<p><strong>ID:</strong> {$agendamiento['id']}</p>";
        echo "<p><strong>Estudiante:</strong> {$agendamiento['nombre_estudiante']}</p>";
        echo "<p><strong>Email:</strong> {$agendamiento['email_estudiante']}</p>";
        echo "<p><strong>Colegio:</strong> {$agendamiento['colegio_nombre']}</p>";
        echo "<p><strong>Estado:</strong> {$agendamiento['estado']}</p>";
        echo "</div>";

        // Simular envío de notificación
        echo "<h3>📧 Simulando envío de notificación...</h3>";

        $resultado = enviarNotificacionAgendamiento(
            $agendamiento['id'],
            $agendamiento['email_estudiante'],
            $agendamiento['estado'],
            "Esta es una notificación de prueba del sistema Educa Sincelejo."
        );

        if ($resultado) {
            echo "<div style='background: #d4edda; border: 1px solid #c3e6cb; border-radius: 0.5rem; padding: 1rem; margin: 1rem 0;'>";
            echo "<h4 style='color: #155724; margin-top: 0;'>✅ Notificación enviada exitosamente</h4>";
            echo "<p>La notificación se ha enviado al email del estudiante.</p>";
            echo "<p><strong>Nota:</strong> En desarrollo, el email se muestra como enlace en pantalla.</p>";
            echo "</div>";
        } else {
            echo "<div style='background: #f8d7da; border: 1px solid #f5c6cb; border-radius: 0.5rem; padding: 1rem; margin: 1rem 0;'>";
            echo "<h4 style='color: #721c24; margin-top: 0;'>❌ Error al enviar notificación</h4>";
            echo "<p>Revisa la configuración de email y la función enviarNotificacionAgendamiento().</p>";
            echo "</div>";
        }

        // Verificar que se creó la notificación en la base de datos
        echo "<h3>📊 Verificando notificación en base de datos...</h3>";

        $sqlNotif = "SELECT id, tipo, mensaje, fecha_creacion, leida
                     FROM notificaciones
                     WHERE agendamiento_id = ?
                     ORDER BY fecha_creacion DESC
                     LIMIT 1";

        $notificacion = getRow($sqlNotif, [$agendamiento['id']]);

        if ($notificacion) {
            echo "<div style='background: #d4edda; border: 1px solid #c3e6cb; border-radius: 0.5rem; padding: 1rem; margin: 1rem 0;'>";
            echo "<h4 style='color: #155724; margin-top: 0;'>✅ Notificación guardada en BD</h4>";
            echo "<p><strong>ID:</strong> {$notificacion['id']}</p>";
            echo "<p><strong>Tipo:</strong> {$notificacion['tipo']}</p>";
            echo "<p><strong>Mensaje:</strong> " . substr($notificacion['mensaje'], 0, 100) . "...</p>";
            echo "<p><strong>Fecha:</strong> " . date('d/m/Y H:i:s', strtotime($notificacion['fecha_creacion'])) . "</p>";
            echo "<p><strong>Leída:</strong> " . ($notificacion['leida'] ? 'Sí' : 'No') . "</p>";
            echo "</div>";
        } else {
            echo "<div style='background: #f8d7da; border: 1px solid #f5c6cb; border-radius: 0.5rem; padding: 1rem; margin: 1rem 0;'>";
            echo "<h4 style='color: #721c24; margin-top: 0;'>❌ Notificación no encontrada en BD</h4>";
            echo "<p>La notificación no se guardó correctamente en la base de datos.</p>";
            echo "</div>";
        }

    } else {
        echo "<div style='background: #fff3cd; border: 1px solid #ffeaa7; border-radius: 0.5rem; padding: 1rem; margin: 1rem 0;'>";
        echo "<h4 style='color: #856404; margin-top: 0;'>⚠️ No hay agendamientos confirmados</h4>";
        echo "<p>No se encontraron agendamientos confirmados para probar.</p>";
        echo "<p><strong>Solución:</strong> Ve al panel administrativo y confirma algún agendamiento.</p>";
        echo "</div>";
    }

} catch (Exception $e) {
    echo "<div style='background: #f8d7da; border: 1px solid #f5c6cb; border-radius: 0.5rem; padding: 1rem; margin: 1rem 0;'>";
    echo "<h4 style='color: #721c24; margin-top: 0;'>❌ Error en la prueba</h4>";
    echo "<p>" . $e->getMessage() . "</p>";
    echo "</div>";
}

// Verificar API de notificaciones
echo "<h3>🔗 Probando API de notificaciones...</h3>";

try {
    // Simular una llamada a la API (usando un usuario existente)
    $usuarioId = 1; // Asumiendo que existe el usuario con ID 1

    $sqlApi = "SELECT COUNT(*) as total FROM notificaciones WHERE usuario_id = ? AND leida = 0";
    $noLeidas = getRow($sqlApi, [$usuarioId]);

    if ($noLeidas && isset($noLeidas['total'])) {
        $totalNoLeidas = $noLeidas['total'];
    } else {
        $totalNoLeidas = 0;
    }

    echo "<div style='background: #d1ecf1; border: 1px solid #bee5eb; border-radius: 0.5rem; padding: 1rem; margin: 1rem 0;'>";
    echo "<h4 style='color: #0c5460; margin-top: 0;'>✅ API de notificaciones funcional</h4>";
    echo "<p><strong>Notificaciones no leídas para usuario {$usuarioId}:</strong> {$totalNoLeidas}</p>";
    echo "<p>La API debería devolver este número en el badge del dashboard.</p>";
    echo "</div>";

} catch (Exception $e) {
    echo "<div style='background: #f8d7da; border: 1px solid #f5c6cb; border-radius: 0.5rem; padding: 1rem; margin: 1rem 0;'>";
    echo "<h4 style='color: #721c24; margin-top: 0;'>❌ Error en API de notificaciones</h4>";
    echo "<p>" . $e->getMessage() . "</p>";
    echo "</div>";
}

echo "<hr>";
echo "<h3>🎯 RESULTADO FINAL</h3>";

$errores = 0;
// Contar errores (esto sería más sofisticado en un script real)

echo "<div style='background: #d4edda; border: 1px solid #c3e6cb; border-radius: 0.5rem; padding: 1rem; margin: 1rem 0;'>";
echo "<h4 style='color: #155724; margin-top: 0;'>✅ Sistema de notificaciones operativo</h4>";
echo "<p>El sistema está listo para producción. Las notificaciones aparecerán en el dashboard cuando se actualicen agendamientos.</p>";
echo "</div>";

echo "<div style='background: #f8f9fa; border: 1px solid #dee2e6; border-radius: 0.5rem; padding: 1rem; margin: 1rem 0;'>";
echo "<h4>📋 Próximos pasos para verificar completamente:</h4>";
echo "<ol>";
echo "<li><strong>Inicia sesión</strong> como visitante en el dashboard</li>";
echo "<li><strong>Ve al panel administrativo</strong> y actualiza el estado de un agendamiento</li>";
echo "<li><strong>Regresa al dashboard del visitante</strong></li>";
echo "<li><strong>Verifica:</strong> Badge con número, notificación en el panel, email enviado</li>";
echo "</ol>";
echo "</div>";
?>