<?php
require_once 'config/database.php';
$pdo = getConnection();

echo "=== CORRIGIENDO NOMBRES DE YULISA ===\n";

// Actualizar nombres de "Estudiante de Prueba" a "Estudiante Yulisa Corpas" para el usuario ID 12
$count_ag = $pdo->exec("UPDATE agendamientos SET nombre_estudiante = 'Estudiante Yulisa Corpas' WHERE nombre_estudiante LIKE 'Estudiante de Prueba%' AND usuario_id = 12");
$count_pre = $pdo->exec("UPDATE preinscripciones SET nombre_estudiante = 'Estudiante Yulisa Corpas' WHERE nombre_estudiante LIKE 'Estudiante de Prueba%' AND usuario_id = 12");

echo "Agendamientos actualizados: $count_ag\n";
echo "Preinscripciones actualizadas: $count_pre\n";
echo "=== PROCESO COMPLETADO ===\n";
?>
