<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

echo "--- DIAGNOSTICO JUAN Y PAULO FREIRE ---\n";

// 1. Buscar colegio
$colegio = getRow("SELECT * FROM colegios WHERE nombre LIKE ?", ['%Paulo%']);
if ($colegio) {
    echo "Colegio encontrado: ID " . $colegio['id'] . " - " . $colegio['nombre'] . "\n";
    
    // 2. Ver cupos
    $cupos = getRows("SELECT * FROM cupos WHERE colegio_id = ?", [$colegio['id']]);
    echo "Cupos para el colegio:\n";
    foreach ($cupos as $c) {
        echo "  Grado: " . $c['grado'] . " | Total: " . $c['cupos_total'] . " | Disp: " . $c['cupos_disponibles'] . " | Ocup: " . $c['cupos_ocupados'] . "\n";
    }
} else {
    echo "Colegio 'Paulo' no encontrado.\n";
}

// 3. Buscar Agendamientos de Juan
$agendamientos = getRows("SELECT * FROM agendamientos WHERE nombre_estudiante LIKE ?", ['%Juan%']);
echo "\nAgendamientos para 'Juan':\n";
foreach ($agendamientos as $a) {
    echo "ID: " . $a['id'] . " | Estudiante: " . $a['nombre_estudiante'] . " | Estado: '" . $a['estado'] . "' (Length: " . strlen($a['estado']) . ") | Tipo: Agendamiento\n";
}

// 4. Buscar Preinscripciones de Juan
$pre = getRows("SELECT * FROM preinscripciones WHERE nombre_estudiante LIKE ?", ['%Juan%']);
echo "\nPreinscripciones para 'Juan':\n";
foreach ($pre as $p) {
    echo "ID: " . $p['id'] . " | Estudiante: " . $p['nombre_estudiante'] . " | Estado: '" . $p['estado'] . "' (Length: " . strlen($p['estado']) . ")\n";
}
?>
