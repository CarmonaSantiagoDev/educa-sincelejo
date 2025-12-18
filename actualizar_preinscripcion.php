<?php
require_once 'config/database.php';
$pdo = getConnection();
$pdo->exec("UPDATE preinscripciones SET estado = 'aprobado', mensaje_aprobacion = '¡Felicitaciones! Tu preinscripción ha sido aprobada.' WHERE id = 20");
echo 'Preinscripción 20 actualizada a aprobado\n';
?>