<?php
/**
 * SISTEMA DE LOGS DE AUDITORÍA
 * Registra todas las acciones importantes del sistema
 */

class SistemaLogs {

    private static $logFile = 'logs/auditoria.log';
    private static $errorLogFile = 'logs/errores.log';
    private static $securityLogFile = 'logs/seguridad.log';

    /**
     * Inicializar directorio de logs
     */
    public static function inicializar() {
        $logDir = dirname(self::$logFile);
        if (!is_dir($logDir)) {
            mkdir($logDir, 0755, true);
        }

        // Crear archivos de log si no existen
        $archivos = [self::$logFile, self::$errorLogFile, self::$securityLogFile];
        foreach ($archivos as $archivo) {
            if (!file_exists($archivo)) {
                file_put_contents($archivo, "=== LOG INICIADO - " . date('Y-m-d H:i:s') . " ===\n");
            }
        }
    }

    /**
     * Registrar acción general
     */
    public static function log($accion, $detalles = '', $usuario_id = null, $ip = null) {
        self::inicializar();

        $entrada = self::formatearEntrada('INFO', $accion, $detalles, $usuario_id, $ip);
        file_put_contents(self::$logFile, $entrada, FILE_APPEND | LOCK_EX);
    }

    /**
     * Registrar error
     */
    public static function error($error, $detalles = '', $usuario_id = null, $ip = null) {
        self::inicializar();

        $entrada = self::formatearEntrada('ERROR', $error, $detalles, $usuario_id, $ip);
        file_put_contents(self::$errorLogFile, $entrada, FILE_APPEND | LOCK_EX);

        // También registrar en log general
        file_put_contents(self::$logFile, $entrada, FILE_APPEND | LOCK_EX);
    }

    /**
     * Registrar evento de seguridad
     */
    public static function seguridad($evento, $detalles = '', $usuario_id = null, $ip = null) {
        self::inicializar();

        $entrada = self::formatearEntrada('SECURITY', $evento, $detalles, $usuario_id, $ip);
        file_put_contents(self::$securityLogFile, $entrada, FILE_APPEND | LOCK_EX);
        file_put_contents(self::$logFile, $entrada, FILE_APPEND | LOCK_EX);
    }

    /**
     * Registrar login
     */
    public static function logLogin($usuario_id, $email, $exitoso = true, $ip = null) {
        $accion = $exitoso ? 'LOGIN_EXITOSO' : 'LOGIN_FALLIDO';
        $detalles = "Email: $email";
        self::seguridad($accion, $detalles, $usuario_id, $ip);
    }

    /**
     * Registrar logout
     */
    public static function logLogout($usuario_id, $ip = null) {
        self::log('LOGOUT', '', $usuario_id, $ip);
    }

    /**
     * Registrar creación de registro
     */
    public static function logCreacion($tabla, $registro_id, $usuario_id = null, $ip = null) {
        $detalles = "Tabla: $tabla, ID: $registro_id";
        self::log('CREACION', $detalles, $usuario_id, $ip);
    }

    /**
     * Registrar actualización de registro
     */
    public static function logActualizacion($tabla, $registro_id, $cambios = '', $usuario_id = null, $ip = null) {
        $detalles = "Tabla: $tabla, ID: $registro_id";
        if ($cambios) {
            $detalles .= ", Cambios: $cambios";
        }
        self::log('ACTUALIZACION', $detalles, $usuario_id, $ip);
    }

    /**
     * Registrar eliminación de registro
     */
    public static function logEliminacion($tabla, $registro_id, $usuario_id = null, $ip = null) {
        $detalles = "Tabla: $tabla, ID: $registro_id";
        self::seguridad('ELIMINACION', $detalles, $usuario_id, $ip);
    }

    /**
     * Registrar intento de acceso no autorizado
     */
    public static function logAccesoNoAutorizado($recurso, $usuario_id = null, $ip = null) {
        $detalles = "Recurso: $recurso";
        self::seguridad('ACCESO_NO_AUTORIZADO', $detalles, $usuario_id, $ip);
    }

    /**
     * Obtener logs recientes
     */
    public static function obtenerLogsRecientes($tipo = 'general', $limite = 100) {
        self::inicializar();

        $archivo = match($tipo) {
            'errores' => self::$errorLogFile,
            'seguridad' => self::$securityLogFile,
            default => self::$logFile
        };

        if (!file_exists($archivo)) {
            return [];
        }

        $logs = file($archivo);
        $logs = array_reverse($logs); // Más recientes primero
        return array_slice($logs, 0, $limite);
    }

    /**
     * Limpiar logs antiguos (más de 30 días)
     */
    public static function limpiarLogsAntiguos() {
        self::inicializar();

        $archivos = [self::$logFile, self::$errorLogFile, self::$securityLogFile];

        foreach ($archivos as $archivo) {
            if (file_exists($archivo)) {
                $contenido = file_get_contents($archivo);
                $lineas = explode("\n", $contenido);
                $lineasFiltradas = [];

                foreach ($lineas as $linea) {
                    if (empty(trim($linea))) continue;

                    // Extraer fecha de la línea
                    if (preg_match('/(\d{4}-\d{2}-\d{2})/', $linea, $matches)) {
                        $fechaLog = strtotime($matches[1]);
                        $fechaLimite = strtotime('-30 days');

                        if ($fechaLog >= $fechaLimite) {
                            $lineasFiltradas[] = $linea;
                        }
                    } else {
                        $lineasFiltradas[] = $linea;
                    }
                }

                file_put_contents($archivo, implode("\n", $lineasFiltradas) . "\n");
            }
        }

        self::log('LIMPIEZA_LOGS', 'Logs antiguos eliminados');
    }

    /**
     * Formatear entrada de log
     */
    private static function formatearEntrada($nivel, $accion, $detalles, $usuario_id, $ip) {
        $fecha = date('Y-m-d H:i:s');
        $usuario = $usuario_id ?: 'SYSTEM';
        $ipAddress = $ip ?: ($_SERVER['REMOTE_ADDR'] ?? 'UNKNOWN');

        $entrada = "[$fecha] [$nivel] [$usuario] [$ipAddress] $accion";
        if ($detalles) {
            $entrada .= " - $detalles";
        }
        $entrada .= "\n";

        return $entrada;
    }
}

// FUNCIONES DE CONVENIENCIA PARA USAR EN EL CÓDIGO
function logSistema($accion, $detalles = '', $usuario_id = null) {
    SistemaLogs::log($accion, $detalles, $usuario_id);
}

function logError($error, $detalles = '', $usuario_id = null) {
    SistemaLogs::error($error, $detalles, $usuario_id);
}

function logSeguridad($evento, $detalles = '', $usuario_id = null) {
    SistemaLogs::seguridad($evento, $detalles, $usuario_id);
}

// INICIALIZAR SISTEMA DE LOGS
SistemaLogs::inicializar();
?>