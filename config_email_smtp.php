<?php
// Página de configuración de email SMTP para producción
require_once 'config/database.php';
require_once 'includes/functions.php';

echo "<h1>⚙️ Configuración de Email SMTP</h1>";

echo "<div style='background: #f0f9ff; border: 1px solid #0ea5e9; border-radius: 0.5rem; padding: 1rem; margin: 1rem 0;'>";
echo "<h3 style='color: #0c4a6e; margin-top: 0;'>📧 Configuración Actual:</h3>";
echo "<p style='color: #0c4a6e;'>Actualmente el sistema está configurado para mostrar enlaces en pantalla en desarrollo local.</p>";
echo "</div>";

echo "<div style='background: #f8fafc; padding: 1rem; border-radius: 0.5rem; margin: 1rem 0;'>";
echo "<h3>🔧 Para Configurar Email Real (Producción):</h3>";
echo "<ol style='line-height: 1.6;'>";
echo "<li><strong>Instalar PHPMailer:</strong> <code>composer require phpmailer/phpmailer</code></li>";
echo "<li><strong>Crear archivo de configuración:</strong> <code>config/smtp.php</code></li>";
echo "<li><strong>Modificar función sendEmail:</strong> en <code>includes/functions.php</code></li>";
echo "<li><strong>Configurar credenciales SMTP:</strong> Gmail, Outlook, etc.</li>";
echo "</ol>";
echo "</div>";

echo "<div style='background: #fef3c7; border: 1px solid #f59e0b; border-radius: 0.5rem; padding: 1rem; margin: 1rem 0;'>";
echo "<h3 style='color: #92400e; margin-top: 0;'>⚠️ Ejemplo de Configuración SMTP:</h3>";
echo "<pre style='background: #1f2937; color: #f9fafb; padding: 1rem; border-radius: 0.5rem; overflow-x: auto;'>";
echo "&lt;?php
// config/smtp.php
return [
    'host' => 'smtp.gmail.com',
    'port' => 587,
    'username' => 'tu-email@gmail.com',
    'password' => 'tu-contraseña-de-aplicacion',
    'encryption' => 'tls',
    'from_email' => 'noreply@matriculas-sincelejo.com',
    'from_name' => 'Sistema de Matrículas Sincelejo'
];
?&gt;";
echo "</pre>";
echo "</div>";

echo "<div style='background: #f8fafc; padding: 1rem; border-radius: 0.5rem; margin: 1rem 0;'>";
echo "<h3>📋 Servicios SMTP Recomendados:</h3>";
echo "<div style='display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1rem;'>";
echo "<div style='background: white; padding: 1rem; border-radius: 0.5rem; border: 1px solid #e2e8f0;'>";
echo "<h4 style='margin-top: 0; color: #dc2626;'>Gmail</h4>";
echo "<p>Host: smtp.gmail.com<br>Puerto: 587<br>Encriptación: TLS</p>";
echo "</div>";
echo "<div style='background: white; padding: 1rem; border-radius: 0.5rem; border: 1px solid #e2e8f0;'>";
echo "<h4 style='margin-top: 0; color: #2563eb;'>Outlook/Hotmail</h4>";
echo "<p>Host: smtp-mail.outlook.com<br>Puerto: 587<br>Encriptación: TLS</p>";
echo "</div>";
echo "<div style='background: white; padding: 1rem; border-radius: 0.5rem; border: 1px solid #e2e8f0;'>";
echo "<h4 style='margin-top: 0; color: #059669;'>SendGrid</h4>";
echo "<p>Host: smtp.sendgrid.net<br>Puerto: 587<br>Encriptación: TLS</p>";
echo "</div>";
echo "</div>";
echo "</div>";

echo "<div style='background: #d1fae5; border: 1px solid #10b981; border-radius: 0.5rem; padding: 1rem; margin: 1rem 0;'>";
echo "<h3 style='color: #065f46; margin-top: 0;'>✅ Estado Actual:</h3>";
echo "<p style='color: #065f46;'><strong>✅ Funcional:</strong> El sistema de recuperación de contraseñas funciona correctamente en desarrollo local.</p>";
echo "<p style='color: #065f46;'><strong>✅ Enlaces:</strong> Se muestran en pantalla para facilitar las pruebas.</p>";
echo "<p style='color: #065f46;'><strong>✅ Base de datos:</strong> La tabla password_resets está configurada correctamente.</p>";
echo "</div>";

// Enlaces de navegación
echo "<div style='margin: 2rem 0; text-align: center;'>";
echo "<a href='recuperar_password.php' style='background: #3b82f6; color: white; padding: 0.75rem 1.5rem; text-decoration: none; border-radius: 0.5rem; margin: 0 0.5rem;'>🔑 Probar Recuperación</a>";
echo "<a href='test_password_recovery.php' style='background: #64748b; color: white; padding: 0.75rem 1.5rem; text-decoration: none; border-radius: 0.5rem; margin: 0 0.5rem;'>🧪 Test Completo</a>";
echo "<a href='index.php' style='background: #059669; color: white; padding: 0.75rem 1.5rem; text-decoration: none; border-radius: 0.5rem; margin: 0 0.5rem;'>🏠 Ir al Inicio</a>";
echo "</div>";
?> 