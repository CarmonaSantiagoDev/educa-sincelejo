<?php
require_once 'config/database.php';
$pdo = getConnection();
$pdo->exec("UPDATE preinscripciones SET estado = 'aprobada', mensaje_aprobacion = '¡Felicitaciones! Tu preinscripción ha sido aprobada.' WHERE id = 20");
echo 'Preinscripción 20 actualizada a aprobada\n';
?>