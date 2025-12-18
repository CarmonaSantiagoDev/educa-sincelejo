<?php
/**
 * SISTEMA AUTOMÁTICO DE POBLACIÓN DE DATOS DE PRUEBA
 *
 * Este script asegura que todos los usuarios tengan registros de prueba
 * para poder probar las funcionalidades del sistema de notificaciones.
 */

require_once 'config/database.php';
require_once 'includes/functions.php';

class PobladorDatosPrueba {

    private $pdo;

    public function __construct() {
        $this->pdo = getConnection();
    }

    /**
     * Poblar datos de prueba para un usuario específico
     */
    public function poblarUsuario($usuario_id, $email, $nombre) {
        echo "=== POBLANDO DATOS DE PRUEBA PARA: $nombre (ID: $usuario_id) ===\n";

        try {
            // Verificar que el usuario existe
            $stmt = $this->pdo->prepare("SELECT id FROM usuarios WHERE id = ?");
            $stmt->execute([$usuario_id]);
            if (!$stmt->fetch()) {
                throw new Exception("Usuario ID $usuario_id no existe");
            }

            // Crear agendamientos de prueba
            $this->crearAgendamientosPrueba($usuario_id, $email, $nombre);

            // Crear preinscripciones de prueba
            $this->crearPreinscripcionesPrueba($usuario_id, $email, $nombre);

            // Crear algunas calificaciones de prueba
            $this->crearCalificacionesPrueba($usuario_id);

            echo "✅ Datos de prueba creados exitosamente para $nombre\n\n";

        } catch (Exception $e) {
            echo "❌ Error poblando datos para $nombre: " . $e->getMessage() . "\n\n";
        }
    }

    /**
     * Poblar datos de prueba para TODOS los usuarios que no tienen registros
     */
    public function poblarUsuariosSinDatos() {
        echo "=== POBLANDO DATOS PARA USUARIOS SIN REGISTROS ===\n\n";

        // Encontrar usuarios sin agendamientos ni preinscripciones
        $sql = "SELECT u.id, u.nombre, u.email
                FROM usuarios u
                LEFT JOIN agendamientos a ON u.id = a.usuario_id
                LEFT JOIN preinscripciones p ON u.id = p.usuario_id
                WHERE a.id IS NULL AND p.id IS NULL
                AND u.activo = 1";

        $usuariosSinDatos = getRows($sql);

        echo "Encontrados " . count($usuariosSinDatos) . " usuarios sin registros:\n";

        foreach ($usuariosSinDatos as $usuario) {
            $this->poblarUsuario($usuario['id'], $usuario['email'], $usuario['nombre']);
        }

        echo "=== PROCESO COMPLETADO ===\n";
        echo "Total de usuarios procesados: " . count($usuariosSinDatos) . "\n";
    }

