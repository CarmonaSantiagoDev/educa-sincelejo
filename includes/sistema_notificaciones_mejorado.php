<?php
/**
 * SISTEMA DE NOTIFICACIONES MEJORADO
 * Incluye sistema de notificaciones leídas y control de cantidad de datos
 */

// Usar rutas absolutas basadas en este directorio para evitar problemas
// cuando el archivo se incluye desde diferentes puntos (API, diagnósticos, etc.).
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/sistema_logs.php';

class SistemaNotificacionesMejorado {

    private $pdo;

    public function __construct() {
        $this->pdo = getConnection();
        $this->crearTablaNotificacionesLeidas();
    }

    /**
     * Crear tabla para rastrear notificaciones leídas
     */
    private function crearTablaNotificacionesLeidas() {
        $sql = "CREATE TABLE IF NOT EXISTS notificaciones_leidas (
            id INT PRIMARY KEY AUTO_INCREMENT,
            usuario_id INT NOT NULL,
            tipo_notificacion ENUM('agendamiento', 'preinscripcion') NOT NULL,
            registro_id INT NOT NULL,
            fecha_leida TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_usuario_tipo_registro (usuario_id, tipo_notificacion, registro_id),
            INDEX idx_usuario_fecha (usuario_id, fecha_leida)
        )";

