<?php
/**
 * MONITOR DE SALUD DEL SISTEMA
 * Ejecuta pruebas periódicas para verificar el estado del sistema
 */

require_once 'config/database.php';
require_once 'includes/sistema_logs.php';

class MonitorSaludSistema {

    private $pdo;
    private $resultados = [];

    public function __construct() {
        $this->pdo = getConnection();
    }

    /**
     * Ejecutar todas las verificaciones de salud
     */
    public function verificarSaludCompleta() {
        echo "🏥 MONITOR DE SALUD DEL SISTEMA\n";
        echo "Fecha: " . date('d/m/Y H:i:s') . "\n";
        echo str_repeat("=", 50) . "\n\n";

        $this->verificarBaseDatos();
        $this->verificarUsuarios();
        $this->verificarRendimiento();
        $this->verificarLogs();
        $this->generarReporteSalud();

        logSistema('MONITOR_SALUD', 'Verificación de salud del sistema completada');
    }

    private function verificarBaseDatos() {
        echo "🗄️ VERIFICANDO BASE DE DATOS...\n";

        // Conexión
        $this->check("Conexión a BD", function() {
            return $this->pdo !== null;
        });

        // Tablas críticas
        $tablasCriticas = ['usuarios', 'colegios', 'agendamientos', 'preinscripciones'];
        foreach ($tablasCriticas as $tabla) {
            $this->check("Tabla $tabla existe", function() use ($tabla) {
                $result = $this->pdo->query("SHOW TABLES LIKE '$tabla'");
                return $result->rowCount() > 0;
            });
        }

        // Integridad referencial
        $this->check("No hay datos huérfanos", function() {
            $checks = [
                "SELECT COUNT(*) FROM agendamientos a LEFT JOIN colegios c ON a.colegio_id = c.id WHERE c.id IS NULL",
                "SELECT COUNT(*) FROM preinscripciones p LEFT JOIN colegios c ON p.colegio_id = c.id WHERE c.id IS NULL"
            ];

            foreach ($checks as $sql) {
                $stmt = $this->pdo->prepare($sql);
                $stmt->execute();
                if ($stmt->fetchColumn() > 0) return false;
            }
            return true;
        });

        echo "\n";
    }

    private function verificarUsuarios() {
        echo "👥 VERIFICANDO USUARIOS...\n";

        // Usuarios activos
        $this->check("Usuarios con datos completos", function() {
            $sql = "SELECT COUNT(*) FROM usuarios WHERE activo = 1 AND (nombre IS NULL OR email IS NULL)";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute();
            return $stmt->fetchColumn() == 0;
        });

        // Usuarios con datos de prueba
        $this->check("Usuarios tienen datos de prueba", function() {
            $sql = "SELECT COUNT(*) FROM usuarios u
                    LEFT JOIN agendamientos a ON u.id = a.usuario_id
                    LEFT JOIN preinscripciones p ON u.id = p.usuario_id
                    WHERE u.activo = 1 AND a.id IS NULL AND p.id IS NULL";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute();
            return $stmt->fetchColumn() == 0;
        });

        echo "\n";
    }

    private function verificarRendimiento() {
        echo "⚡ VERIFICANDO RENDIMIENTO...\n";

        // Consulta crítica de rendimiento
        $start = microtime(true);
        $sql = "SELECT COUNT(*) FROM usuarios WHERE activo = 1";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();
        $stmt->fetchColumn();
        $tiempo = microtime(true) - $start;

        $this->check("Consultas rápidas (< 10ms)", function() use ($tiempo) {
            return $tiempo < 0.01;
        });

        echo "\n";
    }

    private function verificarLogs() {
        echo "📝 VERIFICANDO SISTEMA DE LOGS...\n";

        $this->check("Sistema de logs operativo", function() {
            return file_exists('logs/auditoria.log') && is_writable('logs/auditoria.log');
        });

        $this->check("Logs de errores disponibles", function() {
            return file_exists('logs/errores.log');
        });

        echo "\n";
    }

    private function generarReporteSalud() {
        $total = count($this->resultados);
        $exitosos = count(array_filter($this->resultados, function($r) { return $r['estado']; }));
        $porcentaje = $total > 0 ? round(($exitosos / $total) * 100, 1) : 0;

        echo "📊 REPORTE DE SALUD DEL SISTEMA\n";
        echo str_repeat("=", 40) . "\n";
        echo "✅ Pruebas exitosas: $exitosos/$total ($porcentaje%)\n";

        if ($porcentaje >= 95) {
            echo "🏆 ESTADO: EXCELENTE\n";
        } elseif ($porcentaje >= 85) {
            echo "✅ ESTADO: BUENO\n";
        } elseif ($porcentaje >= 70) {
            echo "⚠️ ESTADO: REQUIERE ATENCIÓN\n";
        } else {
            echo "❌ ESTADO: CRÍTICO\n";
        }

        // Mostrar detalles de fallos
        $fallos = array_filter($this->resultados, function($r) { return !$r['estado']; });
        if (count($fallos) > 0) {
            echo "\n❌ PROBLEMAS IDENTIFICADOS:\n";
            foreach ($fallos as $fallo) {
                echo "   • {$fallo['descripcion']}\n";
                logError('MONITOR_FALLA', $fallo['descripcion']);
            }
        }

        echo "\n💾 ESTADÍSTICAS ACTUALES:\n";
        $stats = $this->obtenerEstadisticas();
        foreach ($stats as $stat) {
            echo "   • $stat\n";
        }

        echo "\n📅 PRÓXIMA VERIFICACIÓN: " . date('d/m/Y H:i:s', strtotime('+1 hour')) . "\n";
    }

    private function obtenerEstadisticas() {
        $stats = [];

        // Contar usuarios
        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM usuarios WHERE activo = 1");
        $stmt->execute();
        $stats[] = "Usuarios activos: " . $stmt->fetchColumn();

        // Contar registros
        $tablas = ['colegios' => 'Colegios', 'agendamientos' => 'Agendamientos', 'preinscripciones' => 'Preinscripciones'];
        foreach ($tablas as $tabla => $nombre) {
            $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM $tabla");
            $stmt->execute();
            $stats[] = "$nombre: " . $stmt->fetchColumn();
        }

        return $stats;
    }

    private function check($descripcion, $funcion) {
        try {
            $resultado = $funcion();
            $this->resultados[] = ['descripcion' => $descripcion, 'estado' => $resultado];

            if ($resultado) {
                echo "✅ $descripcion\n";
            } else {
                echo "❌ $descripcion\n";
            }
        } catch (Exception $e) {
            $this->resultados[] = ['descripcion' => $descripcion, 'estado' => false];
            echo "❌ $descripcion (ERROR: {$e->getMessage()})\n";
            logError('MONITOR_ERROR', "$descripcion: {$e->getMessage()}");
        }
    }
}

// EJECUTAR MONITOR DE SALUD
$monitor = new MonitorSaludSistema();
$monitor->verificarSaludCompleta();
?>