<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

echo "<h1>🔧 CORRECCIÓN DE INTEGRIDAD DE DATOS</h1>";
echo "<p>Este script corrige registros que tienen usuario_id asignado incorrectamente.</p>";

// 1. Encontrar registros problemáticos en agendamientos
echo "<h2>📊 Registros problemáticos en Agendamientos</h2>";

$ag_problemas = getRows("SELECT a.id, a.email_acudiente, a.usuario_id, u.email as usuario_email, u.nombre as usuario_nombre
                        FROM agendamientos a
                        LEFT JOIN usuarios u ON a.usuario_id = u.id
                        WHERE a.usuario_id IS NOT NULL
                        AND a.email_acudiente != u.email");

if (empty($ag_problemas)) {
    echo "<p>✅ No hay problemas de integridad en agendamientos</p>";
} else {
    echo "<p>❌ Encontrados " . count($ag_problemas) . " registros problemáticos:</p>";
    echo "<table border='1'><tr><th>ID</th><th>Email Acudiente</th><th>Usuario ID</th><th>Usuario Email</th><th>Usuario Nombre</th><th>Acción</th></tr>";
    foreach ($ag_problemas as $problema) {
        echo "<tr>";
        echo "<td>{$problema['id']}</td>";
        echo "<td>{$problema['email_acudiente']}</td>";
        echo "<td>{$problema['usuario_id']}</td>";
        echo "<td>" . ($problema['usuario_email'] ?? 'N/A') . "</td>";
        echo "<td>" . ($problema['usuario_nombre'] ?? 'N/A') . "</td>";
        echo "<td><strong>ASIGNAR NULL</strong></td>";
        echo "</tr>";
    }
    echo "</table>";
}

// 2. Encontrar registros problemáticos en preinscripciones
echo "<h2>📊 Registros problemáticos en Preinscripciones</h2>";

$pre_problemas = getRows("SELECT p.id, p.email_acudiente, p.usuario_id, u.email as usuario_email, u.nombre as usuario_nombre
                         FROM preinscripciones p
                         LEFT JOIN usuarios u ON p.usuario_id = u.id
                         WHERE p.usuario_id IS NOT NULL
                         AND p.email_acudiente != u.email");

if (empty($pre_problemas)) {
    echo "<p>✅ No hay problemas de integridad en preinscripciones</p>";
} else {
    echo "<p>❌ Encontrados " . count($pre_problemas) . " registros problemáticos:</p>";
    echo "<table border='1'><tr><th>ID</th><th>Email Acudiente</th><th>Usuario ID</th><th>Usuario Email</th><th>Usuario Nombre</th><th>Acción</th></tr>";
    foreach ($pre_problemas as $problema) {
        echo "<tr>";
        echo "<td>{$problema['id']}</td>";
        echo "<td>{$problema['email_acudiente']}</td>";
        echo "<td>{$problema['usuario_id']}</td>";
        echo "<td>" . ($problema['usuario_email'] ?? 'N/A') . "</td>";
        echo "<td>" . ($problema['usuario_nombre'] ?? 'N/A') . "</td>";
        echo "<td><strong>ASIGNAR NULL</strong></td>";
        echo "</tr>";
    }
    echo "</table>";
}

// 3. CORRECCIÓN AUTOMÁTICA
echo "<h2>🔧 CORRIENDO CORRECCIONES</h2>";

$corregidos_ag = 0;
$corregidos_pre = 0;

if (!empty($ag_problemas)) {
    foreach ($ag_problemas as $problema) {
        $result = getConnection()->prepare("UPDATE agendamientos SET usuario_id = NULL WHERE id = ?")->execute([$problema['id']]);
        if ($result) {
            $corregidos_ag++;
            echo "<p>✅ Agendamiento ID {$problema['id']}: usuario_id establecido a NULL</p>";
        }
    }
}

if (!empty($pre_problemas)) {
    foreach ($pre_problemas as $problema) {
        $result = getConnection()->prepare("UPDATE preinscripciones SET usuario_id = NULL WHERE id = ?")->execute([$problema['id']]);
        if ($result) {
            $corregidos_pre++;
            echo "<p>✅ Preinscripción ID {$problema['id']}: usuario_id establecido a NULL</p>";
        }
    }
}

echo "<h2>📈 RESUMEN DE CORRECCIONES</h2>";
echo "<ul>";
echo "<li>Agendamientos corregidos: {$corregidos_ag}</li>";
echo "<li>Preinscripciones corregidas: {$corregidos_pre}</li>";
echo "<li>Total corregido: " . ($corregidos_ag + $corregidos_pre) . "</li>";
echo "</ul>";

if (($corregidos_ag + $corregidos_pre) > 0) {
    echo "<p><strong>✅ INTEGRIDAD DE DATOS RESTAURADA</strong></p>";
    echo "<p>Ahora el dashboard solo mostrará registros que pertenezcan realmente a cada usuario.</p>";
} else {
    echo "<p>✅ No se requirieron correcciones</p>";
}

echo "<h2>🔍 VERIFICACIÓN FINAL</h2>";

// Verificar que ya no hay problemas
$ag_verif = getRows("SELECT COUNT(*) as count FROM agendamientos a LEFT JOIN usuarios u ON a.usuario_id = u.id WHERE a.usuario_id IS NOT NULL AND a.email_acudiente != u.email");
$pre_verif = getRows("SELECT COUNT(*) as count FROM preinscripciones p LEFT JOIN usuarios u ON p.usuario_id = u.id WHERE p.usuario_id IS NOT NULL AND p.email_acudiente != u.email");

echo "<ul>";
echo "<li>Problemas restantes en agendamientos: {$ag_verif[0]['count']}</li>";
echo "<li>Problemas restantes en preinscripciones: {$pre_verif[0]['count']}</li>";
echo "</ul>";

echo "<h2>✅ FIN DEL PROCESO</h2>";
?>