<?php
require_once 'config/database.php';

// Corregir preinscripciones que tienen fecha_revision pero estado 'pendiente'
// Si una preinscripción fue revisada, significa que fue respondida
echo "🔍 Verificando preinscripciones con estados inconsistentes...\n\n";

// 1. Encontrar preinscripciones revisadas pero en estado pendiente
$sql_check = "SELECT COUNT(*) as total FROM preinscripciones WHERE fecha_revision IS NOT NULL AND estado = 'pendiente'";
$result_check = getRow($sql_check);

if ($result_check['total'] > 0) {
    echo "Se encontraron {$result_check['total']} preinscripciones revisadas pero en estado 'pendiente'.\n";
    echo "Corrigiendo estados...\n\n";

    // Para preinscripciones revisadas pero pendientes, asumir que fueron aprobadas
    // (ya que si fueron revisadas, significa que el colegio respondió)
    $sql_update = "UPDATE preinscripciones SET estado = 'aprobada' WHERE fecha_revision IS NOT NULL AND estado = 'pendiente'";
    $result_update = executeQuery($sql_update);

    if ($result_update) {
        echo "✅ Estados corregidos exitosamente.\n";
    } else {
        echo "❌ Error al corregir estados.\n";
    }
} else {
    echo "✅ No se encontraron preinscripciones con estados inconsistentes.\n";
}

echo "\n📊 Verificación final de estados:\n";
$sql_stats = "SELECT estado, COUNT(*) as total FROM preinscripciones GROUP BY estado ORDER BY total DESC";
$stats = getRows($sql_stats);

foreach($stats as $stat) {
    echo "- {$stat['estado']}: {$stat['total']}\n";
}

echo "\n🎯 Corrección completada.\n";
?>