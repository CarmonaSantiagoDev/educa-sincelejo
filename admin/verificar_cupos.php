<?php
require_once __DIR__ . '/../includes/functions.php';

echo "Verificando estado de cupos en la base de datos...\n\n";

try {
    // Contar total de cupos
    $total = getRow("SELECT COUNT(*) as total FROM cupos");
    echo "Total de cupos: {$total['total']}\n";
    
    // Cupos con etapa configurada
    $conEtapa = getRow("SELECT COUNT(*) as total FROM cupos WHERE etapa IS NOT NULL AND etapa != ''");
    echo "Cupos con etapa configurada: {$conEtapa['total']}\n";
    
    // Cupos sin etapa
    $sinEtapa = getRow("SELECT COUNT(*) as total FROM cupos WHERE etapa IS NULL OR etapa = ''");
    echo "Cupos sin etapa: {$sinEtapa['total']}\n\n";
    
    // Mostrar algunos ejemplos
    echo "Ejemplos de cupos:\n";
    $ejemplos = getRows("SELECT id, colegio_id, grado, etapa, cupos_disponibles, cupos_ocupados, cupos_total FROM cupos LIMIT 10");
    
    foreach ($ejemplos as $cupo) {
        $etapa = $cupo['etapa'] ?: 'No configurada';
        echo "ID: {$cupo['id']} | Colegio: {$cupo['colegio_id']} | Grado: {$cupo['grado']} | Etapa: {$etapa} | Disponibles: {$cupo['cupos_disponibles']}\n";
    }
    
    // Mostrar grados únicos
    echo "\nGrados únicos en la base de datos:\n";
    $grados = getRows("SELECT DISTINCT grado FROM cupos ORDER BY grado");
    foreach ($grados as $grado) {
        echo "- {$grado['grado']}\n";
    }
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}
?> 