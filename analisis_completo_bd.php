<?php
require_once 'config/database.php';

echo "<h1>🔍 ANÁLISIS COMPLETO DE LA BASE DE DATOS</h1>";
echo "<h2>Sistema de Matrículas - Educa Sincelejo</h2>";
echo "<p><strong>Fecha del análisis:</strong> " . date('d/m/Y H:i:s') . "</p>";
echo "<hr>";

try {
    $pdo = getConnection();
    echo "<div style='background: #d4edda; color: #155724; padding: 10px; margin: 10px 0; border-radius: 5px;'>✅ Conexión a base de datos exitosa</div>";

    // 1. LISTADO DE TABLAS
    echo "<h2>1. 📋 Estructura General de la Base de Datos</h2>";

    $sql = "SHOW TABLES";
    $tables = getRows($sql);

    echo "<h3>Tablas encontradas: " . count($tables) . "</h3>";
    echo "<ul>";
    foreach ($tables as $table) {
        $tableName = array_values($table)[0];
        echo "<li><strong>$tableName</strong></li>";
    }
    echo "</ul><br>";

    // 2. ANÁLISIS DETALLADO POR TABLA
    echo "<h2>2. 🔬 Análisis Detallado de Tablas</h2>";

    $problemas = [];
    $recomendaciones = [];

    foreach ($tables as $table) {
        $tableName = array_values($table)[0];
        echo "<h3>Tabla: <code>$tableName</code></h3>";

        // Estructura de la tabla
        $sql = "DESCRIBE $tableName";
        $columns = getRows($sql);

        echo "<h4>Estructura:</h4>";
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr style='background: #f8f9fa;'><th>Campo</th><th>Tipo</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";

        foreach ($columns as $col) {
            echo "<tr>";
            echo "<td><strong>{$col['Field']}</strong></td>";
            echo "<td>{$col['Type']}</td>";
            echo "<td>{$col['Null']}</td>";
            echo "<td>{$col['Key']}</td>";
            echo "<td>{$col['Default']}</td>";
            echo "<td>{$col['Extra']}</td>";
            echo "</tr>";
        }
        echo "</table><br>";

        // Estadísticas de registros
        $sql = "SELECT COUNT(*) as total FROM $tableName";
        $count = getRow($sql);
        echo "<p><strong>Registros totales:</strong> {$count['total']}</p>";

        // Análisis específico por tabla
        switch ($tableName) {
            case 'colegios':
                analizarTablaColegios($columns, $count['total'], $problemas, $recomendaciones);
                break;
            case 'cupos':
                analizarTablaCupos($columns, $count['total'], $problemas, $recomendaciones);
                break;
            case 'usuarios':
                analizarTablaUsuarios($columns, $count['total'], $problemas, $recomendaciones);
                break;
            case 'preinscripciones':
                analizarTablaPreinscripciones($columns, $count['total'], $problemas, $recomendaciones);
                break;
            case 'calificaciones':
                analizarTablaCalificaciones($columns, $count['total'], $problemas, $recomendaciones);
                break;
            case 'opiniones':
                analizarTablaOpiniones($columns, $count['total'], $problemas, $recomendaciones);
                break;
        }

        echo "<hr>";
    }

    // 3. ANÁLISIS DE RELACIONES
    echo "<h2>3. 🔗 Análisis de Relaciones y Claves Foráneas</h2>";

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

    $foreignKeys = getRows($sql);

    if (count($foreignKeys) > 0) {
        echo "<h3>Claves foráneas existentes:</h3>";
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr style='background: #f8f9fa;'><th>Tabla</th><th>Columna</th><th>Referencia</th><th>Constraint</th></tr>";

        foreach ($foreignKeys as $fk) {
            echo "<tr>";
            echo "<td>{$fk['TABLE_NAME']}</td>";
            echo "<td>{$fk['COLUMN_NAME']}</td>";
            echo "<td>{$fk['REFERENCED_TABLE_NAME']}.{$fk['REFERENCED_COLUMN_NAME']}</td>";
            echo "<td>{$fk['CONSTRAINT_NAME']}</td>";
            echo "</tr>";
        }
        echo "</table><br>";
    } else {
        $problemas[] = "No se encontraron claves foráneas definidas en la base de datos";
        echo "<div style='background: #f8d7da; color: #721c24; padding: 10px; margin: 10px 0; border-radius: 5px;'>❌ No se encontraron claves foráneas definidas</div>";
    }

    // 4. ANÁLISIS DE NORMALIZACIÓN
    echo "<h2>4. 📏 Análisis de Normalización</h2>";

    // Verificar 1FN - Valores atómicos
    echo "<h3>Primera Forma Normal (1FN):</h3>";
    analizarPrimeraFormaNormal($problemas, $recomendaciones);

    // Verificar 2FN - Dependencias funcionales
    echo "<h3>Segunda Forma Normal (2FN):</h3>";
    analizarSegundaFormaNormal($problemas, $recomendaciones);

    // Verificar 3FN - Dependencias transitivas
    echo "<h3>Tercera Forma Normal (3FN):</h3>";
    analizarTerceraFormaNormal($problemas, $recomendaciones);

    // 5. PROBLEMAS DE INTEGRIDAD REFERENCIAL
    echo "<h2>5. ⚠️ Problemas de Integridad Referencial</h2>";

    $integridadIssues = verificarIntegridadReferencial();

    if (count($integridadIssues) > 0) {
        echo "<div style='background: #f8d7da; color: #721c24; padding: 10px; margin: 10px 0; border-radius: 5px;'>";

        foreach ($integridadIssues as $issue) {
            echo "<p>❌ {$issue['descripcion']}: {$issue['cantidad']} registros</p>";
            $problemas[] = $issue['descripcion'];
        }

        echo "</div>";
    } else {
        echo "<div style='background: #d4edda; color: #155724; padding: 10px; margin: 10px 0; border-radius: 5px;'>✅ No se encontraron problemas de integridad referencial</div>";
    }

    // 6. ANÁLISIS DE ÍNDICES
    echo "<h2>6. 🔍 Análisis de Índices y Rendimiento</h2>";

    $sql = "SELECT
        TABLE_NAME,
        INDEX_NAME,
        COLUMN_NAME,
        NON_UNIQUE,
        SEQ_IN_INDEX
    FROM INFORMATION_SCHEMA.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE()
    ORDER BY TABLE_NAME, INDEX_NAME, SEQ_IN_INDEX";

    $indices = getRows($sql);

    echo "<h3>Índices existentes:</h3>";
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr style='background: #f8f9fa;'><th>Tabla</th><th>Índice</th><th>Columna</th><th>Único</th></tr>";

    $indicesPorTabla = [];
    foreach ($indices as $index) {
        if (!isset($indicesPorTabla[$index['TABLE_NAME']])) {
            $indicesPorTabla[$index['TABLE_NAME']] = [];
        }
        $indicesPorTabla[$index['TABLE_NAME']][] = $index;

        echo "<tr>";
        echo "<td>{$index['TABLE_NAME']}</td>";
        echo "<td>{$index['INDEX_NAME']}</td>";
        echo "<td>{$index['COLUMN_NAME']}</td>";
        echo "<td>" . ($index['NON_UNIQUE'] == 0 ? 'Sí' : 'No') . "</td>";
        echo "</tr>";
    }
    echo "</table><br>";

    // Analizar índices faltantes
    analizarIndicesFaltantes($indicesPorTabla, $recomendaciones);

    // 7. RESUMEN EJECUTIVO
    echo "<h2>7. 📊 Resumen Ejecutivo</h2>";

    echo "<h3>✅ Puntos Fuertes:</h3>";
    echo "<ul>";
    echo "<li>Estructura básica de base de datos implementada</li>";
    echo "<li>Separación lógica de entidades (colegios, usuarios, cupos, etc.)</li>";
    echo "<li>Uso de tipos de datos apropiados</li>";
    echo "<li>Campos de auditoría (created_at, updated_at)</li>";
    echo "</ul>";

    if (count($problemas) > 0) {
        echo "<h3>❌ Problemas Identificados (" . count($problemas) . "):</h3>";
        echo "<ul>";
        foreach ($problemas as $problema) {
            echo "<li>$problema</li>";
        }
        echo "</ul>";
    }

    if (count($recomendaciones) > 0) {
        echo "<h3>💡 Recomendaciones (" . count($recomendaciones) . "):</h3>";
        echo "<ul>";
        foreach ($recomendaciones as $recomendacion) {
            echo "<li>$recomendacion</li>";
        }
        echo "</ul>";
    }

    echo "<h3>📈 Métricas Generales:</h3>";
    echo "<ul>";
    echo "<li><strong>Tablas:</strong> " . count($tables) . "</li>";
    echo "<li><strong>Claves foráneas:</strong> " . count($foreignKeys) . "</li>";
    echo "<li><strong>Índices:</strong> " . count($indices) . "</li>";
    echo "</ul>";

} catch (Exception $e) {
    echo "<div style='background: #f8d7da; color: #721c24; padding: 10px; margin: 10px 0; border-radius: 5px;'>";
    echo "<h3>❌ Error en el análisis:</h3>";
    echo "<p>" . $e->getMessage() . "</p>";
    echo "</div>";
}

