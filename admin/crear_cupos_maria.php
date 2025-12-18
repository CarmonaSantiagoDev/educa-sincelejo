<?php
require_once __DIR__ . '/../includes/functions.php';

$nombre_colegio = 'Maria Inmaculada';
$colegio = getRow("SELECT id FROM colegios WHERE nombre LIKE ? LIMIT 1", ["%$nombre_colegio%"]);
if (!$colegio) {
    echo "<b>No se encontró el colegio '$nombre_colegio'.</b>";
    exit;
}
$colegio_id = $colegio['id'];
$grados = ['transición','primero','segundo','tercero','cuarto','quinto','sexto','séptimo','octavo','noveno','décimo','undécimo'];
$creados = 0;
foreach ($grados as $grado) {
    $existe = getRow("SELECT id FROM cupos WHERE colegio_id = ? AND grado = ?", [$colegio_id, $grado]);
    if (!$existe) {
        executeQuery("INSERT INTO cupos (colegio_id, grado, cupos_disponibles, cupos_ocupados, cupos_total, fecha_actualizacion) VALUES (?, ?, 0, 0, 0, NOW())", [$colegio_id, $grado]);
        $creados++;
    }
}
echo "<b>Listo.</b> Cupos creados para $creados grados del colegio '$nombre_colegio'.<br>Ya puedes gestionarlos en la sección de cupos."; 