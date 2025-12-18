# Sistema de Agendamientos - Documentación

## 📋 Descripción General

El sistema ha sido transformado para enfocarse en **agendamiento de visitas** en lugar de preinscripciones. Los administradores ahora pueden controlar qué colegios pueden recibir solicitudes de agendamiento.

## 🔧 Cambios Realizados

### 1. **Dashboard Principal (`admin/dashboard.php`)**
- ✅ Estadísticas enfocadas en agendamientos
- ✅ Tarjetas de métricas: Total, Pendientes, Confirmados
- ✅ Menú lateral actualizado
- ✅ Secciones de acción para agendamientos

### 2. **Gestión de Agendamientos (`admin/agendamientos.php`)**
- ✅ Lista completa de agendamientos
- ✅ Filtros por colegio, estado y fecha
- ✅ Acciones: Ver, Confirmar, Cancelar
- ✅ Control de acceso basado en roles

### 3. **Control de Estado (`admin/gestionar_agendamientos_colegios.php`)**
- ✅ Habilitar/deshabilitar agendamientos por colegio
- ✅ Vista de estado actual de cada colegio
- ✅ Estadísticas de agendamientos pendientes y confirmados
- ✅ Interfaz intuitiva con botones de acción

### 4. **Base de Datos**
- ✅ Nuevo campo `agendamientos_activos` en tabla `colegios`
- ✅ Índice para mejorar rendimiento
- ✅ Filtrado automático de colegios deshabilitados

## 🚀 Instalación y Configuración

### Paso 1: Ejecutar Script de Base de Datos
```bash
# Acceder al archivo en el navegador
http://tu-dominio/aplicar_cambios_agendamientos.php
```

O ejecutar manualmente el SQL:
```sql
ALTER TABLE colegios ADD COLUMN agendamientos_activos BOOLEAN DEFAULT TRUE;
UPDATE colegios SET agendamientos_activos = TRUE WHERE agendamientos_activos IS NULL;
CREATE INDEX idx_colegios_agendamientos_activos ON colegios(agendamientos_activos);
```

### Paso 2: Verificar Permisos
- Asegurarse de que los archivos tengan permisos de lectura
- Verificar que la base de datos esté accesible

## 📊 Funcionalidades del Sistema

### **Dashboard de Agendamientos**
- **Total de Colegios**: Número de instituciones activas
- **Total de Agendamientos**: Solicitudes recibidas
- **Pendientes**: Agendamientos en espera de confirmación
- **Confirmados**: Visitas aprobadas
- **Cupos Disponibles**: Espacios en los colegios

### **Gestión de Estado**
- **Habilitar Agendamientos**: Permite que un colegio reciba solicitudes
- **Deshabilitar Agendamientos**: Bloquea nuevas solicitudes
- **Estado Visual**: Badges claros para cada colegio
- **Estadísticas en Tiempo Real**: Conteo de solicitudes por estado

### **Control de Acceso**
- **Admin Colegio**: Solo ve y gestiona su institución
- **Admin Secretaría**: Acceso completo a todos los colegios
- **Permisos Granulares**: Control específico por acción

## 🎯 Casos de Uso

### **Escenario 1: Colegio Temporariamente Cerrado**
1. El administrador va a "Estado de Agendamientos"
2. Selecciona el colegio y hace clic en "Deshabilitar Agendamientos"
3. Los usuarios ya no pueden enviar solicitudes a ese colegio
4. Los agendamientos existentes permanecen para seguimiento

### **Escenario 2: Reapertura de Colegio**
1. El administrador habilita nuevamente los agendamientos
2. Los usuarios pueden volver a enviar solicitudes
3. El colegio aparece en el formulario de agendamiento

### **Escenario 3: Gestión de Carga**
1. Si un colegio recibe demasiadas solicitudes
2. Se puede deshabilitar temporalmente
3. Se procesan las solicitudes pendientes
4. Se rehabilita cuando se reduce la carga

## 🔍 Filtros y Búsquedas

