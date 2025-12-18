# Funcionalidad de Colegios Destacados

## Descripción
Esta funcionalidad permite al super admin seleccionar qué colegios aparecen en la página principal del sitio web. Solo los colegios marcados como "destacados" se mostrarán en la sección de colegios de la página principal.

## Cambios Implementados

### 1. Base de Datos
- Se agregó el campo `destacado` (TINYINT(1)) a la tabla `colegios`
- Por defecto, el valor es 0 (no destacado)
- Se actualizaron los datos de ejemplo para marcar algunos colegios como destacados

### 2. Backend (PHP)
- **includes/functions.php**: Modificada la función `getColegios()` para incluir filtro de colegios destacados
- **api/colegios.php**: Modificada para mostrar solo colegios destacados por defecto en la página principal
- **admin/crear_colegio.php**: Agregado campo para marcar colegio como destacado
- **admin/editar_colegio.php**: Agregado campo para editar el estado destacado
- **admin/colegios.php**: Agregada columna para mostrar el estado destacado en la tabla

### 3. Frontend (JavaScript)
- **assets/js/main.js**: 
  - Modificada la función `loadColegios()` para cargar solo colegios destacados en la página principal
  - Modificada la función `buscarColegios()` para mostrar todos los colegios cuando se usan filtros
  - Agregado indicador visual (⭐) para colegios destacados

### 4. Estilos CSS
- **assets/css/style.css**: Agregados estilos para colegios destacados
  - Borde dorado y sombra especial
  - Animación de pulso para el badge de destacado
  - Indicadores visuales en la tabla admin

## Instalación

### Paso 1: Actualizar la Base de Datos
Ejecutar el script SQL para agregar el campo `destacado`:

```sql
-- Agregar el campo destacado a la tabla colegios
ALTER TABLE `colegios` ADD COLUMN `destacado` TINYINT(1) DEFAULT 0 AFTER `imagen`;

-- Marcar algunos colegios como destacados (opcional)
UPDATE `colegios` SET `destacado` = 1 WHERE `id` IN (1, 2, 5);
```

O ejecutar el archivo `actualizar_destacado.sql` que ya está incluido.

### Paso 2: Verificar Archivos
Asegurarse de que todos los archivos modificados estén en su lugar:
- `includes/functions.php`
- `api/colegios.php`
- `admin/crear_colegio.php`
- `admin/editar_colegio.php`
- `admin/colegios.php`
- `assets/js/main.js`
- `assets/css/style.css`

## Funcionalidad

### Para el Super Admin:
1. **Crear Colegio**: Al crear un nuevo colegio, puede marcar la casilla "Destacado" para que aparezca en la página principal
2. **Editar Colegio**: Puede cambiar el estado destacado de cualquier colegio existente
3. **Ver Estado**: En la tabla de colegios del admin, se muestra una columna "Destacado" con ✓ Sí o ✗ No

### Para los Visitantes:
1. **Página Principal**: Solo ven los colegios marcados como destacados
2. **Búsqueda con Filtros**: Al usar los filtros de búsqueda, ven todos los colegios (no solo destacados)
3. **Indicador Visual**: Los colegios destacados tienen un borde dorado y una estrella ⭐ junto al nombre

## Comportamiento

### Página Principal (index.php):
- Muestra solo colegios destacados
- Ordenados por: destacados primero, luego alfabéticamente
- Indicador visual de colegios destacados

### Búsqueda con Filtros:
- Muestra todos los colegios que coincidan con los filtros
- Incluye tanto destacados como no destacados
- Mantiene el indicador visual para los destacados

### Panel de Administración:
- Muestra todos los colegios
- Permite gestionar el estado destacado
- Columna visual para identificar colegios destacados

## Notas Técnicas

- El campo `destacado` es un TINYINT(1) que funciona como booleano
- Los colegios destacados aparecen primero en las listas
- La funcionalidad es compatible con el sistema de filtros existente
- Los estilos son responsivos y funcionan en modo claro y oscuro

## Pruebas Recomendadas

1. Crear un nuevo colegio marcándolo como destacado
2. Verificar que aparece en la página principal
3. Editar un colegio existente para cambiar su estado destacado
4. Probar la búsqueda con filtros para verificar que muestra todos los colegios
5. Verificar que los indicadores visuales funcionan correctamente 