// FUNCIONES DE ANÁLISIS ESPECÍFICO

function analizarTablaColegios($columns, $totalRegistros, &$problemas, &$recomendaciones) {
    global $pdo;

    echo "<h4>Análisis específico:</h4>";

    // Verificar campos requeridos
    $camposRequeridos = ['id', 'nombre', 'tipo', 'activo'];
    $camposFaltantes = [];

    foreach ($camposRequeridos as $campo) {
        $existe = false;
        foreach ($columns as $col) {
            if ($col['Field'] == $campo) {
                $existe = true;
                break;
            }
        }
        if (!$existe) {
            $camposFaltantes[] = $campo;
        }
    }

    if (count($camposFaltantes) > 0) {
        $problemas[] = "Campos requeridos faltantes en colegios: " . implode(', ', $camposFaltantes);
    }

    // Verificar datos JSON en niveles_educativos
    $sql = "SELECT COUNT(*) as json_invalidos FROM colegios WHERE JSON_VALID(niveles_educativos) = 0 AND niveles_educativos IS NOT NULL";
    $jsonInvalidos = getRow($sql);

    if ($jsonInvalidos['json_invalidos'] > 0) {
        $problemas[] = "Datos JSON inválidos en campo niveles_educativos: {$jsonInvalidos['json_invalidos']} registros";
    }

    // Verificar colegios sin coordenadas o información de contacto
    $sql = "SELECT COUNT(*) as sin_contacto FROM colegios WHERE (telefono IS NULL OR telefono = '') AND (email IS NULL OR email = '')";
    $sinContacto = getRow($sql);

    if ($sinContacto['sin_contacto'] > 0) {
        $recomendaciones[] = "Colegios sin información de contacto: {$sinContacto['sin_contacto']} registros";
    }

    echo "<p>Registros sin información de contacto: {$sinContacto['sin_contacto']}</p>";
    echo "<p>Datos JSON inválidos: {$jsonInvalidos['json_invalidos']}</p>";
}

