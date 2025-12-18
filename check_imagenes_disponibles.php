<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

// Obtener colegios sin imagen
$colegios = getRows('SELECT id, nombre FROM colegios WHERE imagen IS NULL OR imagen = ""');
echo 'Colegios sin imagen asignada:\n';
foreach($colegios as $colegio) {
    echo 'ID: ' . $colegio['id'] . ' - ' . $colegio['nombre'] . '\n';
}

// Buscar imágenes disponibles
$imagenes = scandir('api/uploads/');
$imagenes = array_filter($imagenes, function($file) {
    return !in_array($file, ['.', '..']) && preg_match('/\.(jpg|jpeg|png|gif)$/i', $file);
});
echo '\nImágenes disponibles en api/uploads/:\n';
foreach(array_slice($imagenes, 0, 10) as $img) {
    echo $img . '\n';
}
?>