        try {
            $this->pdo->exec($sql);
            logSistema('TABLA_CREADA', 'Tabla notificaciones_leidas creada exitosamente');
        } catch (Exception $e) {
            logError('ERROR_CREAR_TABLA', 'Error creando tabla notificaciones_leidas: ' . $e->getMessage());
        }
    }

    /**
     * Marcar notificación como leída
     */
    public function marcarComoLeida($usuario_id, $tipo, $registro_id) {
        $sql = "INSERT IGNORE INTO notificaciones_leidas (usuario_id, tipo_notificacion, registro_id)
                VALUES (?, ?, ?)";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$usuario_id, $tipo, $registro_id]);

        logSistema('NOTIFICACION_LEIDA', "Usuario $usuario_id marcó como leída notificación $tipo:$registro_id");
    }

    /**
     * Verificar si una notificación ya fue leída
     */
    public function esNotificacionLeida($usuario_id, $tipo, $registro_id) {
        $sql = "SELECT id FROM notificaciones_leidas
                WHERE usuario_id = ? AND tipo_notificacion = ? AND registro_id = ?";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$usuario_id, $tipo, $registro_id]);

        return $stmt->rowCount() > 0;
    }

    /**
     * Obtener notificaciones con estado de lectura
     */
    public function obtenerNotificacionesUsuario($usuario_id, $email, $dias = 30) {
        $notificaciones = [];

        // Obtener agendamientos con estado de lectura
        // Importante:
        // - Los registros modernos deben estar vinculados por usuario_id.
        // - Solo se usa el email como respaldo cuando el registro NO tiene usuario_id (datos antiguos).
        $sqlAgendamientos = "SELECT a.*,
                       c.nombre as colegio_nombre,
                       TIMESTAMPDIFF(MINUTE, a.fecha_revision, NOW()) as minutos_desde_revision,
                       CASE WHEN nl.id IS NOT NULL THEN 1 ELSE 0 END as leido
                FROM agendamientos a
                JOIN colegios c ON a.colegio_id = c.id
                LEFT JOIN notificaciones_leidas nl ON nl.usuario_id = a.usuario_id
                    AND nl.tipo_notificacion = 'agendamiento' AND nl.registro_id = a.id
                WHERE (
                    a.usuario_id = ?
                    OR (a.usuario_id IS NULL AND LOWER(a.email_acudiente) = LOWER(?))
                )
                AND a.fecha_revision IS NOT NULL
                AND a.fecha_revision >= DATE_SUB(NOW(), INTERVAL ? DAY)
                ORDER BY a.fecha_revision DESC";

        $agendamientos = getRows($sqlAgendamientos, [$usuario_id, $email, $dias]);

        // Deduplicar agendamientos por ID, quedándonos solo con la última revisión
        $agendamientosUnicos = [];
        foreach ($agendamientos as $ag) {
            $agendamientosUnicos[$ag['id']] = $ag;
        }

        foreach ($agendamientosUnicos as $ag) {
            // Generar título más descriptivo
            $titulo = $this->generarTituloAgendamiento($ag);

            $notificaciones[] = [
                'id' => $ag['id'],
                'tipo' => 'agendamiento_actualizado',
                'titulo' => $titulo,
                'mensaje' => $this->generarMensajeAgendamiento($ag),
                'estado' => $ag['estado'],
                'colegio' => $ag['colegio_nombre'],
                'fecha_revision' => $ag['fecha_revision'],
                'minutos_desde_revision' => $ag['minutos_desde_revision'],
                'tipo_solicitud' => 'agendamiento',
                'leido' => (bool)$ag['leido']
            ];
        }

        // Obtener preinscripciones con estado de lectura
        $sqlPreinscripciones = "SELECT p.*,
                       c.nombre as colegio_nombre,
                       TIMESTAMPDIFF(MINUTE, p.fecha_revision, NOW()) as minutos_desde_revision,
                       CASE WHEN nl.id IS NOT NULL THEN 1 ELSE 0 END as leido
                FROM preinscripciones p
                JOIN colegios c ON p.colegio_id = c.id
                LEFT JOIN notificaciones_leidas nl ON nl.usuario_id = p.usuario_id
                    AND nl.tipo_notificacion = 'preinscripcion' AND nl.registro_id = p.id
                WHERE (
                    p.usuario_id = ?
                    OR (p.usuario_id IS NULL AND LOWER(p.email_acudiente) = LOWER(?))
                )
                AND p.fecha_revision IS NOT NULL
                AND p.fecha_revision >= DATE_SUB(NOW(), INTERVAL ? DAY)
                ORDER BY p.fecha_revision DESC";

        $preinscripciones = getRows($sqlPreinscripciones, [$usuario_id, $email, $dias]);

        // Deduplicar preinscripciones por ID
        $preinscripcionesUnicas = [];
        foreach ($preinscripciones as $pre) {
            $preinscripcionesUnicas[$pre['id']] = $pre;
        }

        foreach ($preinscripcionesUnicas as $pre) {
            // Generar título más descriptivo
            $titulo = $this->generarTituloPreinscripcion($pre);

            $notificaciones[] = [
                'id' => $pre['id'],
                'tipo' => 'preinscripcion_actualizada',
                'titulo' => $titulo,
                'mensaje' => $this->generarMensajePreinscripcion($pre),
                'estado' => $pre['estado'],
                'colegio' => $pre['colegio_nombre'],
                'fecha_revision' => $pre['fecha_revision'],
                'minutos_desde_revision' => $pre['minutos_desde_revision'],
                'tipo_solicitud' => 'preinscripcion',
                'leido' => (bool)$pre['leido']
            ];
        }

        return $notificaciones;
    }

    /**
     * Obtener estadísticas de notificaciones
     */
    public function obtenerEstadisticas($usuario_id, $email, $dias = 30) {
        $notificaciones = $this->obtenerNotificacionesUsuario($usuario_id, $email, $dias);

        $total = count($notificaciones);
        $no_leidos = count(array_filter($notificaciones, function($n) { return !$n['leido']; }));

        // Contar por estado
        $confirmados = 0;
        $cancelados = 0;

        foreach ($notificaciones as $notif) {
            if ($notif['estado'] === 'confirmado' || $notif['estado'] === 'aprobada') {
                $confirmados++;
            } elseif ($notif['estado'] === 'cancelado' || $notif['estado'] === 'rechazada') {
                $cancelados++;
            }
        }

        return [
            'total' => $total,
            'no_leidos' => $no_leidos,
            'confirmados' => $confirmados,
            'cancelados' => $cancelados
        ];
    }

    private function generarMensajeAgendamiento($ag) {
        $estado = $ag['estado'];
        $colegio = $ag['colegio_nombre'];
        $estudiante = $ag['nombre_estudiante'];

        // Información adicional del agendamiento
        $fechaVisita = $ag['fecha_visita'] ? date('d/m/Y', strtotime($ag['fecha_visita'])) : 'Fecha no especificada';
        $horaVisita = $ag['hora_visita'] ? date('H:i', strtotime($ag['hora_visita'])) : 'Hora no especificada';

        // Determinar texto base (justificación) desde los campos disponibles
        $textoAdmin = '';
        if (!empty($ag['mensaje_confirmacion'])) {
            $textoAdmin = $ag['mensaje_confirmacion'];
        } elseif (!empty($ag['observaciones'])) {
            // Tomar solo la última nota del administrador si hay varias
            $partes = preg_split('/Nota Admin:/i', $ag['observaciones']);
            $textoAdmin = trim(end($partes));
        }

        // Importante:
        // En algunas rutas de la API los estados de agendamientos se mapean a
        // 'aprobada'/'rechazada'. Aquí normalizamos para que el mensaje al usuario
        // siempre sea claro (confirmado/cancelado) y con la justificación.
        switch ($estado) {
            case 'confirmado':
            case 'aprobada':
                $mensaje = "✅ Su agendamiento para {$estudiante} en {$colegio} ha sido CONFIRMADO para el {$fechaVisita} a las {$horaVisita}.";
                if (!empty($textoAdmin)) {
                    $mensaje .= " Mensaje de la institución: " . substr($textoAdmin, 0, 180) . "...";
                }
                break;
            case 'cancelado':
            case 'rechazada':
                $mensaje = "❌ Su agendamiento para {$estudiante} en {$colegio} programado para el {$fechaVisita} a las {$horaVisita} ha sido CANCELADO.";
                if (!empty($textoAdmin)) {
                    $mensaje .= " Motivo informado por la institución: " . substr($textoAdmin, 0, 180) . "...";
                }
                break;
            case 'aceptado_usuario':
                $mensaje = "👍 Has confirmado tu asistencia al agendamiento de {$estudiante} en {$colegio} para el {$fechaVisita} a las {$horaVisita}.";
                break;
            case 'rechazado_usuario':
                $mensaje = "👎 Has rechazado el agendamiento de {$estudiante} en {$colegio} que estaba programado para el {$fechaVisita} a las {$horaVisita}.";
                break;
            default:
                $mensaje = "📝 Su agendamiento para {$estudiante} en {$colegio} programado para el {$fechaVisita} a las {$horaVisita} ha sido actualizado.";
        }

        return $mensaje;
    }

    private function generarMensajePreinscripcion($pre) {
        $estado = $pre['estado'];
        $colegio = $pre['colegio_nombre'];
        $estudiante = $pre['nombre_estudiante'];
        $grado = $pre['grado'] ?? 'Grado no especificado';

        switch ($estado) {
            case 'aprobada':
                $mensaje = "✅ Su preinscripción para {$estudiante} en {$grado} de {$colegio} ha sido APROBADA.";
                if (!empty($pre['mensaje_aprobacion'])) {
                    $mensaje .= " Mensaje: " . substr($pre['mensaje_aprobacion'], 0, 100) . "...";
                }
                break;
            case 'rechazada':
                $mensaje = "❌ Su preinscripción para {$estudiante} en {$grado} de {$colegio} ha sido RECHAZADA.";
                if (!empty($pre['mensaje_aprobacion'])) {
                    $mensaje .= " Motivo: " . substr($pre['mensaje_aprobacion'], 0, 100) . "...";
                }
                break;
            case 'aceptada_usuario':
                $mensaje = "👍 Has aceptado la preinscripción de {$estudiante} en {$grado} de {$colegio}.";
                break;
            case 'rechazada_usuario':
                $mensaje = "👎 Has rechazado la preinscripción de {$estudiante} en {$grado} de {$colegio}.";
                break;
            case 'pendiente':
                $mensaje = "⏳ Su preinscripción para {$estudiante} en {$grado} de {$colegio} está siendo revisada por la institución.";
                break;
            default:
                $mensaje = "📝 Su preinscripción para {$estudiante} en {$grado} de {$colegio} ha sido actualizada.";
        }

        return $mensaje;
    }

    /**
     * Generar título descriptivo para agendamiento
     */
    private function generarTituloAgendamiento($ag) {
        $estado = $ag['estado'];
        $estudiante = $ag['nombre_estudiante'];
        $colegio = $ag['colegio_nombre'];

        switch ($estado) {
            case 'confirmado':
            case 'aprobada':
                return "✅ Agendamiento Confirmado - {$estudiante}";
            case 'cancelado':
            case 'rechazada':
                return "❌ Agendamiento Cancelado - {$estudiante}";
            case 'aceptado_usuario':
                return "👍 Asistencia Confirmada - {$estudiante}";
            case 'rechazado_usuario':
                return "👎 Agendamiento Rechazado - {$estudiante}";
            default:
                return "📅 Agendamiento Actualizado - {$estudiante}";
        }
    }

    /**
     * Generar título descriptivo para preinscripción
     */
    private function generarTituloPreinscripcion($pre) {
        $estado = $pre['estado'];
        $estudiante = $pre['nombre_estudiante'];
        $colegio = $pre['colegio_nombre'];

        switch ($estado) {
            case 'aprobada':
                return "✅ Preinscripción Aprobada - {$estudiante}";
            case 'rechazada':
                return "❌ Preinscripción Rechazada - {$estudiante}";
            case 'aceptada_usuario':
                return "👍 Preinscripción Aceptada - {$estudiante}";
            case 'rechazada_usuario':
                return "👎 Preinscripción Rechazada - {$estudiante}";
            default:
                return "📋 Preinscripción Actualizada - {$estudiante}";
        }
    }
}
?>