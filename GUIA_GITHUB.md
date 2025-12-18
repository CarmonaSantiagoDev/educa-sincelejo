# 📚 Guía: Agregar EducaSincelejo a GitHub

Esta guía te ayudará a subir el proyecto a un repositorio GitHub.

## Paso 1: Crear Repositorio en GitHub

1. Ve a https://github.com/new
2. Completa los datos:
   - **Repository name**: `educa-sincelejo` (o el nombre que prefieras)
   - **Description**: "Sistema de Matrículas y Agendamiento de Visitas"
   - **Public/Private**: Elige según lo necesites
   - **No inicializar** con README, .gitignore o licencia (ya tenemos)

3. Haz clic en "Create repository"

4. GitHub te mostrará comandos. Copia tu URL del repositorio (formato: `https://github.com/tu-usuario/educa-sincelejo.git`)

---

## Paso 2: Configurar Git Localmente

Abre PowerShell/Terminal en el directorio del proyecto y ejecuta:

### 2a. Configurar Git (primera vez solamente)
```powershell
git config --global user.name "Tu Nombre"
git config --global user.email "tu-email@example.com"
```

### 2b. Inicializar repositorio local
```powershell
git init
```

### 2c. Verificar que .gitignore existe
```powershell
Get-Content .gitignore
```
Debe mostrar los archivos que no queremos subir (uploads/, config/database.php, etc.)

### 2d. Agregar archivos al staging
```powershell
git add .
```

### 2e. Verificar qué se va a subir
```powershell
git status
```

Deberías ver en **verde** los archivos a subir, y **rojo** los ignorados.

### 2f. Crear primer commit
```powershell
git commit -m "Initial commit: EducaSincelejo v1.0 - Sistema de Matrículas y Agendamiento"
```

---

## Paso 3: Conectar con GitHub

### 3a. Agregar remote
```powershell
git remote add origin https://github.com/tu-usuario/educa-sincelejo.git
```

Reemplaza `tu-usuario` con tu nombre de usuario de GitHub.

### 3b. Verificar que se agregó
```powershell
git remote -v
```

Debe mostrar:
```
origin  https://github.com/tu-usuario/educa-sincelejo.git (fetch)
origin  https://github.com/tu-usuario/educa-sincelejo.git (push)
```

---

## Paso 4: Hacer Push a GitHub

### 4a. Renombrar rama (si es necesario)
```powershell
git branch -M main
```

### 4b. Push del código
```powershell
git push -u origin main
```

Te pedirá credenciales de GitHub. Tienes dos opciones:

#### Opción 1: Token de Acceso Personal (RECOMENDADO)
1. En GitHub: Settings → Developer settings → Personal access tokens → Tokens (classic)
2. Genera un token con permisos `repo`
3. Copia el token
4. En PowerShell, pega el token cuando te pida password

#### Opción 2: Contraseña + Autenticación de Dos Factores
1. Usa tu contraseña + código 2FA
2. (No recomendado, usa Token en su lugar)

---

## Paso 5: Verificar en GitHub

1. Ve a `https://github.com/tu-usuario/educa-sincelejo`
2. Verifica que los archivos estén subidos
3. Confirma que `.gitignore` funcionó (no deben estar los archivos sensibles)

---

## Comandos Útiles Día a Día

### Ver el estado actual
```powershell
git status
```

### Agregar cambios
```powershell
git add .
```

### Hacer commit
```powershell
git commit -m "Descripción del cambio"
```

### Hacer push
```powershell
git push
```

### Ver historial
```powershell
git log --oneline
```

### Crear rama para feature
```powershell
git checkout -b feature/nombre-feature
```

### Cambiar a rama main
```powershell
git checkout main
```

---

## Archivos Que NO Se Subirán (según .gitignore)

✅ Correctamente excluidos:
- `config/database.php` (credenciales locales)
- `config_email_smtp.php` (contraseñas SMTP)
- `vendor/` (dependencias de Composer)
- `uploads/` (archivos subidos por usuarios)
- `.env` (variables de entorno)
- Logs y archivos temporales

✅ Se subirán (como debe ser):
- Código fuente PHP
- HTML, CSS, JavaScript
- Archivos de configuración de ejemplo
- README.md, LICENSE
- .gitignore

---

## Cómo Otros Desarrolladores Pueden Clonar el Proyecto

Una vez en GitHub, otros pueden hacer:

```powershell
git clone https://github.com/tu-usuario/educa-sincelejo.git
cd educa-sincelejo
```

Luego deben crear sus archivos de configuración locales:

```powershell
cp config/database.php.example config/database.php
# Editar con credenciales locales
```

---

## ¿Tengo Que Subir Archivos Sensibles?

**NO.** El `.gitignore` ya está configurado para:
- ✗ NO subir credenciales de BD
- ✗ NO subir credenciales de email
- ✗ NO subir archivos subidos por usuarios
- ✗ NO subir logs sensibles
- ✓ SÍ subir código, documentación y configuración de ejemplo

---

## Troubleshooting

### "fatal: could not read Username"
→ Usa un **Personal Access Token** en lugar de contraseña

### "remote origin already exists"
→ Usa: `git remote set-url origin https://github.com/tu-usuario/educa-sincelejo.git`

### "refused to merge unrelated histories"
→ Usa: `git pull origin main --allow-unrelated-histories`

### "fatal: Permission denied"
→ Asegúrate de tener permisos en GitHub y que el token/contraseña sea correcto

---

## Comandos Rápidos (Todo en Uno)

Si copias esto en PowerShell, hace todo de una:

```powershell
# Configurar Git
git config --global user.name "Tu Nombre"
git config --global user.email "tu-email@gmail.com"

# Inicializar
git init

# Agregar archivos
git add .

# Primer commit
git commit -m "Initial commit: EducaSincelejo v1.0"

# Conectar con GitHub (reemplaza la URL)
git remote add origin https://github.com/tu-usuario/educa-sincelejo.git

# Rename rama
git branch -M main

# Push (te pedirá token/contraseña)
git push -u origin main

# Verificar
git status
git remote -v
git log --oneline
```

---

## ✅ Checklist Final

- [ ] Repositorio creado en GitHub
- [ ] Git configurado localmente (user.name, user.email)
- [ ] Repositorio inicializado (git init)
- [ ] .gitignore en lugar
- [ ] Primer commit hecho
- [ ] Remote agregado
- [ ] Push completado
- [ ] Archivos visibles en GitHub
- [ ] Archivos sensibles NO visibles
- [ ] README.md visible en GitHub
- [ ] LICENSE visible en GitHub

---

## 🎉 ¡Listo!

Tu proyecto está ahora en GitHub. Puedes:
- Compartir el link con otros desarrolladores
- Colaborar con Pull Requests
- Mantener versiones y releases
- Documentar cambios en el historial

---

**Para más información:** https://docs.github.com/en/get-started

