# CHECKLIST DE TESTING - EducaSincelejo

## 1️⃣ FLUJO DE REGISTRO DE VISITANTE

### Paso 1: Acceso a Registro
- [ ] Acceder a `http://localhost/educa-sincelejo-main/registro_visitante.php`
- [ ] Página carga correctamente
- [ ] Formulario se muestra completo

### Paso 2: Validaciones de Formulario
- [ ] Intentar enviar sin llenar campos → debe mostrar error
- [ ] Email inválido → rechaza
- [ ] Contraseñas no coinciden → rechaza
- [ ] Documento duplicado → rechaza
- [ ] Documento válido + email + contraseña coincidente → acepta

### Paso 3: Creación de Usuario
- [ ] Usuario se crea en BD (verificar en tabla usuarios)
- [ ] Contraseña está hasheada (debe comenzar con $2)
- [ ] Email es único
- [ ] Rol asignado es 'visitante'

---

## 2️⃣ FLUJO DE LOGIN

### Paso 1: Login Visitante
- [ ] Acceder a `http://localhost/educa-sincelejo-main/index.php`
- [ ] Hacer login con usuario creado
- [ ] Redirige a `dashboard_visitante.php`
- [ ] Session se crea correctamente

### Paso 2: Login Admin
- [ ] Acceder a `http://localhost/educa-sincelejo-main/admin/login.php`
- [ ] Intentar con usuario inválido → rechaza
- [ ] Login con admin válido → redirige a dashboard
- [ ] Session de admin se crea

---

## 3️⃣ FLUJO DE AGENDAMIENTO

### Paso 1: Crear Agendamiento desde Visitante
- [ ] En dashboard visitante, hacer clic en "Agendar Visita"
- [ ] Modal/formulario aparece
- [ ] Seleccionar colegio
- [ ] Seleccionar grado
- [ ] Llenar datos acudiente (nombre, email, teléfono)
- [ ] Hacer clic en "Agendar"

### Paso 2: Verificar en BD
- [ ] Nuevo registro en tabla `agendamientos`
- [ ] Estado = 'pendiente'
- [ ] usuario_id es correcto
- [ ] colegio_id es correcto
- [ ] Fecha de solicitud = NOW()

### Paso 3: Ver en Dashboard Visitante
- [ ] Agendamiento aparece en "Mis Solicitudes"
- [ ] Muestra estado "Pendiente" (amarillo con icono de reloj)
- [ ] Datos son correctos

---

## 4️⃣ FLUJO DE CONFIRMACIÓN (ADMIN)

### Paso 1: Acceder a Admin de Agendamientos
- [ ] Login como admin_colegio
- [ ] Ir a "Agendamientos"
- [ ] Lista de agendamientos se carga
- [ ] Tarjetas de estadísticas se muestran (Total, Pendientes, Confirmados, Cancelados)

### Paso 2: Confirmar Agendamiento
- [ ] Ver agendamiento con estado 'Pendiente'
- [ ] Hacer clic en botón verde (Confirmar)
- [ ] Modal se abre
- [ ] Llenar mensaje con instrucciones
- [ ] Hacer clic en "Confirmar"

### Paso 3: Verificar Cambios
- [ ] Tarjeta de estadísticas se ACTUALIZA (Confirmados aumenta)
- [ ] Sección "Usuarios Confirmados" aparece con la tarjeta del estudiante
- [ ] En tabla, agendamiento ahora muestra "Confirmado" (verde)
- [ ] En BD, estado = 'aprobada'

### Paso 4: Botón Ver Detalles
- [ ] Hacer clic en icono de ojo (Ver detalles)
- [ ] Modal emerge mostrando información completa:
  - Nombre y documento del estudiante
  - Grado
  - Datos del acudiente (nombre, email, teléfono)
  - Fecha y hora de visita
  - Estado actual

---

## 5️⃣ FLUJO DE VERIFICACIÓN EN DASHBOARD VISITANTE

### Paso 1: Actualizar Dashboard
- [ ] Visitante recarga página `dashboard_visitante.php`
- [ ] Agendamiento ahora muestra "Confirmado" (verde con checkmark)
- [ ] Si se accede a "Ver detalles", muestra:
  - Estado: "Confirmado" con icono verde
  - Fecha y hora de visita
  - Instrucciones del colegio

