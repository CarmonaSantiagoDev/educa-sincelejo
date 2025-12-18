<?php
require_once __DIR__ . '/../includes/functions.php';

echo "Normalizando grados a valores numéricos estándar...\n";

// Mapeo de grados de texto a número
$mapaGrados = [
    'transición' => 'Transición',
    'preescolar' => 'Transición',
    'primero' => '1',
    'segundo' => '2',
    'tercero' => '3',
    'cuarto' => '4',
    'quinto' => '5',
    'sexto' => '6',
    'séptimo' => '7',
    'octavo' => '8',
    'noveno' => '9',
    'décimo' => '10',
    'undécimo' => '11',
    // También aceptar números como texto
    '1' => '1', '2' => '2', '3' => '3', '4' => '4', '5' => '5', '6' => '6', '7' => '7', '8' => '8', '9' => '9', '10' => '10', '11' => '11'
];

$cupos = getRows("SELECT id, grado FROM cupos");
$actualizados = 0;
foreach ($cupos as $cupo) {
    $grado = strtolower(trim($cupo['grado']));
    if (isset($mapaGrados[$grado])) {
        $nuevoGrado = $mapaGrados[$grado];
        executeQuery("UPDATE cupos SET grado = ? WHERE id = ?", [$nuevoGrado, $cupo['id']]);
        echo "✅ Cupo ID {$cupo['id']} → Grado: {$cupo['grado']} → $nuevoGrado\n";
        $actualizados++;
    } else {
        echo "⚠️  Grado no reconocido: '{$cupo['grado']}' (ID: {$cupo['id']})\n";
    }
}
echo "\nTotal de cupos actualizados: $actualizados\n";
echo "\n¡Listo! Todos los grados ahora son numéricos o 'Transición'.\n";
?> 