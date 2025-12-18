<?php
require_once 'config/database.php';

echo "<h1>🔍 ANÁLISIS COMPLEMENTARIO DE BASE DE DATOS</h1>";
echo "<h2>Aspectos Avanzados y Problemas Específicos</h2>";
echo "<hr>";

try {
    $pdo = getConnection();

    // 1. VERIFICACIÓN DE CAMPOS ADICIONALES
    echo "<h2>1. 📋 Campos Adicionales en Tablas</h2>";

    $tablasPrincipales = [
        'colegios' => ['id', 'nombre', 'tipo', 'direccion', 'telefono', 'email', 'zona', 'jornada', 'calendario', 'niveles_educativos', 'descripcion', 'imagen', 'destacado', 'activo', 'created_at', 'updated_at'],
        'cupos' => ['id', 'colegio_id', 'grado', 'cupos_disponibles', 'cupos_ocupados', 'cupos_total', 'fecha_actualizacion'],
        'usuarios' => ['id', 'username', 'password', 'email', 'nombre', 'rol', 'colegio_id', 'activo', 'created_at', 'updated_at'],
        'preinscripciones' => ['id', 'nombre_estudiante', 'documento_estudiante', 'colegio_id', 'grado', 'nombre_acudiente', 'telefono_acudiente', 'email_acudiente', 'direccion', 'documentos', 'observaciones', 'estado', 'fecha_solicitud', 'fecha_revision', 'admin_revisor_id'],
        'calificaciones' => ['id', 'colegio_id', 'nombre_usuario', 'calificacion', 'comentario', 'fecha_calificacion'],
        'opiniones' => ['id', 'colegio_id', 'usuario_id', 'calificacion', 'comentario', 'fecha']
    ];

    foreach ($tablasPrincipales as $tabla => $camposBase) {
        $sql = "SELECT COLUMN_NAME
                FROM INFORMATION_SCHEMA.COLUMNS
                WHERE TABLE_NAME = ? AND TABLE_SCHEMA = DATABASE()
                ORDER BY ORDINAL_POSITION";

        $camposActuales = getRows($sql, [$tabla]);
        $camposActualesNombres = array_column($camposActuales, 'COLUMN_NAME');

        $camposAdicionales = array_diff($camposActualesNombres, $camposBase);

        if (count($camposAdicionales) > 0) {
            echo "<h3>Tabla: <code>$tabla</code></h3>";
            echo "<p><strong>Campos adicionales encontrados:</strong></p>";
            echo "<ul>";
            foreach ($camposAdicionales as $campo) {
                echo "<li><code>$campo</code></li>";
            }
            echo "</ul>";

            // Mostrar detalles de estos campos
            echo "<p><strong>Detalles de campos adicionales:</strong></p>";
            echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
            echo "<tr style='background: #f8f9fa;'><th>Campo</th><th>Tipo</th><th>Null</th><th>Default</th></tr>";

            foreach ($camposAdicionales as $campo) {
                $sql = "SELECT DATA_TYPE, IS_NULLABLE, COLUMN_DEFAULT
                        FROM INFORMATION_SCHEMA.COLUMNS
                        WHERE TABLE_NAME = ? AND COLUMN_NAME = ? AND TABLE_SCHEMA = DATABASE()";

                $detalle = getRow($sql, [$tabla, $campo]);
                echo "<tr>";
                echo "<td><code>$campo</code></td>";
                echo "<td>{$detalle['DATA_TYPE']}</td>";
                echo "<td>{$detalle['IS_NULLABLE']}</td>";
                echo "<td>" . ($detalle['COLUMN_DEFAULT'] ?? 'NULL') . "</td>";
                echo "</tr>";
            }
            echo "</table><br>";
        }
    }

    // 2. ANÁLISIS DE REDUNDANCIA
    echo "<h2>2. 🔄 Análisis de Redundancia y Duplicación</h2>";

    // Verificar tablas con funcionalidad similar
    echo "<h3>Tablas con posible funcionalidad duplicada:</h3>";

    // calificaciones vs opiniones
    $sql = "SELECT COUNT(*) as calificaciones FROM calificaciones";
    $calificaciones = getRow($sql);

    $sql = "SELECT COUNT(*) as opiniones FROM opiniones";
    $opiniones = getRow($sql);

    echo "<h4>Calificaciones vs Opiniones:</h4>";
    echo "<ul>";
    echo "<li>Tabla <code>calificaciones</code>: {$calificaciones['calificaciones']} registros</li>";
    echo "<li>Tabla <code>opiniones</code>: {$opiniones['opiniones']} registros</li>";
    echo "</ul>";

    if ($calificaciones['calificaciones'] > 0 && $opiniones['opiniones'] == 0) {
        echo "<div style='background: #fff3cd; color: #856404; padding: 10px; margin: 10px 0; border-radius: 5px;'>";
        echo "⚠️ La tabla <code>opiniones</code> está vacía mientras <code>calificaciones</code> tiene datos. Posible redundancia.";
        echo "</div>";
    }

    // 3. ANÁLISIS DE CONGRUENCIA DE DATOS
    echo "<h2>3. ⚖️ Análisis de Congruencia de Datos</h2>";

    // Verificar que los grados en cupos correspondan con los niveles educativos de los colegios
    echo "<h3>Congruencia grados-cupos vs niveles educativos:</h3>";

    $sql = "SELECT
        c.nombre as colegio,
        c.niveles_educativos,
        COUNT(cu.id) as total_cupos,
        GROUP_CONCAT(DISTINCT cu.grado ORDER BY cu.grado) as grados_cupos
    FROM colegios c
    LEFT JOIN cupos cu ON c.id = cu.colegio_id
    WHERE c.activo = 1
    GROUP BY c.id, c.nombre, c.niveles_educativos
    ORDER BY c.nombre";

    $congruencia = getRows($sql);

    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr style='background: #f8f9fa;'><th>Colegio</th><th>Niveles Educativos</th><th>Cupos</th><th>Grados en Cupos</th><th>Estado</th></tr>";

    foreach ($congruencia as $item) {
        $estado = '✅ OK';
        $niveles = json_decode($item['niveles_educativos'], true);

        if ($item['total_cupos'] == 0) {
            $estado = '❌ Sin cupos';
        } elseif (!$niveles) {
            $estado = '⚠️ Niveles no definidos';
        }

        echo "<tr>";
        echo "<td>{$item['colegio']}</td>";
        echo "<td>" . ($item['niveles_educativos'] ?? 'No definido') . "</td>";
        echo "<td>{$item['total_cupos']}</td>";
        echo "<td>{$item['grados_cupos']}</td>";
        echo "<td>$estado</td>";
        echo "</tr>";
    }
    echo "</table><br>";

    // 4. ANÁLISIS DE RESTRICCIONES Y REGLAS DE NEGOCIO
    echo "<h2>4. 📏 Análisis de Restricciones y Reglas de Negocio</h2>";

    $restricciones = [];

    // Verificar restricciones de integridad
    $sql = "SELECT CONSTRAINT_NAME, TABLE_NAME, CONSTRAINT_TYPE
            FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS
            WHERE TABLE_SCHEMA = DATABASE()
            AND CONSTRAINT_TYPE IN ('PRIMARY KEY', 'FOREIGN KEY', 'UNIQUE')
            ORDER BY TABLE_NAME, CONSTRAINT_TYPE";

    $constraints = getRows($sql);

    echo "<h3>Restricciones de integridad:</h3>";
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr style='background: #f8f9fa;'><th>Tabla</th><th>Restricción</th><th>Tipo</th></tr>";

    foreach ($constraints as $constraint) {
        echo "<tr>";
        echo "<td>{$constraint['TABLE_NAME']}</td>";
        echo "<td>{$constraint['CONSTRAINT_NAME']}</td>";
        echo "<td>{$constraint['CONSTRAINT_TYPE']}</td>";
        echo "</tr>";
    }
    echo "</table><br>";

    // 5. ANÁLISIS DE RENDIMIENTO
    echo "<h2>5. ⚡ Análisis de Rendimiento</h2>";

    // Verificar tablas sin índices en campos frecuentemente consultados
    $indicesFaltantes = [
        'colegios.activo' => 'Filtrado de colegios activos',
        'colegios.tipo' => 'Filtrado por tipo de colegio',
        'colegios.zona' => 'Filtrado por zona geográfica',
        'cupos.colegio_id' => 'Relación cupos-colegios',
        'preinscripciones.estado' => 'Filtrado por estado de preinscripción',
        'preinscripciones.fecha_solicitud' => 'Ordenamiento por fecha',
        'usuarios.rol' => 'Filtrado por roles de usuario',
        'calificaciones.colegio_id' => 'Relación calificaciones-colegios'
    ];

    echo "<h3>Posibles índices faltantes:</h3>";
    echo "<ul>";

    foreach ($indicesFaltantes as $indice => $razon) {
        list($tabla, $campo) = explode('.', $indice);

        $sql = "SELECT COUNT(*) as existe
                FROM INFORMATION_SCHEMA.STATISTICS
                WHERE TABLE_SCHEMA = DATABASE()
                AND TABLE_NAME = ?
                AND COLUMN_NAME = ?
                AND INDEX_NAME != 'PRIMARY'";

        $existe = getRow($sql, [$tabla, $campo]);

        if ($existe['existe'] == 0) {
            echo "<li>❌ Índice faltante: <code>$indice</code> - $razon</li>";
        } else {
            echo "<li>✅ Índice existe: <code>$indice</code></li>";
        }
    }
    echo "</ul><br>";

    // 6. ANÁLISIS DE DATOS ORPHANS Y RELACIONES ROTAS
    echo "<h2>6. 🕸️ Análisis de Datos Huérfanos</h2>";

    $orphans = [];

    // Cupos sin colegio
    $sql = "SELECT COUNT(*) as total FROM cupos c LEFT JOIN colegios co ON c.colegio_id = co.id WHERE co.id IS NULL";
    $result = getRow($sql);
    if ($result['total'] > 0) {
        $orphans[] = "Cupos sin colegio: {$result['total']}";
    }

    // Preinscripciones sin colegio
    $sql = "SELECT COUNT(*) as total FROM preinscripciones p LEFT JOIN colegios co ON p.colegio_id = co.id WHERE co.id IS NULL";
    $result = getRow($sql);
    if ($result['total'] > 0) {
        $orphans[] = "Preinscripciones sin colegio: {$result['total']}";
    }

    // Calificaciones sin colegio
    $sql = "SELECT COUNT(*) as total FROM calificaciones ca LEFT JOIN colegios co ON ca.colegio_id = co.id WHERE co.id IS NULL";
    $result = getRow($sql);
    if ($result['total'] > 0) {
        $orphans[] = "Calificaciones sin colegio: {$result['total']}";
    }

    // Usuarios admin_colegio sin colegio asignado
    $sql = "SELECT COUNT(*) as total FROM usuarios WHERE rol = 'admin_colegio' AND colegio_id IS NULL";
    $result = getRow($sql);
    if ($result['total'] > 0) {
        $orphans[] = "Admin colegio sin colegio asignado: {$result['total']}";
    }

    if (count($orphans) > 0) {
        echo "<div style='background: #f8d7da; color: #721c24; padding: 10px; margin: 10px 0; border-radius: 5px;'>";
        echo "<h3>❌ Datos huérfanos encontrados:</h3>";
        echo "<ul>";
        foreach ($orphans as $orphan) {
            echo "<li>$orphan</li>";
        }
        echo "</ul>";
        echo "</div>";
    } else {
        echo "<div style='background: #d4edda; color: #155724; padding: 10px; margin: 10px 0; border-radius: 5px;'>";
        echo "✅ No se encontraron datos huérfanos";
        echo "</div>";
    }

    // 7. SUGERENCIAS DE MEJORA
    echo "<h2>7. 💡 Sugerencias de Mejora</h2>";

    $sugerencias = [
        "Implementar triggers para mantener la integridad referencial automática",
        "Agregar campo 'etapa' a la tabla cupos para mejor organización (Preescolar, Primaria, Secundaria)",
        "Considerar particionamiento de tablas grandes por fecha (preinscripciones, calificaciones)",
        "Implementar auditoría de cambios en tablas críticas (usuarios, cupos)",
        "Agregar constraints CHECK para validar rangos de datos (calificaciones 1-5, cupos >= 0)",
        "Optimizar consultas frecuentes creando vistas materializadas",
        "Implementar compresión de datos para tablas históricas",
        "Agregar índices compuestos para consultas complejas",
        "Considerar normalización adicional separando datos de contacto en tabla aparte",
        "Implementar soft delete en lugar de eliminación física para auditoría"
    ];

    echo "<ul>";
    foreach ($sugerencias as $sugerencia) {
        echo "<li>$sugerencia</li>";
    }
    echo "</ul>";

} catch (Exception $e) {
    echo "<div style='background: #f8d7da; color: #721c24; padding: 10px; margin: 10px 0; border-radius: 5px;'>";
    echo "<h3>❌ Error en el análisis complementario:</h3>";
    echo "<p>" . $e->getMessage() . "</p>";
    echo "</div>";
}

echo "<hr>";
echo "<p style='text-align: center; color: #666;'><em>Análisis complementario completado el " . date('d/m/Y H:i:s') . "</em></p>";
?>