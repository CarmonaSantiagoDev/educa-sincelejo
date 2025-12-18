<?php
require_once 'config/database.php';
require_once 'includes/functions.php';
$colegios = getRows('SELECT id, nombre, imagen FROM colegios LIMIT 5');
foreach($colegios as $colegio) {
    echo 'ID: ' . $colegio['id'] . ' - Nombre: ' . $colegio['nombre'] . ' - Imagen: ' . ($colegio['imagen'] ?: 'NULL') . '\n';
}
?>