    /**
     * Crear agendamientos de prueba para un usuario
     */
    private function crearAgendamientosPrueba($usuario_id, $email, $nombre) {
        $agendamientos = [
            [
                'estudiante' => 'María José Rodríguez',
                'documento' => '123456789',
                'colegio_id' => 14, // SENA LA GALLERA
                'grado' => 'Primero',
                'telefono' => '3001234567',
                'direccion' => 'Calle 10 # 5-20, Sincelejo',
                'fecha_visita' => date('Y-m-d', strtotime('+7 days')),
                'hora_visita' => '09:00:00',
                'observaciones' => 'Estudiante interesada en jornada matutina',
                'estado' => 'confirmado',
                'mensaje_confirmacion' => '¡Excelente! Tu agendamiento ha sido confirmado. Te esperamos el ' . date('d/m/Y', strtotime('+7 days')) . ' a las 9:00 AM.'
            ]
        ];

        foreach ($agendamientos as $ag) {
            $sql = "INSERT INTO agendamientos (
                nombre_estudiante, documento_estudiante, colegio_id, grado,
                nombre_acudiente, telefono_acudiente, email_acudiente,
                usuario_id, direccion, fecha_visita, hora_visita,
                observaciones, estado, mensaje_confirmacion,
                fecha_solicitud, fecha_revision, admin_revisor_id
            ) VALUES (
                ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?,
                NOW(), " . ($ag['estado'] == 'confirmado' ? 'NOW()' : 'NULL') . ", " . ($ag['estado'] == 'confirmado' ? '1' : 'NULL') . "
            )";

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                $ag['estudiante'], $ag['documento'], $ag['colegio_id'], $ag['grado'],
                $nombre, $ag['telefono'], $email, $usuario_id, $ag['direccion'],
                $ag['fecha_visita'], $ag['hora_visita'], $ag['observaciones'],
                $ag['estado'], $ag['mensaje_confirmacion']
            ]);
        }

        echo "✓ Creado " . count($agendamientos) . " agendamiento de prueba\n";
    }

    /**
     * Crear preinscripciones de prueba para un usuario
     */
    private function crearPreinscripcionesPrueba($usuario_id, $email, $nombre) {
        $preinscripciones = [
            [
                'estudiante' => 'Ana Sofía Martínez',
                'documento' => '456789123',
                'colegio_id' => 14, // SENA LA GALLERA
                'grado' => 'Tercero',
                'telefono' => '3023456789',
                'direccion' => 'Avenida Circunvalar # 12-30, Sincelejo',
                'estado' => 'aprobada',
                'mensaje_aprobacion' => '¡Felicitaciones! La preinscripción de Ana Sofía ha sido aprobada. Te esperamos para iniciar el proceso de matrícula.'
            ]
        ];

        foreach ($preinscripciones as $pre) {
            $sql = "INSERT INTO preinscripciones (
                nombre_estudiante, documento_estudiante, colegio_id, grado,
                nombre_acudiente, telefono_acudiente, email_acudiente,
                usuario_id, direccion, estado, mensaje_aprobacion,
                fecha_solicitud, fecha_revision, admin_revisor_id
            ) VALUES (
                ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?,
                NOW(), NOW(), 1
            )";

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                $pre['estudiante'], $pre['documento'], $pre['colegio_id'], $pre['grado'],
                $nombre, $pre['telefono'], $email, $usuario_id, $pre['direccion'],
                $pre['estado'], $pre['mensaje_aprobacion']
            ]);
        }

        echo "✓ Creada " . count($preinscripciones) . " preinscripción de prueba\n";
    }

    /**
     * Crear calificaciones de prueba para un usuario
     */
    private function crearCalificacionesPrueba($usuario_id) {
        // Verificar si la tabla calificaciones tiene la columna usuario_id
        try {
            $stmt = $this->pdo->query("DESCRIBE calificaciones");
            $tieneUsuarioId = false;
            while ($row = $stmt->fetch()) {
                if ($row['Field'] == 'usuario_id') {
                    $tieneUsuarioId = true;
                    break;
                }
            }

            if (!$tieneUsuarioId) {
                echo "ℹ️ La tabla calificaciones no tiene columna usuario_id, omitiendo calificaciones\n";
                return;
            }

            // Solo crear calificaciones si el usuario es admin_colegio
            $stmt = $this->pdo->prepare("SELECT rol FROM usuarios WHERE id = ?");
            $stmt->execute([$usuario_id]);
            $usuario = $stmt->fetch();

            if ($usuario['rol'] !== 'admin_colegio') {
                return; // Solo admins pueden tener calificaciones
            }

            $calificaciones = [
                ['colegio_id' => 14, 'calificacion' => 4.5, 'comentario' => 'Excelente institución educativa'],
                ['colegio_id' => 15, 'calificacion' => 4.2, 'comentario' => 'Buen ambiente académico'],
                ['colegio_id' => 16, 'calificacion' => 3.8, 'comentario' => 'Buena infraestructura']
            ];

            foreach ($calificaciones as $cal) {
                $sql = "INSERT INTO calificaciones (usuario_id, colegio_id, calificacion, comentario, fecha_calificacion)
                        VALUES (?, ?, ?, ?, NOW())";

                $stmt = $this->pdo->prepare($sql);
                $stmt->execute([$usuario_id, $cal['colegio_id'], $cal['calificacion'], $cal['comentario']]);
            }

            echo "✓ Creadas " . count($calificaciones) . " calificaciones de prueba\n";
        } catch (Exception $e) {
            echo "ℹ️ No se pudieron crear calificaciones: " . $e->getMessage() . "\n";
        }
    }

    /**
     * Verificar que los datos se crearon correctamente
     */
    public function verificarDatosUsuario($usuario_id) {
        echo "=== VERIFICACIÓN DE DATOS PARA USUARIO ID: $usuario_id ===\n";

        // Agendamientos
        $stmt = $this->pdo->prepare("SELECT COUNT(*) as total FROM agendamientos WHERE usuario_id = ?");
        $stmt->execute([$usuario_id]);
        $ag = $stmt->fetch();
        echo "Agendamientos: {$ag['total']}\n";

        // Preinscripciones
        $stmt = $this->pdo->prepare("SELECT COUNT(*) as total FROM preinscripciones WHERE usuario_id = ?");
        $stmt->execute([$usuario_id]);
        $pre = $stmt->fetch();
        echo "Preinscripciones: {$pre['total']}\n";

        // Calificaciones (solo si existe la columna)
        try {
            $stmt = $this->pdo->query("DESCRIBE calificaciones");
            $tieneUsuarioId = false;
            while ($row = $stmt->fetch()) {
                if ($row['Field'] == 'usuario_id') {
                    $tieneUsuarioId = true;
                    break;
                }
            }

            if ($tieneUsuarioId) {
                $stmt = $this->pdo->prepare("SELECT COUNT(*) as total FROM calificaciones WHERE usuario_id = ?");
                $stmt->execute([$usuario_id]);
                $cal = $stmt->fetch();
                echo "Calificaciones: {$cal['total']}\n";
            }
        } catch (Exception $e) {
            // Tabla calificaciones no existe o no tiene usuario_id
        }

        echo "=== VERIFICACIÓN COMPLETADA ===\n\n";
    }
}

