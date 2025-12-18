# Educa Sincelejo - Sistema de Matrículas

## 📚 Descripción

Educa Sincelejo es una plataforma web completa para la gestión de matrículas escolares en la ciudad de Sincelejo, Sucre. El sistema permite a los padres de familia buscar, consultar y realizar pre-inscripciones en diferentes colegios de la región, mientras que los administradores pueden gestionar toda la información de los colegios, cupos y pre-inscripciones.

## ✨ Características Principales

### 🏠 Página Principal
- **Búsqueda de Colegios**: Filtros por etapa educativa, ubicación y características
- **Colegios Destacados**: Sistema de destacados para mostrar colegios prioritarios
- **Información Detallada**: Cupos disponibles, costos, fechas de inscripción
- **Modal de Cupos**: Consulta en tiempo real de disponibilidad por grado
- **Diseño Responsivo**: Optimizado para dispositivos móviles y desktop

### 👤 Portal de Visitantes
- **Registro de Usuarios**: Sistema de registro con validación de email
- **Inicio de Sesión**: Autenticación segura con recuperación de contraseñas
- **Dashboard Personalizado**: 
  - Perfil de usuario
  - Historial de pre-inscripciones
  - Consulta de cupos por colegio
  - Chatbot integrado para asistencia
- **Pre-inscripciones**: Proceso completo de solicitud de cupos

### 🔧 Panel de Administración
- **Gestión de Colegios**: CRUD completo con imágenes y información detallada
- **Gestión de Cupos**: Control de disponibilidad por etapa y grado
- **Fechas de Inscripción**: Configuración de períodos de inscripción
- **Pre-inscripciones**: Revisión y gestión de solicitudes
- **Usuarios**: Administración de cuentas de visitantes
- **Reportes**: Estadísticas y reportes del sistema
- **Chatbot**: Configuración del asistente virtual

## 🛠️ Tecnologías Utilizadas

- **Backend**: PHP 7.4+
- **Base de Datos**: MySQL/MariaDB
- **Frontend**: HTML5, CSS3, JavaScript (Vanilla)
- **Librerías**: 
  - Font Awesome (iconos)
  - PHPMailer (envío de emails)
  - Google Fonts (Inter)
- **Servidor**: WAMP/XAMPP compatible

## 📁 Estructura del Proyecto

```
matriculas/
├── admin/                     # Panel de administración
│   ├── dashboard.php         # Dashboard principal
│   ├── colegios.php          # Gestión de colegios
│   ├── cupos.php             # Gestión de cupos
│   ├── preinscripciones.php  # Gestión de pre-inscripciones
│   └── usuarios.php          # Gestión de usuarios
├── api/                      # APIs del sistema
├── assets/                   # Recursos estáticos
│   ├── css/                  # Hojas de estilo
│   └── js/                   # JavaScript
├── config/                   # Configuraciones
│   └── database.php          # Conexión a base de datos
├── database/                 # Scripts de base de datos
│   └── matriculas_sincelejo.sql
├── includes/                 # Funciones y utilidades
│   └── functions.php         # Funciones principales
├── uploads/                  # Archivos subidos
├── index.php                 # Página principal
├── login_visitante.php       # Login de visitantes
├── registro_visitante.php    # Registro de visitantes
└── dashboard_visitante_*.php # Dashboards de visitantes
```

## 🚀 Instalación

### Requisitos Previos
- PHP 7.4 o superior
- MySQL 5.7 o MariaDB 10.2+
- Servidor web (Apache/Nginx)
- Extensiones PHP: mysqli, mbstring, json

### Pasos de Instalación

1. **Clonar o descargar el proyecto**
   ```bash
   git clone [url-del-repositorio]
   cd matriculas
   ```

2. **Configurar la base de datos**
   - Crear una base de datos MySQL
   - Importar el archivo `database/matriculas_sincelejo.sql`
   - Configurar la conexión en `config/database.php`

3. **Configurar el servidor web**
   - Apuntar el document root al directorio del proyecto
   - Asegurar permisos de escritura en `uploads/`

