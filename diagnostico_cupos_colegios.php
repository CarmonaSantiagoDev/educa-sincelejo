<?php
require_once 'includes/functions.php';

echo "<h1>🔍 Diagnóstico de Relaciones Cupos-Colegios</h1>";
echo "<pre>";

// 1. Estructura de la tabla cupos
echo "1. Estructura de la tabla cupos:\n";
$sql = 'DESCRIBE cupos';
$columns = getRows($sql);
foreach ($columns as $col) {
    echo "- {$col['Field']}: {$col['Type']} ({$col['Null']}) Key: {$col['Key']}\n";
}
echo "\n";

// 2. Estadísticas generales
echo "2. Estadísticas Generales:\n";
$sql = 'SELECT COUNT(*) as total FROM cupos';
$total_cupos = getRow($sql);
echo "Total de cupos: {$total_cupos['total']}\n";

$sql = 'SELECT COUNT(*) as total FROM colegios WHERE activo = 1';
$total_colegios = getRow($sql);
echo "Total de colegios activos: {$total_colegios['total']}\n\n";

// 3. Verificar relaciones
echo "3. Verificación de Relaciones:\n";
$sql = 'SELECT c.id, c.colegio_id, c.grado, co.nombre as colegio_nombre, co.activo
        FROM cupos c
        LEFT JOIN colegios co ON c.colegio_id = co.id
        ORDER BY c.id LIMIT 10';
$cupos_relacion = getRows($sql);

foreach ($cupos_relacion as $cupo) {
    $status = $cupo['colegio_nombre'] ? '✅ Relacionado' : '❌ Sin relación';
    $activo = $cupo['activo'] ? 'Sí' : 'No';
    echo "Cupo ID {$cupo['id']}: Colegio ID {$cupo['colegio_id']} - {$cupo['colegio_nombre']} (Activo: {$activo}) - {$status}\n";
}
echo "\n";

// 4. Cupos huérfanos
echo "4. Cupos Huérfanos (sin colegio relacionado):\n";
$sql = 'SELECT COUNT(*) as total FROM cupos c LEFT JOIN colegios co ON c.colegio_id = co.id WHERE co.id IS NULL';
$huerfanos = getRow($sql);
echo "Total cupos huérfanos: {$huerfanos['total']}\n";

if ($huerfanos['total'] > 0) {
    $sql = 'SELECT c.id, c.colegio_id, c.grado FROM cupos c LEFT JOIN colegios co ON c.colegio_id = co.id WHERE co.id IS NULL LIMIT 5';
    $ejemplos = getRows($sql);
    foreach ($ejemplos as $e) {
        echo "- Cupo ID {$e['id']}: Colegio ID {$e['colegio_id']}, Grado {$e['grado']}\n";
    }
}
echo "\n";

// 5. Colegios sin cupos
echo "5. Colegios sin cupos:\n";
$sql = 'SELECT COUNT(*) as total FROM colegios co LEFT JOIN cupos c ON co.id = c.colegio_id WHERE c.id IS NULL AND co.activo = 1';
$sin_cupos = getRow($sql);
echo "Total colegios sin cupos: {$sin_cupos['total']}\n";

if ($sin_cupos['total'] > 0) {
    $sql = 'SELECT co.id, co.nombre FROM colegios co LEFT JOIN cupos c ON co.id = c.colegio_id WHERE c.id IS NULL AND co.activo = 1 LIMIT 5';
    $ejemplos = getRows($sql);
    foreach ($ejemplos as $e) {
        echo "- Colegio ID {$e['id']}: {$e['nombre']}\n";
    }
}
echo "\n";

// 6. Verificar foreign key constraint
echo "6. Verificación de Restricción de Clave Foránea:\n";
try {
    $sql = 'SELECT CONSTRAINT_NAME, TABLE_NAME, COLUMN_NAME, REFERENCED_TABLE_NAME, REFERENCED_COLUMN_NAME
            FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE
            WHERE TABLE_NAME = "cupos" AND COLUMN_NAME = "colegio_id" AND REFERENCED_TABLE_NAME IS NOT NULL';
    $fk_info = getRows($sql);
    if (count($fk_info) > 0) {
        echo "✅ Foreign Key existe:\n";
        foreach ($fk_info as $fk) {
            echo "- Constraint: {$fk['CONSTRAINT_NAME']}\n";
            echo "- Tabla: {$fk['TABLE_NAME']} -> {$fk['REFERENCED_TABLE_NAME']} ({$fk['COLUMN_NAME']} -> {$fk['REFERENCED_COLUMN_NAME']})\n";
        }
    } else {
        echo "❌ No se encontró restricción de clave foránea para cupos.colegio_id\n";
    }
} catch (Exception $e) {
    echo "Error al verificar FK: " . $e->getMessage() . "\n";
}

echo "\n=== FIN DEL DIAGNÓSTICO ===\n";
echo "</pre>";
?>