// FUNCIONES PARA USO EXTERNO

/**
 * Función global para poblar datos de prueba para un usuario
 */
function poblarDatosPruebaUsuario($usuario_id, $email = null, $nombre = null) {
    if (!$email || !$nombre) {
        // Obtener datos del usuario si no se proporcionan
        require_once 'config/database.php';
        $pdo = getConnection();
        $stmt = $pdo->prepare("SELECT nombre, email FROM usuarios WHERE id = ?");
        $stmt->execute([$usuario_id]);
        $usuario = $stmt->fetch();
        if ($usuario) {
            $email = $usuario['email'];
            $nombre = $usuario['nombre'];
        }
    }

    if ($email && $nombre) {
        $poblador = new PobladorDatosPrueba();
        $poblador->poblarUsuario($usuario_id, $email, $nombre);
        $poblador->verificarDatosUsuario($usuario_id);
    }
}

/**
 * Función global para poblar datos de prueba para todos los usuarios sin datos
 */
function poblarTodosUsuariosSinDatos() {
    $poblador = new PobladorDatosPrueba();
    $poblador->poblarUsuariosSinDatos();
}

// EJECUCIÓN DEL SCRIPT
if (isset($argv[1])) {
    $poblador = new PobladorDatosPrueba();

    switch ($argv[1]) {
        case 'todos':
            $poblador->poblarUsuariosSinDatos();
            break;

        case 'usuario':
            if (!isset($argv[2])) {
                echo "Uso: php poblador_datos_prueba.php usuario <usuario_id>\n";
                exit(1);
            }
            $usuario_id = $argv[2];

            // Obtener datos del usuario
            $stmt = getConnection()->prepare("SELECT nombre, email FROM usuarios WHERE id = ?");
            $stmt->execute([$usuario_id]);
            $usuario = $stmt->fetch();

            if ($usuario) {
                $poblador->poblarUsuario($usuario_id, $usuario['email'], $usuario['nombre']);
                $poblador->verificarDatosUsuario($usuario_id);
            } else {
                echo "Usuario ID $usuario_id no encontrado\n";
            }
            break;

        default:
            echo "Uso: php poblador_datos_prueba.php [todos|usuario <id>]\n";
            break;
    }
} else {
    echo "=== SISTEMA DE POBLACIÓN DE DATOS DE PRUEBA ===\n\n";
    echo "Este script crea datos de prueba automáticamente para usuarios nuevos.\n\n";
    echo "USO:\n";
    echo "  php poblador_datos_prueba.php todos          # Poblar todos los usuarios sin datos\n";
    echo "  php poblador_datos_prueba.php usuario <id>    # Poblar un usuario específico\n\n";
    echo "También puedes usar las funciones en tu código:\n";
    echo "  poblarDatosPruebaUsuario(\$usuario_id);\n";
    echo "  poblarTodosUsuariosSinDatos();\n\n";
}
?>