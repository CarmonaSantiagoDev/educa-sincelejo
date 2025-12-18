<?php
require_once 'config/database.php';
require_once 'includes/functions.php';
$agends = getRows('SELECT id, email_acudiente, estado FROM agendamientos');
foreach($agends as $agend) {
    echo 'ID: ' . $agend['id'] . ' - Email: ' . $agend['email_acudiente'] . ' - Estado: ' . $agend['estado'] . '\n';
}
?>