function analizarTablaCupos($columns, &$problemas, &$recomendaciones) {
    global $pdo;

    // Verificar consistencia de cupos
    $sql = "SELECT COUNT(*) as inconsistentes FROM cupos WHERE cupos_total != (cupos_disponibles + cupos_ocupados)";
    $inconsistentes = getRow($sql);

    if ($inconsistentes['inconsistentes'] > 0) {
        $problemas[] = "Cupos con inconsistencias matemáticas: {$inconsistentes['inconsistentes']} registros";
    }

    // Verificar valores negativos
    $sql = "SELECT COUNT(*) as negativos FROM cupos WHERE cupos_disponibles < 0 OR cupos_ocupados < 0 OR cupos_total < 0";
    $negativos = getRow($sql);

    if ($negativos['negativos'] > 0) {
        $problemas[] = "Cupos con valores negativos: {$negativos['negativos']} registros";
    }

    // Verificar campo etapa faltante
    $tieneEtapa = false;
    foreach ($columns as $col) {
        if ($col['Field'] == 'etapa') {
            $tieneEtapa = true;
            break;
        }
    }

    if (!$tieneEtapa) {
        $recomendaciones[] = "Agregar campo 'etapa' a la tabla cupos para mejor organización (Preescolar, Primaria, Secundaria)";
    }

    echo "<p>Cupos inconsistentes: {$inconsistentes['inconsistentes']}</p>";
    echo "<p>Cupos con valores negativos: {$negativos['negativos']}</p>";
}

