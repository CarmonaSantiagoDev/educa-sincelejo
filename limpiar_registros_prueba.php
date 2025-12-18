<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

echo "<h1>🧹 LIMPIEZA DE REGISTROS DE PRUEBA</h1>";
echo "<p>Este script identifica y elimina registros de testeo que no deberían aparecer para usuarios reales.</p>";

// 1. Identificar registros de testeo en agendamientos
echo "<h2>📊 Registros de Testeo en Agendamientos</h2>";

$agendamientos_test = getRows("SELECT id, nombre_estudiante, email_acudiente, usuario_id, estado, fecha_solicitud
                              FROM agendamientos
                              WHERE (LOWER(nombre_estudiante) LIKE '%test%' OR
                                     LOWER(nombre_estudiante) LIKE '%prueba%' OR
                                     LOWER(email_acudiente) LIKE '%test%' OR
                                     LOWER(email_acudiente) LIKE '%prueba%' OR
                                     LOWER(email_acudiente) LIKE '%example%' OR
                                     LOWER(email_acudiente) LIKE '%demo%')
                              ORDER BY fecha_solicitud DESC");

echo "<h3>Agendamientos de Testeo Encontrados:</h3>";
if (empty($agendamientos_test)) {
    echo "<p>✅ No se encontraron agendamientos de testeo</p>";
} else {
    echo "<p>❌ Encontrados " . count($agendamientos_test) . " registros de testeo:</p>";
    echo "<table border='1'><tr><th>ID</th><th>Estudiante</th><th>Email</th><th>Usuario ID</th><th>Estado</th><th>Fecha</th></tr>";
    foreach ($agendamientos_test as $ag) {
        echo "<tr>";
        echo "<td>{$ag['id']}</td>";
        echo "<td>{$ag['nombre_estudiante']}</td>";
        echo "<td>{$ag['email_acudiente']}</td>";
        echo "<td>" . ($ag['usuario_id'] ?? 'NULL') . "</td>";
        echo "<td>{$ag['estado']}</td>";
        echo "<td>{$ag['fecha_solicitud']}</td>";
        echo "</tr>";
    }
    echo "</table>";
}

// 2. Identificar registros de testeo en preinscripciones
echo "<h2>📊 Registros de Testeo en Preinscripciones</h2>";

$preinscripciones_test = getRows("SELECT id, nombre_estudiante, email_acudiente, usuario_id, estado, fecha_solicitud
                                 FROM preinscripciones
                                 WHERE (LOWER(nombre_estudiante) LIKE '%test%' OR
                                        LOWER(nombre_estudiante) LIKE '%prueba%' OR
                                        LOWER(email_acudiente) LIKE '%test%' OR
                                        LOWER(email_acudiente) LIKE '%prueba%' OR
                                        LOWER(email_acudiente) LIKE '%example%' OR
                                        LOWER(email_acudiente) LIKE '%demo%')
                                 ORDER BY fecha_solicitud DESC");

echo "<h3>Preinscripciones de Testeo Encontrados:</h3>";
if (empty($preinscripciones_test)) {
    echo "<p>✅ No se encontraron preinscripciones de testeo</p>";
} else {
    echo "<p>❌ Encontrados " . count($preinscripciones_test) . " registros de testeo:</p>";
    echo "<table border='1'><tr><th>ID</th><th>Estudiante</th><th>Email</th><th>Usuario ID</th><th>Estado</th><th>Fecha</th></tr>";
    foreach ($preinscripciones_test as $pre) {
        echo "<tr>";
        echo "<td>{$pre['id']}</td>";
        echo "<td>{$pre['nombre_estudiante']}</td>";
        echo "<td>{$pre['email_acudiente']}</td>";
        echo "<td>" . ($pre['usuario_id'] ?? 'NULL') . "</td>";
        echo "<td>{$pre['estado']}</td>";
        echo "<td>{$pre['fecha_solicitud']}</td>";
        echo "</tr>";
    }
    echo "</table>";
}

// 3. LIMPIEZA AUTOMÁTICA
echo "<h2>🗑️ ELIMINACIÓN DE REGISTROS DE PRUEBA</h2>";

$eliminados_ag = 0;
$eliminados_pre = 0;

if (!empty($agendamientos_test)) {
    foreach ($agendamientos_test as $ag) {
        $result = getConnection()->prepare("DELETE FROM agendamientos WHERE id = ?")->execute([$ag['id']]);
        if ($result) {
            $eliminados_ag++;
            echo "<p>✅ Agendamiento ID {$ag['id']} eliminado</p>";
        }
    }
}

if (!empty($preinscripciones_test)) {
    foreach ($preinscripciones_test as $pre) {
        $result = getConnection()->prepare("DELETE FROM preinscripciones WHERE id = ?")->execute([$pre['id']]);
        if ($result) {
            $eliminados_pre++;
            echo "<p>✅ Preinscripción ID {$pre['id']} eliminada</p>";
        }
    }
}

echo "<h2>📈 RESUMEN DE LIMPIEZA</h2>";
echo "<ul>";
echo "<li>Agendamientos de testeo eliminados: {$eliminados_ag}</li>";
echo "<li>Preinscripciones de testeo eliminadas: {$eliminados_pre}</li>";
echo "<li>Total registros eliminados: " . ($eliminados_ag + $eliminados_pre) . "</li>";
echo "</ul>";

if (($eliminados_ag + $eliminados_pre) > 0) {
    echo "<p><strong>✅ REGISTROS DE PRUEBA ELIMINADOS</strong></p>";
    echo "<p>Los usuarios ya no verán registros de testeo irrelevantes.</p>";
} else {
    echo "<p>✅ No se encontraron registros de prueba para eliminar</p>";
}

// 4. Verificación de estados inválidos
echo "<h2>🔍 VERIFICACIÓN DE ESTADOS INVÁLIDOS</h2>";

$estados_invalidos_ag = getRows("SELECT id, estado, nombre_estudiante, email_acudiente
                                FROM agendamientos
                                WHERE estado NOT IN ('pendiente', 'confirmado', 'cancelado', 'aceptado_usuario', 'rechazado_usuario', 'aprobada', 'rechazada')
                                ORDER BY id");

$estados_invalidos_pre = getRows("SELECT id, estado, nombre_estudiante, email_acudiente
                                 FROM preinscripciones
                                 WHERE estado NOT IN ('pendiente', 'aprobada', 'rechazada', 'confirmada', 'cancelada', 'aceptada_usuario', 'rechazada_usuario')
                                 ORDER BY id");

echo "<h3>Estados inválidos en agendamientos:</h3>";
if (empty($estados_invalidos_ag)) {
    echo "<p>✅ No hay estados inválidos en agendamientos</p>";
} else {
    echo "<p>❌ " . count($estados_invalidos_ag) . " registros con estados inválidos:</p>";
    echo "<table border='1'><tr><th>ID</th><th>Estado</th><th>Estudiante</th><th>Email</th></tr>";
    foreach ($estados_invalidos_ag as $ag) {
        echo "<tr><td>{$ag['id']}</td><td>{$ag['estado']}</td><td>{$ag['nombre_estudiante']}</td><td>{$ag['email_acudiente']}</td></tr>";
    }
    echo "</table>";
}

echo "<h3>Estados inválidos en preinscripciones:</h3>";
if (empty($estados_invalidos_pre)) {
    echo "<p>✅ No hay estados inválidos en preinscripciones</p>";
} else {
    echo "<p>❌ " . count($estados_invalidos_pre) . " registros con estados inválidos:</p>";
    echo "<table border='1'><tr><th>ID</th><th>Estado</th><th>Estudiante</th><th>Email</th></tr>";
    foreach ($estados_invalidos_pre as $pre) {
        echo "<tr><td>{$pre['id']}</td><td>{$pre['estado']}</td><td>{$pre['nombre_estudiante']}</td><td>{$pre['email_acudiente']}</td></tr>";
    }
    echo "</table>";
}

echo "<h2>✅ FIN DE LA LIMPIEZA</h2>";
?>