4. **Instalar dependencias (opcional)**
   ```bash
   composer install
   ```

5. **Configurar email SMTP**
   - Editar `config/config_email_smtp.php` con credenciales de Gmail
   - Para desarrollo, usar `configurar_gmail_smtp.php`

## 🔧 Configuración

### Base de Datos
Editar `config/database.php`:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'tu_usuario');
define('DB_PASS', 'tu_password');
define('DB_NAME', 'matriculas_sincelejo');
```

### Email SMTP
Configurar en `config/config_email_smtp.php`:
```php
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USER', 'tu_email@gmail.com');
define('SMTP_PASS', 'tu_password_app');
```

## 👥 Usuarios por Defecto

### Super Administrador
- **Email**: admin@educasincelejo.com
- **Password**: admin123

### Usuario de Prueba
- **Email**: test@example.com
- **Password**: test123

## 📊 Funcionalidades Detalladas

### Sistema de Colegios Destacados
- Los colegios marcados como "destacados" aparecen en la página principal
- Configurable desde el panel de administración
- Indicadores visuales con estrellas ⭐

### Gestión de Cupos
- Control por etapa educativa (Preescolar, Primaria, Secundaria)
- Gestión por grado específico
- Consulta en tiempo real de disponibilidad
- Modal interactivo para consultas

### Sistema de Pre-inscripciones
- Formulario completo de solicitud
- Validación de datos
- Notificaciones por email
- Seguimiento del estado de la solicitud

### Chatbot Integrado
- Asistente virtual para visitantes
- Respuestas automáticas a preguntas frecuentes
- Configurable desde el panel admin

## 🔒 Seguridad

- **Autenticación**: Sistema de login seguro
- **Recuperación de contraseñas**: Vía email con tokens temporales
- **Validación**: Sanitización de datos de entrada
- **Sesiones**: Gestión segura de sesiones de usuario
- **Permisos**: Control de acceso por roles

## 📱 Responsive Design

El sistema está completamente optimizado para:
- **Desktop**: Pantallas grandes y medianas
- **Tablet**: Dispositivos táctiles medianos
- **Mobile**: Smartphones y dispositivos pequeños

## 🎨 Temas y Estilos

- **Modo Claro/Oscuro**: Soporte para ambos temas
- **Colores**: Paleta profesional con amarillo dorado (#fbbf24)
- **Tipografía**: Inter (Google Fonts)
- **Iconos**: Font Awesome 6.0

## 📧 Sistema de Emails

- **PHPMailer**: Librería robusta para envío de emails
- **Templates**: Emails HTML personalizados
- **SMTP**: Configuración segura con Gmail
- **Notificaciones**: Confirmaciones de registro y pre-inscripción

## 🐛 Debugging y Testing

El proyecto incluye varios archivos de prueba:
- `test_*.php`: Archivos de prueba para funcionalidades específicas
- `debug_*.php`: Herramientas de debugging
- `verificar_*.php`: Scripts de verificación de datos

## 📈 Reportes y Estadísticas

- **Dashboard Admin**: Métricas generales del sistema
- **Reportes de Pre-inscripciones**: Análisis detallado
- **Estadísticas de Colegios**: Información de cupos y demanda

## 🔄 Mantenimiento

### Backups
- Realizar backups regulares de la base de datos
- Respaldo de archivos subidos en `uploads/`
|
### Actualizaciones
- Mantener PHP y MySQL actualizados
- Revisar logs de errores regularmente
- Monitorear el rendimiento del sistema

## 📞 Soporte

- **Email**: educasincelejo@gmail.com
- **Teléfono**: (+57) 3204954189
- **Ubicación**: Sincelejo, Sucre

## 📄 Licencia

Este proyecto es propiedad de Educa Sincelejo. Todos los derechos reservados.

## 🤝 Contribuciones

Para contribuir al proyecto:
1. Fork del repositorio
2. Crear una rama para tu feature
3. Commit de tus cambios
4. Push a la rama
5. Crear un Pull Request

---

**Desarrollado con ❤️ para la comunidad educativa de Sincelejo** 