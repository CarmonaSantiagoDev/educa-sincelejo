<?php
// Guía paso a paso para configurar Gmail SMTP
echo "<h1>📧 Configuración de Gmail SMTP</h1>";

echo "<div style='background: #f0f9ff; border: 1px solid #0ea5e9; border-radius: 0.5rem; padding: 1rem; margin: 1rem 0;'>";
echo "<h3 style='color: #0c4a6e; margin-top: 0;'>🔧 Pasos para Configurar Gmail:</h3>";
echo "</div>";

echo "<div style='background: #f8fafc; padding: 1rem; border-radius: 0.5rem; margin: 1rem 0;'>";
echo "<h3>📋 Paso 1: Habilitar Verificación en 2 Pasos</h3>";
echo "<ol style='line-height: 1.6;'>";
echo "<li>Ve a tu <a href='https://myaccount.google.com/' target='_blank'>Cuenta de Google</a></li>";
echo "<li>Selecciona <strong>Seguridad</strong> en el menú lateral</li>";
echo "<li>Busca <strong>Verificación en 2 pasos</strong> y actívala</li>";
echo "<li>Sigue las instrucciones para configurarla</li>";
echo "</ol>";
echo "</div>";

echo "<div style='background: #f8fafc; padding: 1rem; border-radius: 0.5rem; margin: 1rem 0;'>";
echo "<h3>🔑 Paso 2: Crear Contraseña de Aplicación</h3>";
echo "<ol style='line-height: 1.6;'>";
echo "<li>En la misma página de <strong>Seguridad</strong></li>";
echo "<li>Busca <strong>Contraseñas de aplicación</strong></li>";
echo "<li>Haz clic en <strong>Contraseñas de aplicación</strong></li>";
echo "<li>Selecciona <strong>Otra (nombre personalizado)</strong></li>";
echo "<li>Escribe un nombre como <strong>Matrículas Sincelejo</strong></li>";
echo "<li>Haz clic en <strong>Generar</strong></li>";
echo "<li><strong>¡IMPORTANTE!</strong> Copia la contraseña de 16 caracteres que aparece</li>";
echo "</ol>";
echo "</div>";

echo "<div style='background: #f8fafc; padding: 1rem; border-radius: 0.5rem; margin: 1rem 0;'>";
echo "<h3>⚙️ Paso 3: Configurar el Archivo SMTP</h3>";
echo "<ol style='line-height: 1.6;'>";
echo "<li>Abre el archivo <code>config/smtp.php</code></li>";
echo "<li>Cambia <code>'tu-email@gmail.com'</code> por tu email real</li>";
echo "<li>Cambia <code>'tu-contraseña-de-aplicacion'</code> por la contraseña de 16 caracteres que generaste</li>";
echo "<li>Guarda el archivo</li>";
echo "</ol>";
echo "</div>";

echo "<div style='background: #fef3c7; border: 1px solid #f59e0b; border-radius: 0.5rem; padding: 1rem; margin: 1rem 0;'>";
echo "<h3 style='color: #92400e; margin-top: 0;'>⚠️ Ejemplo de Configuración:</h3>";
echo "<pre style='background: #1f2937; color: #f9fafb; padding: 1rem; border-radius: 0.5rem; overflow-x: auto;'>";
echo "return [
    'host' => 'smtp.gmail.com',
    'port' => 587,
    'username' => 'miemail@gmail.com',        // Tu email real
    'password' => 'abcd efgh ijkl mnop',      // Contraseña de aplicación
    'encryption' => 'tls',
    'from_email' => 'noreply@matriculas-sincelejo.com',
    'from_name' => 'Sistema de Matrículas Sincelejo'
];";
echo "</pre>";
echo "</div>";

echo "<div style='background: #f8fafc; padding: 1rem; border-radius: 0.5rem; margin: 1rem 0;'>";
echo "<h3>🧪 Paso 4: Probar la Configuración</h3>";
echo "<ol style='line-height: 1.6;'>";
echo "<li>Instala PHPMailer: <a href='instalar_phpmailer.php'>instalar_phpmailer.php</a></li>";
echo "<li>Ve a <a href='recuperar_password.php'>recuperar_password.php</a></li>";
echo "<li>Ingresa un email válido</li>";
echo "<li>Verifica que recibas el email de recuperación</li>";
echo "</ol>";
echo "</div>";

echo "<div style='background: #d1fae5; border: 1px solid #10b981; border-radius: 0.5rem; padding: 1rem; margin: 1rem 0;'>";
echo "<h3 style='color: #065f46; margin-top: 0;'>✅ Ventajas de Gmail SMTP:</h3>";
echo "<ul style='color: #065f46; line-height: 1.6;'>";
echo "<li>✅ Confiable y estable</li>";
echo "<li>✅ Límite de 500 emails por día</li>";
echo "<li>✅ Fácil de configurar</li>";
echo "<li>✅ Gratuito</li>";
echo "<li>✅ Bueno para desarrollo y producción</li>";
echo "</ul>";
echo "</div>";

echo "<div style='background: #fef3c7; border: 1px solid #f59e0b; border-radius: 0.5rem; padding: 1rem; margin: 1rem 0;'>";
echo "<h3 style='color: #92400e; margin-top: 0;'>🔒 Seguridad:</h3>";
echo "<ul style='color: #92400e; line-height: 1.6;'>";
echo "<li>🔒 Nunca uses tu contraseña normal de Gmail</li>";
echo "<li>🔒 Usa siempre contraseñas de aplicación</li>";
echo "<li>🔒 Mantén la verificación en 2 pasos activada</li>";
echo "<li>🔒 No compartas las credenciales SMTP</li>";
echo "</ul>";
echo "</div>";

// Enlaces de navegación
echo "<div style='margin: 2rem 0; text-align: center;'>";
echo "<a href='instalar_phpmailer.php' style='background: #3b82f6; color: white; padding: 0.75rem 1.5rem; text-decoration: none; border-radius: 0.5rem; margin: 0 0.5rem;'>📦 Instalar PHPMailer</a>";
echo "<a href='config/smtp.php' style='background: #059669; color: white; padding: 0.75rem 1.5rem; text-decoration: none; border-radius: 0.5rem; margin: 0 0.5rem;'>⚙️ Configurar SMTP</a>";
echo "<a href='recuperar_password.php' style='background: #f59e0b; color: white; padding: 0.75rem 1.5rem; text-decoration: none; border-radius: 0.5rem; margin: 0 0.5rem;'>🧪 Probar Email</a>";
echo "<a href='index.php' style='background: #64748b; color: white; padding: 0.75rem 1.5rem; text-decoration: none; border-radius: 0.5rem; margin: 0 0.5rem;'>🏠 Ir al Inicio</a>";
echo "</div>";
?> 