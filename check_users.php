<?php
require_once 'config/database.php';
require_once 'includes/functions.php';
$users = getRows('SELECT id, email, rol FROM usuarios LIMIT 5');
foreach($users as $user) {
    echo 'ID: ' . $user['id'] . ' - Email: ' . $user['email'] . ' - Rol: ' . $user['rol'] . '\n';
}
?>