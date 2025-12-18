<?php
/**
 * SISTEMA DE OPTIMIZACIÓN DE BASE DE DATOS
 * Crea índices faltantes y optimiza rendimiento
 */

require_once 'config/database.php';
require_once 'includes/sistema_logs.php';

class OptimizadorBD {

    private $pdo;

    public function __construct() {
        $this->pdo = getConnection();
    }

    /**
     * Ejecutar todas las optimizaciones
     */
    public function ejecutarOptimizaciones() {
        echo "🔧 INICIANDO OPTIMIZACIONES DE BASE DE DATOS\n";
        echo str_repeat("=", 50) . "\n";

        $this->crearIndicesFaltantes();
        $this->optimizarTablas();
        $this->verificarRendimiento();

        echo "\n✅ Optimizaciones completadas\n";
        logSistema('OPTIMIZACION_BD', 'Optimizaciones de BD completadas');
    }

    /**
     * Crear índices faltantes identificados en el análisis
     */
    private function crearIndicesFaltantes() {
        echo "📊 Creando índices faltantes...\n";

        $indices = [
            [
                'tabla' => 'cupos',
                'columna' => 'grado',
                'nombre' => 'idx_cupos_grado'
            ],
            [
                'tabla' => 'agendamientos',
                'columna' => 'fecha_visita',
                'nombre' => 'idx_agendamientos_fecha_visita'
            ],
            [
                'tabla' => 'preinscripciones',
                'columna' => 'estado',
                'nombre' => 'idx_preinscripciones_estado'
            ],
            [
                'tabla' => 'colegios',
                'columna' => 'tipo',
                'nombre' => 'idx_colegios_tipo'
            ],
            [
                'tabla' => 'colegios',
                'columna' => 'activo',
                'nombre' => 'idx_colegios_activo'
            ]
        ];

        foreach ($indices as $indice) {
            try {
                // Verificar si el índice ya existe
                $sql = "SHOW INDEX FROM {$indice['tabla']} WHERE Column_name = '{$indice['columna']}'";
                $result = $this->pdo->query($sql);

                if ($result->rowCount() == 0) {
                    // Crear el índice
                    $sql = "CREATE INDEX {$indice['nombre']} ON {$indice['tabla']} ({$indice['columna']})";
                    $this->pdo->exec($sql);

                    echo "✅ Índice creado: {$indice['nombre']}\n";
                    logSistema('INDICE_CREADO', "Tabla: {$indice['tabla']}, Índice: {$indice['nombre']}");
                } else {
                    echo "ℹ️ Índice ya existe: {$indice['nombre']}\n";
                }
            } catch (Exception $e) {
                echo "❌ Error creando índice {$indice['nombre']}: {$e->getMessage()}\n";
                logError('ERROR_CREAR_INDICE', "Índice: {$indice['nombre']}, Error: {$e->getMessage()}");
            }
        }
    }

    /**
     * Optimizar tablas (ANALYZE TABLE)
     */
    private function optimizarTablas() {
        echo "\n🔍 Analizando y optimizando tablas...\n";

        $tablas = ['usuarios', 'colegios', 'agendamientos', 'preinscripciones', 'cupos'];

        foreach ($tablas as $tabla) {
            try {
                // ANALYZE TABLE para actualizar estadísticas
                $sql = "ANALYZE TABLE $tabla";
                $stmt = $this->pdo->prepare($sql);
                $stmt->execute();

                echo "✅ Tabla optimizada: $tabla\n";
            } catch (Exception $e) {
                echo "❌ Error optimizando tabla $tabla: {$e->getMessage()}\n";
                logError('ERROR_OPTIMIZAR_TABLA', "Tabla: $tabla, Error: {$e->getMessage()}");
            }
        }
    }

    /**
     * Verificar mejoras de rendimiento
     */
    private function verificarRendimiento() {
        echo "\n⚡ Verificando mejoras de rendimiento...\n";

        // Medir tiempo de consultas críticas antes y después
        $consultas = [
            'usuarios_activos' => "SELECT COUNT(*) as total FROM usuarios WHERE activo = 1",
            'agendamientos_recientes' => "SELECT COUNT(*) as total FROM agendamientos WHERE fecha_visita >= DATE_SUB(NOW(), INTERVAL 30 DAY)",
            'cupos_por_grado' => "SELECT grado, COUNT(*) as total FROM cupos GROUP BY grado",
            'preinscripciones_pendientes' => "SELECT COUNT(*) as total FROM preinscripciones WHERE estado = 'pendiente'"
        ];

        foreach ($consultas as $nombre => $sql) {
            $start = microtime(true);
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute();
            $result = $stmt->fetch();
            $tiempo = microtime(true) - $start;

            $tiempoFormateado = number_format($tiempo * 1000, 2);
            echo "✅ $nombre: {$tiempoFormateado}ms\n";

            if ($tiempo > 0.1) {
                logSistema('CONSULTA_LENTA', "Consulta: $nombre, Tiempo: {$tiempoFormateado}ms");
            }
        }
    }