### Paso 2: Notificaciones
- [ ] En sección de notificaciones, aparece notificación de confirmación
- [ ] Puede ver el mensaje del admin
- [ ] Puede confirmar o rechazar asistencia

---

## 6️⃣ FLUJO DE CANCELACIÓN

### Paso 1: Admin Cancela Agendamiento
- [ ] En admin, hacer clic en botón rojo (Cancelar)
- [ ] Modal se abre
- [ ] Llenar razón de cancelación
- [ ] Hacer clic en "Cancelar Cita"

### Paso 2: Verificar Cambios
- [ ] Tarjeta de estadísticas: Cancelados aumenta, Confirmados disminuye
- [ ] En tabla, agendamiento muestra "Cancelado" (rojo)
- [ ] En BD, estado = 'rechazada'
- [ ] En BD, observaciones contiene el motivo

### Paso 3: En Dashboard Visitante
- [ ] Agendamiento muestra estado "Cancelado" (rojo con X)
- [ ] Mensaje de cancelación visible

---

## 7️⃣ VALIDACIONES CRÍTICAS

### Base de Datos
- [ ] Tabla `agendamientos` tiene ENUM correcto
- [ ] Valores ENUM incluyen: pendiente, aprobada, rechazada, confirmado, cancelado, aceptado_usuario, rechazado_usuario
- [ ] No hay agendamientos con estados inválidos

### Estados Consistentes
- [ ] Cuando estado es 'aprobada' → muestra como "Confirmado" (verde)
- [ ] Cuando estado es 'rechazada' → muestra como "Cancelado" (rojo)
- [ ] Cuando estado es 'pendiente' → muestra como "Pendiente" (amarillo)
- [ ] Cuando hay fecha_visita + hora_visita en pendiente → muestra "Citada para Visita"

### Seguridad
- [ ] Sesión de admin protege acceso a admin/*
- [ ] Usuario visitante no puede acceder a admin
- [ ] Admin de un colegio solo ve sus agendamientos
- [ ] Cambios en estado requieren confirmación

---

## 8️⃣ PRUEBAS DE ESTRÉS (Opcional)

- [ ] Crear 50+ agendamientos
- [ ] Confirmar varios simultáneamente
- [ ] Verificar que BD no se corrompe
- [ ] Que dashboard siga cargando rápido

---

## 9️⃣ FUNCIONAMIENTO DE FEATURES

### Tabla de Agendamientos
- [ ] Filtros funcionan (por estado, fecha, colegio)
- [ ] Búsqueda por estudiante funciona
- [ ] Sorting por columnas funciona
- [ ] Paginación funciona (si aplica)

### Tarjetas de Estadísticas
- [ ] Total Agendamientos = suma de todos los estados
- [ ] Pendientes = count donde estado = 'pendiente'
- [ ] Confirmados = count donde estado = 'aprobada' O 'confirmado'
- [ ] Cancelados = count donde estado = 'rechazada' O 'cancelado'

### Sección Usuarios Confirmados
- [ ] Se muestra solo cuando hay confirmados
- [ ] Muestra en formato de tarjetas
- [ ] Cada tarjeta muestra: nombre, documento, grado, colegio, fecha/hora, acudiente
- [ ] Hover effect en tarjetas

---

## 🔟 EMAIL Y NOTIFICACIONES

- [ ] Al confirmar agendamiento, se envía email al acudiente ✓ o ✗
- [ ] Al cancelar, se envía email ✓ o ✗
- [ ] Notificaciones en dashboard se actualizan ✓ o ✗
- [ ] Sistema de notificaciones funciona ✓ o ✗

---

## RESULTADO FINAL

Marca esto cuando completes todo:

- [ ] Todos los flujos funcionan correctamente
- [ ] No hay errores de PHP en console
- [ ] BD está consistente
- [ ] UI se ve correcta en diferentes tamaños
- [ ] Responsive design funciona
- [ ] Performance es aceptable

**Aprobación Final:** ____________________

