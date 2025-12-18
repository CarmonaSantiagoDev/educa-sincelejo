<?php
/**
 * DIAGNÓSTICO COMPLETO - Sistema de Notificaciones y Último Login
 * Script para verificar que todas las mejoras estén funcionando
 */

require_once 'config/database.php';
require_once 'includes/functions.php';

echo "<h1>🔍 DIAGNÓSTICO COMPLETO</h1>";
echo "<h2>Sistema de Notificaciones y Último Login</h2>";
echo "<h3>Sistema Educa Sincelejo</h3>";
echo "<hr>";

// Verificar estructura de la base de datos
echo "<h3>📊 Estructura de Base de Datos</h3>";

// Verificar campo last_login
try {
    $pdo = getConnection();
    $result = $pdo->query("SHOW COLUMNS FROM usuarios LIKE 'last_login'");
    $lastLoginExists = $result->rowCount() > 0;

    if ($lastLoginExists) {
        echo "<div style='background: #d4edda; border: 1px solid #c3e6cb; border-radius: 0.5rem; padding: 1rem; margin: 1rem 0;'>";
        echo "<h4 style='color: #155724; margin-top: 0;'>✅ Campo last_login agregado correctamente</h4>";
        echo "</div>";
    } else {
        echo "<div style='background: #f8d7da; border: 1px solid #f5c6cb; border-radius: 0.5rem; padding: 1rem; margin: 1rem 0;'>";
        echo "<h4 style='color: #721c24; margin-top: 0;'>❌ Campo last_login faltante</h4>";
        echo "<p>Ejecuta: <code>php ejecutar_migracion_last_login.php</code></p>";
        echo "</div>";
    }
} catch (Exception $e) {
    echo "<div style='background: #f8d7da; border: 1px solid #f5c6cb; border-radius: 0.5rem; padding: 1rem; margin: 1rem 0;'>";
    echo "<h4 style='color: #721c24; margin-top: 0;'>❌ Error de conexión a BD</h4>";
    echo "<p>" . $e->getMessage() . "</p>";
    echo "</div>";
}

// Verificar usuarios con último login
echo "<h3>👥 Usuarios con Último Login</h3>";
try {
    $sql = "SELECT id, nombre, email, last_login FROM usuarios WHERE rol = 'visitante' ORDER BY last_login DESC LIMIT 10";
    $usuarios = getRows($sql);

    if (count($usuarios) > 0) {
        echo "<table style='width: 100%; border-collapse: collapse; margin: 1rem 0;'>";
        echo "<tr style='background: #f8f9fa;'><th style='border: 1px solid #dee2e6; padding: 0.5rem;'>Nombre</th><th style='border: 1px solid #dee2e6; padding: 0.5rem;'>Email</th><th style='border: 1px solid #dee2e6; padding: 0.5rem;'>Último Login</th></tr>";

        foreach ($usuarios as $usuario) {
            $lastLogin = $usuario['last_login'] ? date('d/m/Y H:i:s', strtotime($usuario['last_login'])) : 'Nunca';
            echo "<tr>";
            echo "<td style='border: 1px solid #dee2e6; padding: 0.5rem;'>{$usuario['nombre']}</td>";
            echo "<td style='border: 1px solid #dee2e6; padding: 0.5rem;'>{$usuario['email']}</td>";
            echo "<td style='border: 1px solid #dee2e6; padding: 0.5rem;'>{$lastLogin}</td>";
            echo "</tr>";
        }

        echo "</table>";
    } else {
        echo "<div style='background: #fff3cd; border: 1px solid #ffeaa7; border-radius: 0.5rem; padding: 1rem; margin: 1rem 0;'>";
        echo "<h4 style='color: #856404; margin-top: 0;'>⚠️ No hay usuarios visitantes registrados</h4>";
        echo "</div>";
    }
} catch (Exception $e) {
    echo "<div style='background: #f8d7da; border: 1px solid #f5c6cb; border-radius: 0.5rem; padding: 1rem; margin: 1rem 0;'>";
    echo "<h4 style='color: #721c24; margin-top: 0;'>❌ Error al consultar usuarios</h4>";
    echo "<p>" . $e->getMessage() . "</p>";
    echo "</div>";
}