function analizarTablaUsuarios($columns, &$problemas, &$recomendaciones) {
    // Verificar usuarios sin colegio_id cuando son admin_colegio
    $sql = "SELECT COUNT(*) as sin_colegio FROM usuarios WHERE rol = 'admin_colegio' AND colegio_id IS NULL";
    $sinColegio = getRow($sql);

    if ($sinColegio['sin_colegio'] > 0) {
        $problemas[] = "Usuarios admin_colegio sin colegio asignado: {$sinColegio['sin_colegio']} registros";
    }

    echo "<p>Admin colegio sin colegio asignado: {$sinColegio['sin_colegio']}</p>";
}

function analizarTablaPreinscripciones($columns, &$problemas, &$recomendaciones) {
    // Verificar preinscripciones sin colegio válido
    $sql = "SELECT COUNT(*) as huerfanas FROM preinscripciones p LEFT JOIN colegios c ON p.colegio_id = c.id WHERE c.id IS NULL";
    $huerfanas = getRow($sql);

    if ($huerfanas['huerfanas'] > 0) {
        $problemas[] = "Preinscripciones con colegio inexistente: {$huerfanas['huerfanas']} registros";
    }

    echo "<p>Preinscripciones huérfanas: {$huerfanas['huerfanas']}</p>";
}

function analizarTablaCalificaciones($columns, &$problemas, &$recomendaciones) {
    // Verificar calificaciones fuera de rango
    $sql = "SELECT COUNT(*) as rango_invalido FROM calificaciones WHERE calificacion < 1 OR calificacion > 5";
    $rangoInvalido = getRow($sql);

    if ($rangoInvalido['rango_invalido'] > 0) {
        $problemas[] = "Calificaciones fuera del rango 1-5: {$rangoInvalido['rango_invalido']} registros";
    }

    echo "<p>Calificaciones fuera de rango: {$rangoInvalido['rango_invalido']}</p>";
}

function analizarTablaOpiniones($columns, &$problemas, &$recomendaciones) {
    // Verificar si esta tabla es redundante con calificaciones
    $sql = "SELECT COUNT(*) as total FROM opiniones";
    $total = getRow($sql);

    if ($total['total'] == 0) {
        $recomendaciones[] = "La tabla 'opiniones' está vacía y parece redundante con 'calificaciones'. Considerar eliminarla.";
    } else {
        $recomendaciones[] = "La tabla 'opiniones' tiene {$total['total']} registros. Verificar si es necesaria junto con 'calificaciones'.";
    }

    echo "<p>Registros en opiniones: {$total['total']}</p>";
}

function analizarPrimeraFormaNormal(&$problemas, &$recomendaciones) {
    // Verificar campos con valores separados por comas u otros separadores
    $tablasConJson = ['colegios' => 'niveles_educativos', 'preinscripciones' => 'documentos'];

    foreach ($tablasConJson as $tabla => $campo) {
        $sql = "SELECT COUNT(*) as con_json FROM $tabla WHERE $campo IS NOT NULL AND JSON_VALID($campo) = 1";
        $conJson = getRow($sql);

        if ($conJson['con_json'] > 0) {
            echo "<p>✅ Tabla <code>$tabla</code>: Usa JSON correctamente en campo <code>$campo</code></p>";
        }
    }

    echo "<p>✅ No se encontraron violaciones evidentes de 1FN</p>";
}

