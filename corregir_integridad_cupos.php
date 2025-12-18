<?php
require_once 'config/database.php';

echo "<h1>🔧 Corrigiendo Integridad de Datos: Relaciones Cupos-Colegios</h1>";
echo "<pre>";

try {
    $pdo = getConnection();
    echo "✅ Conexión a base de datos exitosa\n\n";

    // 1. Verificar y crear foreign key constraint si no existe
    echo "1. Verificando Foreign Key Constraint:\n";

    $sql = "SELECT CONSTRAINT_NAME
            FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE
            WHERE TABLE_NAME = 'cupos'
            AND COLUMN_NAME = 'colegio_id'
            AND REFERENCED_TABLE_NAME = 'colegios'
            AND TABLE_SCHEMA = DATABASE()";

    $fk_exists = getRow($sql);

    if (!$fk_exists) {
        echo "   Foreign Key no existe. Creando...\n";

        // Primero eliminar cupos huérfanos
        $sql_delete_orphans = "DELETE c FROM cupos c
                               LEFT JOIN colegios co ON c.colegio_id = co.id
                               WHERE co.id IS NULL";
        $stmt = $pdo->prepare($sql_delete_orphans);
        $orphans_deleted = $stmt->execute();
        echo "   ✅ Eliminados cupos huérfanos\n";

        // Ahora crear el foreign key
        $sql_fk = "ALTER TABLE cupos
                   ADD CONSTRAINT fk_cupos_colegio
                   FOREIGN KEY (colegio_id) REFERENCES colegios(id)
                   ON DELETE CASCADE ON UPDATE CASCADE";
        $pdo->exec($sql_fk);
        echo "   ✅ Foreign Key constraint creado correctamente\n";
    } else {
        echo "   ✅ Foreign Key ya existe: {$fk_exists['CONSTRAINT_NAME']}\n";
    }

    // 2. Verificar integridad de datos
    echo "\n2. Verificando Integridad de Datos:\n";

    // Cupos huérfanos
    $sql = "SELECT COUNT(*) as total FROM cupos c LEFT JOIN colegios co ON c.colegio_id = co.id WHERE co.id IS NULL";
    $orphans = getRow($sql);
    echo "   Cupos huérfanos: {$orphans['total']}\n";

    // Colegios sin cupos
    $sql = "SELECT COUNT(*) as total FROM colegios co LEFT JOIN cupos c ON co.id = c.colegio_id WHERE c.id IS NULL AND co.activo = 1";
    $without_cupos = getRow($sql);
    echo "   Colegios activos sin cupos: {$without_cupos['total']}\n";

    // 3. Crear cupos por defecto para colegios que no tienen
    if ($without_cupos['total'] > 0) {
        echo "\n3. Creando cupos por defecto para colegios sin cupos:\n";

        $sql = "SELECT id, nombre FROM colegios WHERE activo = 1 AND id NOT IN (SELECT DISTINCT colegio_id FROM cupos)";
        $colegios_sin_cupos = getRows($sql);

        foreach ($colegios_sin_cupos as $colegio) {
            // Crear cupos para grados de primaria (1-5) y secundaria (6-11)
            for ($grado = 1; $grado <= 11; $grado++) {
                $etapa = $grado <= 5 ? 'Primaria' : 'Secundaria';

                $sql_insert = "INSERT INTO cupos (colegio_id, etapa, grado, cupos_disponibles, cupos_ocupados, cupos_total, fecha_actualizacion)
                               VALUES (?, ?, ?, 30, 0, 30, NOW())";
                $stmt = $pdo->prepare($sql_insert);
                $stmt->execute([$colegio['id'], $etapa, $grado]);
            }
            echo "   ✅ Creados cupos para colegio: {$colegio['nombre']}\n";
        }
    }

    // 4. Verificar que todos los cupos tengan valores válidos
    echo "\n4. Verificando valores de cupos:\n";

    // Cupos con valores negativos
    $sql = "SELECT COUNT(*) as total FROM cupos WHERE cupos_disponibles < 0 OR cupos_ocupados < 0 OR cupos_total < 0";
    $invalid_cupos = getRow($sql);
    echo "   Cupos con valores negativos: {$invalid_cupos['total']}\n";

    if ($invalid_cupos['total'] > 0) {
        // Corregir valores negativos
        $sql_update = "UPDATE cupos SET
                       cupos_disponibles = GREATEST(cupos_disponibles, 0),
                       cupos_ocupados = GREATEST(cupos_ocupados, 0),
                       cupos_total = GREATEST(cupos_total, 0),
                       fecha_actualizacion = NOW()
                       WHERE cupos_disponibles < 0 OR cupos_ocupados < 0 OR cupos_total < 0";
        $pdo->exec($sql_update);
        echo "   ✅ Corregidos valores negativos en cupos\n";
    }

    // 5. Verificar consistencia: cupos_total = cupos_disponibles + cupos_ocupados
    $sql = "SELECT COUNT(*) as total FROM cupos WHERE cupos_total != (cupos_disponibles + cupos_ocupados)";
    $inconsistent = getRow($sql);
    echo "   Cupos con inconsistencias: {$inconsistent['total']}\n";

    if ($inconsistent['total'] > 0) {
        // Recalcular cupos_total
        $sql_update = "UPDATE cupos SET
                       cupos_total = cupos_disponibles + cupos_ocupados,
                       fecha_actualizacion = NOW()
                       WHERE cupos_total != (cupos_disponibles + cupos_ocupados)";
        $pdo->exec($sql_update);
        echo "   ✅ Recalculados cupos_total inconsistentes\n";
    }

    // 6. Estadísticas finales
    echo "\n6. Estadísticas Finales:\n";

    $sql = "SELECT COUNT(*) as total FROM cupos";
    $total_cupos = getRow($sql);
    echo "   Total cupos: {$total_cupos['total']}\n";

    $sql = "SELECT COUNT(*) as total FROM colegios WHERE activo = 1";
    $total_colegios = getRow($sql);
    echo "   Total colegios activos: {$total_colegios['total']}\n";

    $sql = "SELECT COUNT(DISTINCT colegio_id) as total FROM cupos";
    $colegios_con_cupos = getRow($sql);
    echo "   Colegios con cupos: {$colegios_con_cupos['total']}\n";

    echo "\n✅ CORRECCIÓN COMPLETADA EXITOSAMENTE\n";

} catch (Exception $e) {
    echo "❌ ERROR: " . $e->getMessage() . "\n";
    echo "🔍 Revisa los logs para más detalles\n";
}

echo "</pre>";
?>