<?php
require_once 'config/database.php';
$pdo = getConnection();
$stmt = $pdo->prepare('SELECT id, usuario_id, estado, fecha_revision FROM preinscripciones WHERE id = ?');
$stmt->execute([20]);
$row = $stmt->fetch();
echo 'Preinscripción ID 20:' . PHP_EOL;
echo 'ID: ' . $row['id'] . PHP_EOL;
echo 'Usuario: ' . $row['usuario_id'] . PHP_EOL;
echo 'Estado: ' . $row['estado'] . PHP_EOL;
echo 'Fecha revisión: ' . $row['fecha_revision'] . PHP_EOL;
?>