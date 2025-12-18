<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

// Buscar imágenes que contengan nombres de colegios
$imagenes = scandir('api/uploads/');
$colegios = getRows('SELECT id, nombre FROM colegios');

$imagenes_colegios = [
    16 => '68f6afce79c94_simon araujo.png', // Colegio Simon Araujo
    15 => '68f6ab43b15ea_nuestra señora de las mercedes.png', // Colegio Nuestra Señora de las Mercedes
    14 => '68e33fb497d77_logoSena.png' // SENA LA GALLERA
];

foreach($imagenes_colegios as $colegio_id => $imagen) {
    if (file_exists('api/uploads/' . $imagen)) {
        $sql = "UPDATE colegios SET imagen = ? WHERE id = ?";
        executeQuery($sql, ['api/uploads/' . $imagen, $colegio_id]);
        echo "Actualizado colegio ID $colegio_id con imagen $imagen\n";
    } else {
        echo "Imagen $imagen no encontrada para colegio ID $colegio_id\n";
    }
}
?>