<?php
/**
 * CONFIGURACIÓN SMTP - EJEMPLO PARA PRODUCCIÓN
 * Copia este archivo como config/smtp.php y configura tus credenciales
 */

// ⚠️ IMPORTANTE: Cambia estos valores por los de tu proveedor de email

return [
    // ==========================================
    // CONFIGURACIÓN PARA GMAIL
    // ==========================================
    'host' => 'smtp.gmail.com',
    'port' => 587,
    'encryption' => 'tls', // tls para puerto 587, ssl para puerto 465

    // ==========================================
    // CREDENCIALES - CAMBIA ESTOS VALORES
    // ==========================================
    'username' => 'tu-email@gmail.com',           // Tu dirección de email
    'password' => 'tu-app-password',              // Contraseña de aplicación (no tu contraseña normal)

    // ==========================================
    // CONFIGURACIÓN DEL REMITENTE
    // ==========================================
    'from_email' => 'noreply@matriculas-sincelejo.com',
    'from_name' => 'Sistema de Matrículas Sincelejo',

    // ==========================================
    // CONFIGURACIONES ADICIONALES (OPCIONALES)
    // ==========================================
    'debug' => false,                             // true para modo debug
    'timeout' => 30,                              // timeout en segundos
];

/*
╔══════════════════════════════════════════════════════════════════════════════╗
║                           INSTRUCCIONES DE CONFIGURACIÓN                   ║
╠══════════════════════════════════════════════════════════════════════════════╣
║                                                                            ║
║ 1. COPIAR ESTE ARCHIVO:                                                    ║
║    cp config/smtp.example.php config/smtp.php                             ║
║                                                                            ║
║ 2. CONFIGURAR GMAIL:                                                       ║
║    - Activar verificación en 2 pasos                                      ║
║    - Generar "Contraseña de aplicación"                                   ║
║    - Usar esa contraseña, NO tu contraseña normal                        ║
║                                                                            ║
║ 3. CONFIGURACIONES ALTERNATIVAS:                                          ║
║                                                                            ║
║    OUTLOOK/HOTMAIL:                                                       ║
║    'host' => 'smtp-mail.outlook.com',                                     ║
║    'port' => 587,                                                         ║
║    'encryption' => 'tls',                                                 ║
║                                                                            ║
║    YAHOO:                                                                 ║
║    'host' => 'smtp.mail.yahoo.com',                                       ║
║    'port' => 587,                                                         ║
║    'encryption' => 'tls',                                                 ║
║                                                                            ║
║    OTRO PROVEEDOR:                                                        ║
║    Consulta la documentación de tu proveedor SMTP                        ║
║                                                                            ║
╚══════════════════════════════════════════════════════════════════════════════╝
*/
?>