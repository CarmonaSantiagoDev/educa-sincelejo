<?php
// Script para instalar PHPMailer automáticamente
echo "<h1>📧 Instalación de PHPMailer</h1>";

// Verificar si Composer está disponible
$composerAvailable = false;
if (function_exists('exec')) {
    $output = [];
    exec('composer --version', $output, $returnCode);
    $composerAvailable = ($returnCode === 0);
}

if ($composerAvailable) {
    echo "<div style='background: #d1fae5; border: 1px solid #10b981; border-radius: 0.5rem; padding: 1rem; margin: 1rem 0;'>";
    echo "<h3 style='color: #065f46; margin-top: 0;'>✅ Composer detectado</h3>";
    echo "<p style='color: #065f46;'>Composer está disponible en tu sistema.</p>";
    echo "</div>";
    
    // Intentar instalar PHPMailer
    echo "<div style='background: #f0f9ff; border: 1px solid #0ea5e9; border-radius: 0.5rem; padding: 1rem; margin: 1rem 0;'>";
    echo "<h3 style='color: #0c4a6e; margin-top: 0;'>🔧 Instalando PHPMailer...</h3>";
    
    $output = [];
    exec('composer require phpmailer/phpmailer', $output, $returnCode);
    
    if ($returnCode === 0) {
        echo "<p style='color: #0c4a6e;'>✅ PHPMailer instalado correctamente.</p>";
        echo "<p style='color: #0c4a6e;'>Ahora puedes configurar el email SMTP en <code>config/smtp.php</code></p>";
    } else {
        echo "<p style='color: #dc2626;'>❌ Error al instalar PHPMailer.</p>";
        echo "<pre style='background: #1f2937; color: #f9fafb; padding: 1rem; border-radius: 0.5rem;'>";
        echo implode("\n", $output);
        echo "</pre>";
    }
    echo "</div>";
    
} else {
    echo "<div style='background: #fef3c7; border: 1px solid #f59e0b; border-radius: 0.5rem; padding: 1rem; margin: 1rem 0;'>";
    echo "<h3 style='color: #92400e; margin-top: 0;'>⚠️ Composer no detectado</h3>";
    echo "<p style='color: #92400e;'>Para instalar PHPMailer manualmente:</p>";
    echo "<ol style='color: #92400e; line-height: 1.6;'>";
    echo "<li>Descarga PHPMailer desde: <a href='https://github.com/PHPMailer/PHPMailer' target='_blank'>GitHub</a></li>";
    echo "<li>Extrae los archivos en la carpeta <code>vendor/phpmailer/phpmailer/</code></li>";
    echo "<li>Incluye el autoloader en tu código</li>";
    echo "</ol>";
    echo "</div>";
}

// Verificar si PHPMailer ya está instalado
if (file_exists('vendor/autoload.php')) {
    require_once 'vendor/autoload.php';
    if (class_exists('PHPMailer\PHPMailer\PHPMailer')) {
        echo "<div style='background: #d1fae5; border: 1px solid #10b981; border-radius: 0.5rem; padding: 1rem; margin: 1rem 0;'>";
        echo "<h3 style='color: #065f46; margin-top: 0;'>✅ PHPMailer ya está instalado</h3>";
        echo "<p style='color: #065f46;'>Puedes proceder a configurar el email SMTP.</p>";
        echo "</div>";
    }
}

// Mostrar instrucciones de configuración
echo "<div style='background: #f8fafc; padding: 1rem; border-radius: 0.5rem; margin: 1rem 0;'>";
echo "<h3>📋 Pasos para Configurar Email Real:</h3>";
echo "<ol style='line-height: 1.6;'>";
echo "<li><strong>Editar configuración:</strong> Abre <code>config/smtp.php</code></li>";
echo "<li><strong>Configurar Gmail:</strong> Cambia 'tu-email@gmail.com' por tu email real</li>";
echo "<li><strong>Contraseña de aplicación:</strong> Usa una contraseña de aplicación de Gmail (no tu contraseña normal)</li>";
echo "<li><strong>Probar:</strong> Ve a <a href='recuperar_password.php'>recuperar_password.php</a></li>";
echo "</ol>";
echo "</div>";

// Enlaces de navegación
echo "<div style='margin: 2rem 0; text-align: center;'>";
echo "<a href='config/smtp.php' style='background: #3b82f6; color: white; padding: 0.75rem 1.5rem; text-decoration: none; border-radius: 0.5rem; margin: 0 0.5rem;'>⚙️ Configurar SMTP</a>";
echo "<a href='recuperar_password.php' style='background: #059669; color: white; padding: 0.75rem 1.5rem; text-decoration: none; border-radius: 0.5rem; margin: 0 0.5rem;'>🔑 Probar Email</a>";
echo "<a href='index.php' style='background: #64748b; color: white; padding: 0.75rem 1.5rem; text-decoration: none; border-radius: 0.5rem; margin: 0 0.5rem;'>🏠 Ir al Inicio</a>";
echo "</div>";
?> 