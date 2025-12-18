<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
require_once __DIR__ . '/../includes/functions.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: colegios.php');
    exit;
}
$id = intval($_GET['id']);

// Opcional: podrías validar que no existan cupos/preinscripciones asociadas antes de eliminar
$sql = "DELETE FROM colegios WHERE id = ?";
$ok = executeQuery($sql, [$id]);

if ($ok) {
    $_SESSION['mensaje'] = '<div class="success">Colegio eliminado correctamente.</div>';
} else {
    $_SESSION['mensaje'] = '<div class="error">Error al eliminar el colegio.</div>';
}
header('Location: colegios.php');
exit; 