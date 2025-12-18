<?php
/**
 * VERIFICACIÓN DE MEJORAS IMPLEMENTADAS
 * Script para confirmar que todas las mejoras críticas se aplicaron correctamente
 */

require_once 'config/database.php';

echo "<h1>✅ VERIFICACIÓN DE MEJORAS IMPLEMENTADAS</h1>";
echo "<h2>Sistema Educa Sincelejo</h2>";
echo "<p><strong>Fecha de verificación:</strong> " . date('d/m/Y H:i:s') . "</p>";
echo "<hr>";

$verificados = [];
$pendientes = [];

try {
    $pdo = getConnection();

    // ========================================================================
    // 1. VERIFICAR MOTOR INNODB
    // ========================================================================
    echo "<h2>📊 1. Verificación de Motor InnoDB</h2>";

    $sql = "SELECT TABLE_NAME, ENGINE
            FROM INFORMATION_SCHEMA.TABLES
            WHERE TABLE_SCHEMA = DATABASE()
            AND TABLE_NAME IN ('colegios', 'cupos', 'usuarios', 'preinscripciones', 'calificaciones')";

    $motores = getRows($sql);

    foreach ($motores as $motor) {
        if ($motor['ENGINE'] === 'InnoDB') {
            $verificados[] = "Motor InnoDB en tabla {$motor['TABLE_NAME']}";
            echo "<p style='color: green;'>✅ Tabla <code>{$motor['TABLE_NAME']}</code>: InnoDB</p>";
        } else {
            $pendientes[] = "Motor no es InnoDB en tabla {$motor['TABLE_NAME']} (actual: {$motor['ENGINE']})";
            echo "<p style='color: red;'>❌ Tabla <code>{$motor['TABLE_NAME']}</code>: {$motor['ENGINE']}</p>";
        }
    }

    // ========================================================================
    // 2. VERIFICAR FOREIGN KEYS
    // ========================================================================
    echo "<h2>🔗 2. Verificación de Foreign Keys</h2>";

    $sql = "SELECT
        TABLE_NAME,
        COLUMN_NAME,
        CONSTRAINT_NAME,
        REFERENCED_TABLE_NAME,
        REFERENCED_COLUMN_NAME
    FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE
    WHERE TABLE_SCHEMA = DATABASE()
    AND REFERENCED_TABLE_NAME IS NOT NULL
    ORDER BY TABLE_NAME";

    $fks = getRows($sql);

    $fkEsperadas = [
        'cupos.colegio_id' => 'colegios.id',
        'preinscripciones.colegio_id' => 'colegios.id',
        'calificaciones.colegio_id' => 'colegios.id',
        'usuarios.colegio_id' => 'colegios.id'
    ];

    $fkEncontradas = [];
    foreach ($fks as $fk) {
        $key = $fk['TABLE_NAME'] . '.' . $fk['COLUMN_NAME'];
        $ref = $fk['REFERENCED_TABLE_NAME'] . '.' . $fk['REFERENCED_COLUMN_NAME'];
        $fkEncontradas[$key] = $ref;
    }

    foreach ($fkEsperadas as $fk => $ref) {
        if (isset($fkEncontradas[$fk]) && $fkEncontradas[$fk] === $ref) {
            $verificados[] = "FK $fk -> $ref";
            echo "<p style='color: green;'>✅ FK: <code>$fk</code> → <code>$ref</code></p>";
        } else {
            $pendientes[] = "FK faltante: $fk -> $ref";
            echo "<p style='color: red;'>❌ FK faltante: <code>$fk</code> → <code>$ref</code></p>";
        }
    }

    // ========================================================================
    // 3. VERIFICAR CAMPO ETAPA EN CUPOS
    // ========================================================================
    echo "<h2>➕ 3. Verificación de Campo 'etapa' en Cupos</h2>";

    $sql = "SELECT COUNT(*) as existe FROM INFORMATION_SCHEMA.COLUMNS
            WHERE TABLE_NAME = 'cupos' AND COLUMN_NAME = 'etapa' AND TABLE_SCHEMA = DATABASE()";

    $existe = getRow($sql);

    if ($existe['existe'] > 0) {
        $verificados[] = "Campo 'etapa' en tabla cupos";
        echo "<p style='color: green;'>✅ Campo <code>etapa</code> existe en tabla <code>cupos</code></p>";

        // Verificar que tiene valores
        $sql = "SELECT COUNT(*) as con_etapa FROM cupos WHERE etapa IS NOT NULL";
        $conEtapa = getRow($sql);
        $sql = "SELECT COUNT(*) as total FROM cupos";
        $total = getRow($sql);

        if ($conEtapa['con_etapa'] == $total['total']) {
            $verificados[] = "Campo 'etapa' tiene valores en todos los registros";
            echo "<p style='color: green;'>✅ Campo <code>etapa</code> tiene valores en todos los registros ({$conEtapa['con_etapa']}/{$total['total']})</p>";
        } else {
            $pendientes[] = "Campo 'etapa' incompleto: {$conEtapa['con_etapa']}/{$total['total']} registros";
            echo "<p style='color: orange;'>⚠️ Campo <code>etapa</code> incompleto: {$conEtapa['con_etapa']}/{$total['total']} registros</p>";
        }
    } else {
        $pendientes[] = "Campo 'etapa' no existe en tabla cupos";
        echo "<p style='color: red;'>❌ Campo <code>etapa</code> no existe en tabla <code>cupos</code></p>";
    }

    // ========================================================================
    // 4. VERIFICAR ÍNDICES
    // ========================================================================
    echo "<h2>🔍 4. Verificación de Índices</h2>";

    $sql = "SELECT TABLE_NAME, INDEX_NAME, COLUMN_NAME
            FROM INFORMATION_SCHEMA.STATISTICS
            WHERE TABLE_SCHEMA = DATABASE()
            AND INDEX_NAME != 'PRIMARY'
            ORDER BY TABLE_NAME, INDEX_NAME";

    $indices = getRows($sql);

    $indicesEsperados = [
        'colegios' => ['activo', 'tipo', 'zona', 'jornada'],
        'cupos' => ['colegio_id', 'etapa'],
        'preinscripciones' => ['estado', 'fecha_solicitud', 'colegio_id'],
        'usuarios' => ['rol', 'activo'],
        'calificaciones' => ['colegio_id', 'calificacion']
    ];

    $indicesEncontrados = [];
    foreach ($indices as $index) {
        if (!isset($indicesEncontrados[$index['TABLE_NAME']])) {
            $indicesEncontrados[$index['TABLE_NAME']] = [];
        }
        $indicesEncontrados[$index['TABLE_NAME']][] = $index['COLUMN_NAME'];
    }

    foreach ($indicesEsperados as $tabla => $campos) {
        foreach ($campos as $campo) {
            if (isset($indicesEncontrados[$tabla]) && in_array($campo, $indicesEncontrados[$tabla])) {
                $verificados[] = "Índice en $tabla.$campo";
                echo "<p style='color: green;'>✅ Índice: <code>$tabla.$campo</code></p>";
            } else {
                $pendientes[] = "Índice faltante: $tabla.$campo";
                echo "<p style='color: red;'>❌ Índice faltante: <code>$tabla.$campo</code></p>";
            }
        }
    }

    // ========================================================================
    // 5. VERIFICAR INTEGRIDAD DE DATOS
    // ========================================================================
    echo "<h2>🧹 5. Verificación de Integridad de Datos</h2>";

    // Cupos huérfanos
    $sql = "SELECT COUNT(*) as total FROM cupos c LEFT JOIN colegios co ON c.colegio_id = co.id WHERE co.id IS NULL";
    $huerfanos = getRow($sql);

    if ($huerfanos['total'] == 0) {
        $verificados[] = "No hay cupos huérfanos";
        echo "<p style='color: green;'>✅ No hay cupos huérfanos</p>";
    } else {
        $pendientes[] = "{$huerfanos['total']} cupos huérfanos encontrados";
        echo "<p style='color: red;'>❌ {$huerfanos['total']} cupos huérfanos encontrados</p>";
    }

    // Inconsistencias en cupos
    $sql = "SELECT COUNT(*) as total FROM cupos WHERE cupos_total != (cupos_disponibles + cupos_ocupados)";
    $inconsistentes = getRow($sql);

    if ($inconsistentes['total'] == 0) {
        $verificados[] = "Cupos matemáticamente consistentes";
        echo "<p style='color: green;'>✅ Cupos matemáticamente consistentes</p>";
    } else {
        $pendientes[] = "{$inconsistentes['total']} cupos con inconsistencias matemáticas";
        echo "<p style='color: red;'>❌ {$inconsistentes['total']} cupos con inconsistencias matemáticas</p>";
    }

    // Valores negativos
    $sql = "SELECT COUNT(*) as total FROM cupos WHERE cupos_disponibles < 0 OR cupos_ocupados < 0 OR cupos_total < 0";
    $negativos = getRow($sql);

    if ($negativos['total'] == 0) {
        $verificados[] = "No hay valores negativos en cupos";
        echo "<p style='color: green;'>✅ No hay valores negativos en cupos</p>";
    } else {
        $pendientes[] = "{$negativos['total']} cupos con valores negativos";
        echo "<p style='color: red;'>❌ {$negativos['total']} cupos con valores negativos</p>";
    }

    // ========================================================================
    // 6. VERIFICAR TRIGGERS
    // ========================================================================
    echo "<h2>⚙️ 6. Verificación de Triggers</h2>";

    $sql = "SELECT TRIGGER_NAME, EVENT_MANIPULATION, ACTION_TIMING
            FROM INFORMATION_SCHEMA.TRIGGERS
            WHERE TRIGGER_SCHEMA = DATABASE()
            ORDER BY TRIGGER_NAME";

    $triggers = getRows($sql);

    $triggersEsperados = ['tr_calificaciones_check', 'tr_cupos_check', 'tr_cupos_consistencia', 'tr_cupos_updated'];

    $triggersEncontrados = array_column($triggers, 'TRIGGER_NAME');

    foreach ($triggersEsperados as $trigger) {
        if (in_array($trigger, $triggersEncontrados)) {
            $verificados[] = "Trigger $trigger existe";
            echo "<p style='color: green;'>✅ Trigger: <code>$trigger</code></p>";
        } else {
            $pendientes[] = "Trigger faltante: $trigger";
            echo "<p style='color: red;'>❌ Trigger faltante: <code>$trigger</code></p>";
        }
    }

    // ========================================================================
    // 7. VERIFICAR TABLA OPINIONES
    // ========================================================================
    echo "<h2>🗑️ 7. Verificación de Tabla 'opiniones'</h2>";

    $sql = "SELECT COUNT(*) as existe FROM INFORMATION_SCHEMA.TABLES
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'opiniones'";

    $existe = getRow($sql);

    if ($existe['existe'] == 0) {
        $verificados[] = "Tabla 'opiniones' eliminada correctamente";
        echo "<p style='color: green;'>✅ Tabla <code>opiniones</code> eliminada correctamente</p>";
    } else {
        $pendientes[] = "Tabla 'opiniones' aún existe";
        echo "<p style='color: orange;'>⚠️ Tabla <code>opiniones</code> aún existe (verificar si tiene datos)</p>";
    }

    // ========================================================================
    // RESUMEN FINAL
    // ========================================================================
    echo "<h2>📊 RESUMEN DE VERIFICACIÓN</h2>";

    echo "<div style='background: #d4edda; color: #155724; padding: 15px; margin: 10px 0; border-radius: 5px;'>";
    echo "<h3>✅ VERIFICADO (" . count($verificados) . " elementos)</h3>";
    echo "<ul>";
    foreach ($verificados as $verificado) {
        echo "<li>$verificado</li>";
    }
    echo "</ul>";
    echo "</div>";

    if (count($pendientes) > 0) {
        echo "<div style='background: #f8d7da; color: #721c24; padding: 15px; margin: 10px 0; border-radius: 5px;'>";
        echo "<h3>❌ PENDIENTE (" . count($pendientes) . " elementos)</h3>";
        echo "<ul>";
        foreach ($pendientes as $pendiente) {
            echo "<li>$pendiente</li>";
        }
        echo "</ul>";
        echo "</div>";
    } else {
        echo "<div style='background: #d4edda; color: #155724; padding: 15px; margin: 10px 0; border-radius: 5px;'>";
        echo "<h3>🎉 ¡TODAS LAS MEJORAS VERIFICADAS EXITOSAMENTE!</h3>";
        echo "<p>La base de datos está completamente optimizada y segura.</p>";
        echo "</div>";
    }

    // Estadísticas finales
    echo "<h3>📈 Estadísticas Finales:</h3>";
    echo "<ul>";
    echo "<li><strong>Motor:</strong> InnoDB</li>";
    echo "<li><strong>Foreign Keys:</strong> " . count($fks) . "</li>";
    echo "<li><strong>Índices:</strong> " . count($indices) . "</li>";
    echo "<li><strong>Triggers:</strong> " . count($triggers) . "</li>";
    echo "<li><strong>Integridad:</strong> " . (count($pendientes) == 0 ? "Perfecta" : "Requiere atención") . "</li>";
    echo "</ul>";

} catch (Exception $e) {
    echo "<div style='background: #f8d7da; color: #721c24; padding: 10px; margin: 10px 0; border-radius: 5px;'>";
    echo "<h3>❌ Error en la verificación:</h3>";
    echo "<p>" . $e->getMessage() . "</p>";
    echo "</div>";
}

echo "<hr>";
echo "<p style='text-align: center; color: #666;'><em>Verificación completada el " . date('d/m/Y H:i:s') . "</em></p>";
?>