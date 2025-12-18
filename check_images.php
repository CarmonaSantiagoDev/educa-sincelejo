<?php
// Script para listar imágenes en la carpeta uploads/colegios
$dir = __DIR__ . '/assets/uploads/colegios';

$images = [];
if (is_dir($dir)) {
    $files = scandir($dir);
    foreach ($files as $file) {
        if ($file !== '.' && $file !== '..' && preg_match('/\.(jpg|jpeg|png|gif|bmp)$/i', $file)) {
            $images[] = $file;
        }
    }
}

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Listado de Imágenes de Colegios</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 2rem; background: #f9fafb; }
        h1 { color: #1e293b; }
        ul { list-style-type: none; padding: 0; }
        li { margin-bottom: 0.5rem; font-size: 1.1rem; }
    </style>
</head>
<body>
    <h1>Imágenes en uploads/colegios</h1>
    <?php if (count($images) > 0): ?>
        <ul>
            <?php foreach ($images as $img): ?>
                <li><?php echo htmlspecialchars($img); ?></li>
            <?php endforeach; ?>
        </ul>
    <?php else: ?>
        <p>No se encontraron imágenes en la carpeta.</p>
    <?php endif; ?>
</body>
</html>
