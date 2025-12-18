<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

$cupos = getRows('SELECT id, colegio_id, grado, cupos_disponibles, cupos_ocupados, cupos_total, etapa FROM cupos ORDER BY id DESC LIMIT 10');
echo 'Últimos 10 cupos:\n';
foreach($cupos as $cupo) {
    echo 'ID: ' . $cupo['id'] . ' - Colegio: ' . $cupo['colegio_id'] . ' - Grado: ' . $cupo['grado'] . ' - Disp: ' . $cupo['cupos_disponibles'] . ' - Ocup: ' . $cupo['cupos_ocupados'] . ' - Total: ' . $cupo['cupos_total'] . ' - Etapa: ' . $cupo['etapa'] . '\n';
}
?>