// Verificar agendamientos recientes para notificaciones
echo "<h3>📅 Agendamientos para Notificaciones</h3>";
try {
    $sql = "SELECT a.id, a.nombre_estudiante, a.estado, a.fecha_revision, a.mensaje_confirmacion, c.nombre as colegio_nombre, u.nombre as admin_revisor
            FROM agendamientos a
            JOIN colegios c ON a.colegio_id = c.id
            LEFT JOIN usuarios u ON a.admin_revisor_id = u.id
            WHERE a.fecha_revision IS NOT NULL
            AND a.fecha_revision >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
            ORDER BY a.fecha_revision DESC";

    $agendamientos = getRows($sql);

    if (count($agendamientos) > 0) {
        echo "<div style='background: #d1ecf1; border: 1px solid #bee5eb; border-radius: 0.5rem; padding: 1rem; margin: 1rem 0;'>";
        echo "<h4 style='color: #0c5460; margin-top: 0;'>✅ Agendamientos recientes encontrados</h4>";
        echo "<p>Estos agendamientos deberían generar notificaciones en el dashboard.</p>";
        echo "</div>";

        echo "<table style='width: 100%; border-collapse: collapse; margin: 1rem 0;'>";
        echo "<tr style='background: #f8f9fa;'><th style='border: 1px solid #dee2e6; padding: 0.5rem;'>ID</th><th style='border: 1px solid #dee2e6; padding: 0.5rem;'>Estudiante</th><th style='border: 1px solid #dee2e6; padding: 0.5rem;'>Estado</th><th style='border: 1px solid #dee2e6; padding: 0.5rem;'>Colegio</th><th style='border: 1px solid #dee2e6; padding: 0.5rem;'>Revisado por</th><th style='border: 1px solid #dee2e6; padding: 0.5rem;'>Fecha Revisión</th></tr>";

        foreach ($agendamientos as $agendamiento) {
            $estadoColor = '';
            switch ($agendamiento['estado']) {
                case 'confirmado': $estadoColor = '#28a745'; break;
                case 'cancelado': $estadoColor = '#dc3545'; break;
                default: $estadoColor = '#ffc107';
            }

            echo "<tr>";
            echo "<td style='border: 1px solid #dee2e6; padding: 0.5rem;'>{$agendamiento['id']}</td>";
            echo "<td style='border: 1px solid #dee2e6; padding: 0.5rem;'>{$agendamiento['nombre_estudiante']}</td>";
            echo "<td style='border: 1px solid #dee2e6; padding: 0.5rem;'><span style='color: {$estadoColor}; font-weight: bold;'>{$agendamiento['estado']}</span></td>";
            echo "<td style='border: 1px solid #dee2e6; padding: 0.5rem;'>{$agendamiento['colegio_nombre']}</td>";
            echo "<td style='border: 1px solid #dee2e6; padding: 0.5rem;'>{$agendamiento['admin_revisor']}</td>";
            echo "<td style='border: 1px solid #dee2e6; padding: 0.5rem;'>" . date('d/m/Y H:i', strtotime($agendamiento['fecha_revision'])) . "</td>";
            echo "</tr>";
        }

        echo "</table>";
    } else {
        echo "<div style='background: #fff3cd; border: 1px solid #ffeaa7; border-radius: 0.5rem; padding: 1rem; margin: 1rem 0;'>";
        echo "<h4 style='color: #856404; margin-top: 0;'>⚠️ No hay agendamientos recientes</h4>";
        echo "<p>No se encontraron agendamientos actualizados en las últimas 24 horas.</p>";
        echo "<p><strong>Para probar:</strong> Actualiza el estado de algún agendamiento desde el panel administrativo.</p>";
        echo "</div>";
    }
} catch (Exception $e) {
    echo "<div style='background: #f8d7da; border: 1px solid #f5c6cb; border-radius: 0.5rem; padding: 1rem; margin: 1rem 0;'>";
    echo "<h4 style='color: #721c24; margin-top: 0;'>❌ Error al consultar agendamientos</h4>";
    echo "<p>" . $e->getMessage() . "</p>";
    echo "</div>";
}

// Verificar configuración de email
echo "<h3>📧 Configuración de Email para Notificaciones</h3>";
$smtpConfigFile = __DIR__ . '/config/smtp.php';

if (file_exists($smtpConfigFile)) {
    $smtpConfig = include $smtpConfigFile;
    echo "<div style='background: #d1ecf1; border: 1px solid #bee5eb; border-radius: 0.5rem; padding: 1rem; margin: 1rem 0;'>";
    echo "<h4 style='color: #0c5460; margin-top: 0;'>✅ Configuración SMTP encontrada</h4>";
    echo "<p><strong>Host:</strong> {$smtpConfig['host']}</p>";
    echo "<p><strong>Puerto:</strong> {$smtpConfig['port']}</p>";
    echo "<p><strong>Usuario:</strong> " . (isset($smtpConfig['username']) && $smtpConfig['username'] !== 'tu-email@gmail.com' ? 'Configurado' : '❌ No configurado') . "</p>";
    echo "<p><strong>Contraseña:</strong> " . (isset($smtpConfig['password']) && !empty($smtpConfig['password']) ? 'Configurada' : '❌ No configurada') . "</p>";
    echo "</div>";
} else {
    echo "<div style='background: #fff3cd; border: 1px solid #ffeaa7; border-radius: 0.5rem; padding: 1rem; margin: 1rem 0;'>";
    echo "<h4 style='color: #856404; margin-top: 0;'>⚠️ Configuración SMTP no encontrada</h4>";
    echo "<p>Para envío real de emails, crea el archivo <code>config/smtp.php</code></p>";
    echo "<p>En desarrollo, los emails se muestran como enlaces en pantalla.</p>";
    echo "</div>";
}

