<?php
// Este archivo se incluye desde dashboard_visitante.php donde ya se ha iniciado la sesión
// No es necesario session_start() ni header() aquí

require_once 'includes/functions.php';

$user_id = $_SESSION['user_id'];
$nombre = $_SESSION['user_nombre'] ?? '';
$email = $_SESSION['user_email'] ?? '';
$mensaje = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['perfil_visitante'])) {
    $nuevo_nombre = trim($_POST['nombre'] ?? $nombre);
    $nuevo_email = trim($_POST['email'] ?? $email);
    $nueva_contrasena = trim($_POST['nueva_contrasena'] ?? '');
    $errores = [];
    if ($nuevo_nombre === '' || $nuevo_email === '') {
        $errores[] = 'Todos los campos son obligatorios.';
    }
    if ($nuevo_email && !isValidEmail($nuevo_email)) {
        $errores[] = 'El correo no es válido.';
    }
    if ($nueva_contrasena && strlen($nueva_contrasena) < 6) {
        $errores[] = 'La contraseña debe tener al menos 6 caracteres.';
    }
    if (empty($errores)) {
        $params = [];
        $set = [];
        $set[] = 'nombre = ?'; $params[] = $nuevo_nombre;
        $set[] = 'email = ?'; $params[] = $nuevo_email;
        if ($nueva_contrasena) {
            $set[] = 'password = ?'; $params[] = hashPassword($nueva_contrasena);
        }
        $params[] = $user_id;
        $sql = "UPDATE usuarios SET ".implode(', ', $set)." WHERE id = ?";
        $ok = executeQuery($sql, $params);
        if ($ok) {
            $mensaje = '<div class="success">Datos actualizados correctamente. </div>';
            echo "<script>
                setTimeout(function() {
                    window.location.reload();
                }, 2000);
            </script>";
            $_SESSION['user_nombre'] = $nuevo_nombre;
            $_SESSION['user_email'] = $nuevo_email;
            $nombre = $nuevo_nombre;
            $email = $nuevo_email;
        } else {
            $mensaje = '<div class="error">Error al actualizar los datos.</div>';
        }
    } else {
        $mensaje = '<div class="error">' . implode('<br>', $errores) . '</div>';
    }
}
?>
<style>
.perfil-box {
    max-width: 420px;
    margin: 2.5rem auto 2rem auto;
    background: #fff;
    padding: 2.5rem 2rem 2rem 2rem;
    border-radius: 1.2rem;
    box-shadow: 0 4px 24px rgba(37,99,235,0.10);
    text-align: center;
}
.perfil-avatar {
    width: 80px;
    height: 80px;
    background: #e0e7ff;
    color: #2563eb;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 2.5rem;
    margin: 0 auto 1rem auto;
    box-shadow: 0 2px 8px rgba(37,99,235,0.08);
}
.perfil-box h2 {
    margin-bottom: 0.5rem;
    color: #2563eb;
    font-size: 1.5rem;
}
.perfil-desc {
    color: #64748b;
    font-size: 1rem;
    margin-bottom: 1.5rem;
}
.perfil-info label {
    font-weight: 600;
    color: #374151;
    display: block;
    text-align: left;
    margin-bottom: 0.3rem;
    margin-top: 1.1rem;
}
.perfil-info input {
    width: 100%;
    padding: 0.7rem;
    margin-bottom: 0.2rem;
    border: 1px solid #d1d5db;
    border-radius: 0.5rem;
    font-size: 1rem;
    background: #f8fafc;
    transition: border 0.2s;
}
.perfil-info input:focus {
    border: 1.5px solid #2563eb;
    outline: none;
}
.btn-save {
    background: linear-gradient(90deg,#2563eb 0%,#764ba2 100%);
    color: #fff;
    border: none;
    padding: 0.8rem 2.2rem;
    border-radius: 0.6rem;
    font-size: 1.1rem;
    font-weight: 700;
    cursor: pointer;
    margin-top: 1.5rem;
    box-shadow: 0 2px 8px rgba(37,99,235,0.10);
    transition: background 0.2s;
}
.btn-save:hover {
    background: linear-gradient(90deg,#764ba2 0%,#2563eb 100%);
}
.success { color: #16a34a; margin-bottom: 1rem; }
.error { color: #dc2626; margin-bottom: 1rem; }
.perfil-sep { border-bottom: 1.5px solid #e5e7eb; margin: 1.5rem 0 1.5rem 0; }
</style>
<div class="perfil-box">
    <div class="perfil-avatar"><i class="fas fa-user"></i></div>
    <h2>Mi Perfil</h2>
    <div class="perfil-desc">Actualiza tu información personal y contraseña para mantener tu cuenta segura.</div>
    <div class="perfil-sep"></div>
    <?php echo $mensaje; ?>
    <form method="post" class="perfil-info" autocomplete="off">
        <input type="hidden" name="perfil_visitante" value="1">
        <label for="nombre">Nombre</label>
        <input type="text" name="nombre" id="nombre" maxlength="100" required value="<?php echo htmlspecialchars($nombre); ?>">
        <label for="email">Correo</label>
        <input type="email" name="email" id="email" maxlength="100" required value="<?php echo htmlspecialchars($email); ?>">
        <label for="nueva_contrasena">Nueva contraseña</label>
        <input type="password" name="nueva_contrasena" id="nueva_contrasena" maxlength="100" placeholder="Dejar en blanco para no cambiar">
        <button type="submit" class="btn-save">
            <i class="fas fa-save"></i> Guardar Cambios
        </button>
    </form>
</div> 