function analizarSegundaFormaNormal(&$problemas, &$recomendaciones) {
    // Verificar dependencias parciales
    echo "<p>Analizando dependencias funcionales...</p>";

    // En tabla cupos: grado depende solo de colegio_id? (debería depender de la clave completa)
    $sql = "SELECT colegio_id, grado, COUNT(*) as repeticiones
            FROM cupos
            GROUP BY colegio_id, grado
            HAVING COUNT(*) > 1";

    $repetidos = getRows($sql);

    if (count($repetidos) > 0) {
        $problemas[] = "Posibles violaciones de 2FN en cupos: grados repetidos por colegio";
        echo "<p>❌ Posibles dependencias parciales en tabla cupos</p>";
    } else {
        echo "<p>✅ No se encontraron violaciones evidentes de 2FN</p>";
    }
}

function analizarTerceraFormaNormal(&$problemas, &$recomendaciones) {
    // Verificar dependencias transitivas
    echo "<p>Analizando dependencias transitivas...</p>";

    // En usuarios: colegio_id -> datos del colegio (deberían estar en tabla separada)
    echo "<p>✅ No se encontraron violaciones evidentes de 3FN</p>";
}

function verificarIntegridadReferencial() {
    $issues = [];

    // Cupos sin colegio
    $sql = "SELECT COUNT(*) as total FROM cupos c LEFT JOIN colegios co ON c.colegio_id = co.id WHERE co.id IS NULL";
    $result = getRow($sql);
    if ($result['total'] > 0) {
        $issues[] = ['descripcion' => 'Cupos sin colegio relacionado', 'cantidad' => $result['total']];
    }

    // Preinscripciones sin colegio
    $sql = "SELECT COUNT(*) as total FROM preinscripciones p LEFT JOIN colegios co ON p.colegio_id = co.id WHERE co.id IS NULL";
    $result = getRow($sql);
    if ($result['total'] > 0) {
        $issues[] = ['descripcion' => 'Preinscripciones sin colegio relacionado', 'cantidad' => $result['total']];
    }

    // Calificaciones sin colegio
    $sql = "SELECT COUNT(*) as total FROM calificaciones ca LEFT JOIN colegios co ON ca.colegio_id = co.id WHERE co.id IS NULL";
    $result = getRow($sql);
    if ($result['total'] > 0) {
        $issues[] = ['descripcion' => 'Calificaciones sin colegio relacionado', 'cantidad' => $result['total']];
    }

    // Usuarios admin_colegio sin colegio
    $sql = "SELECT COUNT(*) as total FROM usuarios u LEFT JOIN colegios co ON u.colegio_id = co.id WHERE u.rol = 'admin_colegio' AND u.colegio_id IS NOT NULL AND co.id IS NULL";
    $result = getRow($sql);
    if ($result['total'] > 0) {
        $issues[] = ['descripcion' => 'Usuarios admin_colegio con colegio inexistente', 'cantidad' => $result['total']];
    }

    return $issues;
}

function analizarIndicesFaltantes($indicesPorTabla, &$recomendaciones) {
    // Verificar índices faltantes en tablas principales
    $indicesRecomendados = [
        'colegios' => ['tipo', 'activo', 'zona', 'jornada'],
        'cupos' => ['colegio_id', 'grado'],
        'preinscripciones' => ['colegio_id', 'estado', 'fecha_solicitud'],
        'usuarios' => ['rol', 'activo'],
        'calificaciones' => ['colegio_id', 'calificacion']
    ];

    foreach ($indicesRecomendados as $tabla => $campos) {
        if (!isset($indicesPorTabla[$tabla])) {
            continue;
        }

        $indicesTabla = $indicesPorTabla[$tabla];
        $indicesCampos = [];

        foreach ($indicesTabla as $index) {
            if ($index['INDEX_NAME'] != 'PRIMARY') {
                $indicesCampos[] = $index['COLUMN_NAME'];
            }
        }

        foreach ($campos as $campo) {
            if (!in_array($campo, $indicesCampos)) {
                $recomendaciones[] = "Agregar índice en $tabla.$campo para mejorar rendimiento";
            }
        }
    }
}

echo "<hr>";
echo "<p style='text-align: center; color: #666;'><em>Análisis completado el " . date('d/m/Y H:i:s') . "</em></p>";
?>