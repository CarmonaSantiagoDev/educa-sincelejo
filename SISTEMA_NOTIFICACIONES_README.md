# 🔔 SISTEMA DE NOTIFICACIONES - EDUCA SINCELEJO

## 📋 Descripción

El Sistema de Notificaciones automáticas informa a los usuarios cuando las instituciones educativas responden a sus solicitudes de agendamiento. Cuando un administrador actualiza el estado de un agendamiento (confirmado/cancelado), el sistema envía automáticamente:

- **Email de notificación** al usuario
- **Notificación en tiempo real** en el dashboard
- **Indicador visual** con badge de notificaciones no leídas

## 🚀 Funcionamiento

### 1. **Actualización de Agendamiento**
Cuando un administrador responde a un agendamiento desde el panel administrativo:

```php
// En api/agendamientos.php
$result = executeQuery($sql, [$estado, $mensaje, $userId, $agendamientoId]);

if ($result) {
    // ✅ ENVÍO AUTOMÁTICO DE NOTIFICACIÓN
    $notificacionEnviada = enviarNotificacionAgendamiento($agendamientoId, $estado, $mensaje);
}
```

### 2. **Envío de Email**
La función `enviarNotificacionAgendamiento()` en `includes/functions.php`:

- Genera un email HTML profesional
- Incluye detalles del agendamiento
- Adapta el contenido según el estado (confirmado/cancelado)
- Maneja errores y logging

### 3. **Notificaciones en Dashboard**
- **Badge en tiempo real**: Muestra cantidad de notificaciones no leídas
- **Panel de notificaciones**: Lista completa con filtros por estado
- **Actualización automática**: Cada 30 segundos
- **Indicadores visuales**: Colores y iconos según el estado

## 📧 Configuración de Email

### Para Desarrollo (Local)
- Los emails se muestran como enlaces en pantalla
- No se envían emails reales
- Configurado automáticamente

### Para Producción

1. **Instalar PHPMailer**:
```bash
composer require phpmailer/phpmailer
```

2. **Crear archivo `config/smtp.php`**:
```php
<?php
return [
    'host' => 'smtp.gmail.com',
    'port' => 587,
    'username' => 'tu-email@gmail.com',
    'password' => 'tu-app-password',
    'encryption' => 'tls',
    'from_email' => 'noreply@matriculas-sincelejo.com',
    'from_name' => 'Sistema de Matrículas Sincelejo'
];
```

3. **Configuraciones por Proveedor**:

#### Gmail
```php
'host' => 'smtp.gmail.com',
'port' => 587,
'encryption' => 'tls'
```
- Usa "Contraseña de aplicación", no tu contraseña normal
- Activa la verificación en 2 pasos primero

#### Outlook/Hotmail
```php
'host' => 'smtp-mail.outlook.com',
'port' => 587,
'encryption' => 'tls'
```

#### Otro Proveedor
Ajusta los parámetros según tu proveedor SMTP.

## 🧪 Pruebas

### Script de Prueba
Accede a `test_notificaciones.php` para:

- ✅ Verificar configuración de email
- 📅 Ver agendamientos recientes
- 🧪 Enviar notificaciones de prueba
- 🔍 Diagnosticar problemas

### Verificación Manual

1. **Crear un agendamiento** desde el dashboard de visitante
2. **Ir al panel administrativo** → Agendamientos
3. **Actualizar el estado** del agendamiento
4. **Verificar**:
   - Email recibido por el usuario
   - Notificación en dashboard del usuario
   - Badge actualizado en la barra de navegación

## 📱 Interfaz de Usuario

### Dashboard del Visitante

#### Barra de Navegación
- **Botón de notificaciones** con badge rojo
- **Indicador de cantidad** de notificaciones no leídas

#### Panel de Notificaciones
- **Estadísticas**: Total, confirmados, cancelados
- **Lista cronológica** de notificaciones recientes
- **Indicadores visuales** por estado
- **Tiempo transcurrido** desde cada notificación

### Panel Administrativo
- **Actualización automática** del estado
- **Envío automático** de notificaciones
- **Confirmación visual** de envío exitoso

## 🔧 Archivos Involucrados

### Core
- `includes/functions.php` - Función `enviarNotificacionAgendamiento()`
- `api/agendamientos.php` - API de actualización con notificaciones
- `api/notificaciones.php` - API para obtener notificaciones

### Interfaz
- `dashboard_visitante.php` - Panel de notificaciones del usuario
- `admin/agendamientos.php` - Gestión de agendamientos

### Configuración
- `config/smtp.php` - Configuración SMTP (crear para producción)
- `test_notificaciones.php` - Script de pruebas

## 📊 Base de Datos

### Campos Utilizados
```sql
agendamientos:
- estado (ENUM: 'pendiente', 'confirmado', 'cancelado')
- mensaje_confirmacion (TEXT) - Respuesta de la institución
- fecha_revision (TIMESTAMP) - Cuándo se actualizó
- admin_revisor_id (INT) - Quién actualizó
```

### Consultas de Notificaciones
```sql
-- Notificaciones de las últimas 24 horas
SELECT a.*, c.nombre as colegio_nombre,
       TIMESTAMPDIFF(MINUTE, a.fecha_revision, NOW()) as minutos_desde_revision
FROM agendamientos a
JOIN colegios c ON a.colegio_id = c.id
WHERE a.email_acudiente = ?
AND a.fecha_revision IS NOT NULL
AND a.fecha_revision >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
ORDER BY a.fecha_revision DESC
```

## 🚨 Solución de Problemas

### Email No Se Envía

1. **Verificar configuración SMTP** en `config/smtp.php`
2. **Comprobar credenciales** (usuario/contraseña)
3. **Revisar logs** del servidor web
4. **Probar con script de prueba** `test_notificaciones.php`

### Notificaciones No Aparecen

1. **Verificar conexión a API** `api/notificaciones.php`
2. **Comprobar JavaScript** en dashboard
3. **Revisar permisos de sesión** del usuario
4. **Verificar datos en base de datos**

### Badge No Se Actualiza

1. **Comprobar intervalo de actualización** (30 segundos)
2. **Verificar función `cargarNotificaciones()`**
3. **Revisar respuesta de API** de notificaciones

## 📈 Métricas y Monitoreo

### Estadísticas Disponibles
- **Total de notificaciones** en 24 horas
- **Notificaciones por estado** (confirmado/cancelado)
- **Tasa de envío exitoso** de emails
- **Tiempo de respuesta** de instituciones

### Logs
- **Envío de emails** en `error_log()`
- **Errores de API** en logs del servidor
- **Actualizaciones de agendamientos** auditadas

## 🔒 Seguridad

- **Validación de estados** permitidos
- **Sanitización de mensajes** HTML
- **Verificación de permisos** de usuario
- **Logging de actividades** sensibles

## 🎯 Próximas Mejoras

- [ ] **Notificaciones push** (browser notifications)
- [ ] **SMS para notificaciones** críticas
- [ ] **Recordatorios automáticos** de visitas
- [ ] **Plantillas personalizables** por institución
- [ ] **Historial completo** de notificaciones
- [ ] **Filtros avanzados** en panel de notificaciones

---

## 📞 Soporte

Para problemas con el sistema de notificaciones:

1. **Revisar logs** del servidor
2. **Usar script de pruebas** `test_notificaciones.php`
3. **Verificar configuración SMTP**
4. **Comprobar conectividad** de email

**¡El sistema de notificaciones garantiza que ningún usuario se pierda las respuestas de las instituciones!** 🎉