    /**
     * Crear índices compuestos útiles
     */
    public function crearIndicesCompuestos() {
        echo "\n🔗 Creando índices compuestos...\n";

        $indicesCompuestos = [
            [
                'nombre' => 'idx_agendamientos_usuario_fecha',
                'tabla' => 'agendamientos',
                'columnas' => ['usuario_id', 'fecha']
            ],
            [
                'nombre' => 'idx_preinscripciones_colegio_estado',
                'tabla' => 'preinscripciones',
                'columnas' => ['colegio_id', 'estado']
            ],
            [
                'nombre' => 'idx_cupos_colegio_grado',
                'tabla' => 'cupos',
                'columnas' => ['colegio_id', 'grado']
            ]
        ];

        foreach ($indicesCompuestos as $indice) {
            try {
                $columnasStr = implode(',', $indice['columnas']);
                $sql = "CREATE INDEX {$indice['nombre']} ON {$indice['tabla']} ($columnasStr)";
                $this->pdo->exec($sql);

                echo "✅ Índice compuesto creado: {$indice['nombre']}\n";
                logSistema('INDICE_COMPUESTO_CREADO', "Tabla: {$indice['tabla']}, Índice: {$indice['nombre']}");
            } catch (Exception $e) {
                echo "❌ Error creando índice compuesto {$indice['nombre']}: {$e->getMessage()}\n";
                logError('ERROR_CREAR_INDICE_COMPUESTO', "Índice: {$indice['nombre']}, Error: {$e->getMessage()}");
            }
        }
    }

    /**
     * Generar reporte de optimización
     */
    public function generarReporte() {
        echo "\n📊 REPORTE DE OPTIMIZACIÓN DE BD\n";
        echo str_repeat("=", 40) . "\n";

        // Estadísticas generales
        $sql = "SELECT
            table_name,
            table_rows,
            data_length,
            index_length
        FROM information_schema.tables
        WHERE table_schema = DATABASE()
        AND table_name IN ('usuarios', 'colegios', 'agendamientos', 'preinscripciones', 'cupos')
        ORDER BY data_length DESC";

        $estadisticas = getRows($sql);

        echo "📏 ESTADÍSTICAS DE TABLAS:\n";
        foreach ($estadisticas as $stat) {
            $totalSize = $stat['data_length'] + $stat['index_length'];
            $sizeMB = number_format($totalSize / 1024 / 1024, 2);
            echo "  {$stat['table_name']}: {$stat['table_rows']} filas, {$sizeMB} MB\n";
        }

        // Índices existentes
        echo "\n📊 ÍNDICES EXISTENTES:\n";
        $sql = "SELECT
            TABLE_NAME,
            INDEX_NAME,
            COLUMN_NAME,
            NON_UNIQUE
        FROM information_schema.statistics
        WHERE table_schema = DATABASE()
        AND table_name IN ('usuarios', 'colegios', 'agendamientos', 'preinscripciones', 'cupos')
        ORDER BY TABLE_NAME, SEQ_IN_INDEX";

        $indices = getRows($sql);

        $indicesPorTabla = [];
        foreach ($indices as $indice) {
            if (!isset($indicesPorTabla[$indice['TABLE_NAME']])) {
                $indicesPorTabla[$indice['TABLE_NAME']] = [];
            }
            $indicesPorTabla[$indice['TABLE_NAME']][] = $indice;
        }

        foreach ($indicesPorTabla as $tabla => $indicesTabla) {
            echo "  $tabla:\n";
            foreach ($indicesTabla as $indice) {
                $tipo = $indice['NON_UNIQUE'] == 0 ? 'UNIQUE' : 'INDEX';
                echo "    • {$indice['INDEX_NAME']} ($tipo) - {$indice['COLUMN_NAME']}\n";
            }
        }
    }
}

// EJECUTAR OPTIMIZACIONES
$optimizador = new OptimizadorBD();
$optimizador->ejecutarOptimizaciones();
$optimizador->crearIndicesCompuestos();
$optimizador->generarReporte();
?>