// Verificar archivos modificados
echo "<h3>📁 Archivos del Sistema</h3>";
$archivosRequeridos = [
    'includes/functions.php' => 'Función enviarNotificacionAgendamiento()',
    'api/agendamientos.php' => 'Envío automático de notificaciones',
    'api/notificaciones.php' => 'API de notificaciones',
    'dashboard_visitante.php' => 'Sistema de notificaciones en dashboard',
    'dashboard_visitante_inicio.php' => 'Mostrar último login correcto',
    'login_visitante.php' => 'Registrar último login',
    'agregar_campo_last_login.sql' => 'Script de migración',
    'ejecutar_migracion_last_login.php' => 'Ejecutor de migración'
];

echo "<table style='width: 100%; border-collapse: collapse; margin: 1rem 0;'>";
echo "<tr style='background: #f8f9fa;'><th style='border: 1px solid #dee2e6; padding: 0.5rem;'>Archivo</th><th style='border: 1px solid #dee2e6; padding: 0.5rem;'>Estado</th><th style='border: 1px solid #dee2e6; padding: 0.5rem;'>Propósito</th></tr>";

foreach ($archivosRequeridos as $archivo => $proposito) {
    $existe = file_exists(__DIR__ . '/' . $archivo);
    $estado = $existe ? '✅ Existe' : '❌ Faltante';
    $color = $existe ? '#d4edda' : '#f8d7da';

    echo "<tr style='background: {$color};'>";
    echo "<td style='border: 1px solid #dee2e6; padding: 0.5rem;'><code>{$archivo}</code></td>";
    echo "<td style='border: 1px solid #dee2e6; padding: 0.5rem;'>{$estado}</td>";
    echo "<td style='border: 1px solid #dee2e6; padding: 0.5rem;'>{$proposito}</td>";
    echo "</tr>";
}

echo "</table>";

// Instrucciones finales
echo "<hr>";
echo "<h3>🚀 INSTRUCCIONES PARA PROBAR EL SISTEMA</h3>";
echo "<div style='background: #f8f9fa; border: 1px solid #dee2e6; border-radius: 0.5rem; padding: 1rem; margin: 1rem 0;'>";
echo "<h4>Para probar las notificaciones:</h4>";
echo "<ol>";
echo "<li><strong>Inicia sesión</strong> como visitante en el dashboard</li>";
echo "<li><strong>Ve al panel administrativo</strong> → Agendamientos</li>";
echo "<li><strong>Actualiza el estado</strong> de algún agendamiento (confirma/cancela)</li>";
echo "<li><strong>Regresa al dashboard del visitante</strong></li>";
echo "<li><strong>Verifica:</strong> Badge con número, panel de notificaciones, email enviado</li>";
echo "</ol>";
echo "</div>";

echo "<div style='background: #f8f9fa; border: 1px solid #dee2e6; border-radius: 0.5rem; padding: 1rem; margin: 1rem 0;'>";
echo "<h4>Para probar el último login:</h4>";
echo "<ol>";
echo "<li><strong>Cierra sesión</strong> del dashboard</li>";
echo "<li><strong>Vuelve a iniciar sesión</strong> como visitante</li>";
echo "<li><strong>Verifica</strong> que la hora del 'Última sesión' sea correcta</li>";
echo "</ol>";
echo "</div>";

echo "<div style='background: #d1ecf1; border: 1px solid #bee5eb; border-radius: 0.5rem; padding: 1rem; margin: 1rem 0;'>";
echo "<h4 style='color: #0c5460; margin-top: 0;'>🔧 Solución de Problemas</h4>";
echo "<ul>";
echo "<li><strong>Notificaciones no aparecen:</strong> Verifica conexión a internet y API</li>";
echo "<li><strong>Hora incorrecta:</strong> Asegúrate de que el campo last_login se actualice</li>";
echo "<li><strong>Emails no se envían:</strong> Configura config/smtp.php para producción</li>";
echo "<li><strong>Badge no se actualiza:</strong> Revisa la consola del navegador (F12)</li>";
echo "</ul>";
echo "</div>";
?>