### **En Gestión de Agendamientos**
- **Por Colegio**: Filtrar solicitudes de una institución específica
- **Por Estado**: Pendiente, Confirmado, Cancelado
- **Por Fecha**: Agendamientos para una fecha específica
- **Búsqueda Avanzada**: Combinación de múltiples filtros

### **En Listado de Colegios**
- **Estado de Agendamientos**: Habilitado/Deshabilitado
- **Tipo de Colegio**: Público/Privado
- **Jornada**: Mañana, Tarde, Completa
- **Zona**: Ubicación geográfica

## 📱 Interfaz de Usuario

### **Diseño Responsivo**
- ✅ Adaptable a dispositivos móviles
- ✅ Navegación intuitiva
- ✅ Iconos descriptivos
- ✅ Colores consistentes

### **Experiencia del Usuario**
- ✅ Confirmaciones antes de acciones críticas
- ✅ Mensajes de éxito/error claros
- ✅ Carga progresiva con loaders
- ✅ Navegación entre secciones fluida

## 🛡️ Seguridad y Validaciones

### **Control de Acceso**
- ✅ Verificación de autenticación
- ✅ Validación de roles de usuario
- ✅ Restricción por colegio (admin_colegio)
- ✅ Acceso completo (admin_secretaria)

### **Validaciones de Datos**
- ✅ Sanitización de entradas
- ✅ Verificación de permisos antes de acciones
- ✅ Manejo de errores robusto
- ✅ Logs de auditoría

## 📈 Monitoreo y Reportes

### **Estadísticas en Tiempo Real**
- ✅ Conteo automático de agendamientos
- ✅ Actualización cada 30 segundos
- ✅ Métricas por colegio y globales
- ✅ Historial de cambios de estado

### **Reportes Disponibles**
- ✅ Agendamientos por período
- ✅ Estado de colegios
- ✅ Tendencias de solicitudes
- ✅ Análisis de carga por institución

## 🔄 Mantenimiento

### **Tareas Regulares**
- ✅ Revisar agendamientos pendientes
- ✅ Actualizar estados de colegios según necesidad
- ✅ Monitorear métricas del dashboard
- ✅ Verificar funcionamiento del sistema

### **Respaldo y Recuperación**
- ✅ Respaldo regular de la base de datos
- ✅ Verificación de integridad de datos
- ✅ Plan de recuperación ante fallos
- ✅ Documentación de procedimientos

## 🆘 Soporte y Troubleshooting

### **Problemas Comunes**
1. **Campo no existe**: Ejecutar `aplicar_cambios_agendamientos.php`
2. **Permisos denegados**: Verificar rol de usuario en sesión
3. **Error de base de datos**: Verificar conexión y permisos
4. **Interfaz no carga**: Verificar archivos CSS/JS

### **Logs y Debugging**
- ✅ Logs de error en consola del navegador
- ✅ Logs de PHP en archivos de error
- ✅ Verificación de sesiones activas
- ✅ Estado de la base de datos

## 🎉 Beneficios del Nuevo Sistema

### **Para Administradores**
- ✅ Control total sobre agendamientos
- ✅ Visibilidad completa del estado del sistema
- ✅ Gestión eficiente de recursos
- ✅ Reportes detallados y métricas

### **Para Usuarios**
- ✅ Solo ven colegios que aceptan agendamientos
- ✅ Proceso simplificado de solicitud
- ✅ Confirmación clara del estado
- ✅ Mejor experiencia de usuario

### **Para el Sistema**
- ✅ Arquitectura más robusta
- ✅ Mejor rendimiento con índices
- ✅ Escalabilidad mejorada
- ✅ Mantenimiento simplificado

---

## 📞 Contacto y Soporte

Para dudas o problemas con el sistema:
- **Email**: soporte@matriculas-sincelejo.com
- **Documentación**: Este archivo README
- **Base de Datos**: Scripts SQL incluidos
- **Desarrollo**: Archivos PHP comentados

---

*Última actualización: <?php echo date('Y-m-d H:i:s'); ?>*
