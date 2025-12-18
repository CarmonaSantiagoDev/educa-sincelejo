<?php
require_once __DIR__ . '/../config/database.php';

// Establecer zona horaria correcta
date_default_timezone_set('America/Bogota');

// Cargar PHPMailer si está disponible
if (file_exists(__DIR__ . '/../vendor/autoload.php')) {
    require_once __DIR__ . '/../vendor/autoload.php';
}

use PHPMailer\PHPMailer\PHPMailer;

// Función para limpiar y validar datos de entrada
function cleanInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

// Función para generar hash de contraseña
function hashPassword($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

// Función para verificar contraseña
function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

// Función para generar token JWT simple
function generateToken($userId, $username, $role) {
    $payload = [
        'user_id' => $userId,
        'username' => $username,
        'role' => $role,
        'exp' => time() + (24 * 60 * 60) // 24 horas
    ];
    return base64_encode(json_encode($payload));
}

// Función para verificar token
function verifyToken($token) {
    try {
        $payload = json_decode(base64_decode($token), true);
        if ($payload && $payload['exp'] > time()) {
            return $payload;
        }
        return false;
    } catch (Exception $e) {
        return false;
    }
}

// Función para obtener colegios con filtros
function getColegios($filtros = []) {
    $sql = "SELECT c.*, 
            c.valor_matricula,
            c.costo_mensual,
            c.agendamientos_activos,
            (SELECT AVG(calificacion) FROM calificaciones WHERE colegio_id = c.id) as promedio_calificacion,
            (SELECT COUNT(*) FROM calificaciones WHERE colegio_id = c.id) as total_calificaciones,
            CASE 
                WHEN c.agendamientos_activos = 0 THEN 'deshabilitados'
                WHEN c.agendamientos_activos = 1 THEN 'habilitados'
                ELSE 'deshabilitados'
            END as estado_agendamientos
            FROM colegios c 
            WHERE c.activo = 1";
    
    $params = [];
    
    if (!empty($filtros['tipo'])) {
        $sql .= " AND c.tipo = ?";
        $params[] = $filtros['tipo'];
    }
    
    if (!empty($filtros['jornada'])) {
        $sql .= " AND c.jornada = ?";
        $params[] = $filtros['jornada'];
    }
    
    if (!empty($filtros['zona'])) {
        $sql .= " AND c.zona = ?";
        $params[] = $filtros['zona'];
    }
    
    if (!empty($filtros['buscar'])) {
        $sql .= " AND c.nombre LIKE ?";
        $params[] = '%' . $filtros['buscar'] . '%';
    }
    
    // Filtrar por estado de agendamientos
    if (isset($filtros['estado_agendamientos'])) {
        switch ($filtros['estado_agendamientos']) {
            case 'habilitados':
                $sql .= " AND c.agendamientos_activos = 1";
                break;
            case 'deshabilitados':
                $sql .= " AND c.agendamientos_activos = 0";
                break;
        }
    }
    
    // Si el filtro 'todos' está presente, no filtrar por destacado
    if (!(isset($filtros['todos']) && $filtros['todos'])) {
        // Filtro para colegios destacados (solo para página principal)
        if (isset($filtros['destacado']) && $filtros['destacado']) {
            $sql .= " AND c.destacado = 1";
        }
        
        // Por defecto, solo mostrar colegios con agendamientos habilitados
        // a menos que se especifique explícitamente 'todos'
        if (!isset($filtros['mostrar_deshabilitados'])) {
            $sql .= " AND c.agendamientos_activos = 1";
        }
    }
    
    $sql .= " ORDER BY c.destacado DESC, c.nombre ASC";
    
    $result = getRows($sql, $params);
    
    // Si no hay resultados, intentar sin el filtro de activo
    if (empty($result)) {
        $sql = str_replace("WHERE c.activo = 1", "WHERE 1=1", $sql);
        $result = getRows($sql, $params);
    }
    
    return $result ?: [];
}

// Función para obtener cupos de un colegio
function getCuposColegio($colegioId, $grado = null, $etapa = null) {
    $sql = "SELECT * FROM cupos WHERE colegio_id = ?";
    $params = [$colegioId];

    if ($grado) {
        $sql .= " AND grado = ?";
        $params[] = $grado;
    }
    if ($etapa) {
        $sql .= " AND etapa = ?";
        $params[] = $etapa;
    }

    $sql .= " ORDER BY etapa, grado";

    return getRows($sql, $params);
}

// Función para actualizar cupos
function actualizarCupos($colegioId, $etapa, $grado, $disponibles, $ocupados, $total) {
    $sql = "INSERT INTO cupos (colegio_id, etapa, grado, cupos_disponibles, cupos_ocupados, cupos_total, fecha_actualizacion)
            VALUES (?, ?, ?, ?, ?, ?, NOW())
            ON DUPLICATE KEY UPDATE
            cupos_disponibles = VALUES(cupos_disponibles),
            cupos_ocupados = VALUES(cupos_ocupados),
            cupos_total = VALUES(cupos_total),
            fecha_actualizacion = NOW()";

    return executeQuery($sql, [$colegioId, $etapa, $grado, $disponibles, $ocupados, $total]);
}

// Función para crear cupos por defecto para un colegio
function crearCuposPorDefecto($colegioId) {
    $gradosPorEtapa = [
        'Preescolar' => ['Transición', '1', '2', '3', '4', '5'],
        'Primaria' => ['6', '7', '8', '9', '10', '11'],
        'Secundaria' => ['12', '13', '14', '15', '16', '17', '18', '19', '20', '21', '22']
    ];

    $creados = 0;
    foreach ($gradosPorEtapa as $etapa => $grados) {
        foreach ($grados as $grado) {
            // Verificar si ya existe
            $existe = getRow("SELECT id FROM cupos WHERE colegio_id = ? AND etapa = ? AND grado = ?", [$colegioId, $etapa, $grado]);

            if (!$existe) {
                $result = actualizarCupos($colegioId, $etapa, $grado, 30, 0, 30);
                if ($result) $creados++;
            }
        }
    }

    return $creados;
}

// Función para crear preinscripción
function crearPreinscripcion($datos) {
    try {
        // Verificar si el campo mensaje_aprobacion existe
        $checkField = "SHOW COLUMNS FROM preinscripciones LIKE 'mensaje_aprobacion'";
        $fieldExists = getRow($checkField);

        if ($fieldExists) {
            // Campo existe, usar SQL completo
            $sql = "INSERT INTO preinscripciones (
                nombre_estudiante, documento_estudiante, colegio_id, grado,
                nombre_acudiente, telefono_acudiente, email_acudiente, usuario_id, direccion,
                fecha_visita, hora_visita, documentos, observaciones, mensaje_aprobacion
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

            $params = [
                $datos['nombre_estudiante'],
                $datos['documento_estudiante'],
                $datos['colegio_id'],
                $datos['grado'],
                $datos['nombre_acudiente'],
                $datos['telefono_acudiente'],
                $datos['email_acudiente'],
                $datos['usuario_id'] ?? null, // Agregar usuario_id
                $datos['direccion'],
                $datos['fecha_visita'] ?? null,
                $datos['hora_visita'] ?? null,
                json_encode($datos['documentos']),
                $datos['observaciones'] ?? '',
                null // mensaje_aprobacion
            ];
        } else {
            // Campo no existe, usar SQL sin mensaje_aprobacion
            $sql = "INSERT INTO preinscripciones (
                nombre_estudiante, documento_estudiante, colegio_id, grado,
                nombre_acudiente, telefono_acudiente, email_acudiente, usuario_id, direccion,
                fecha_visita, hora_visita, documentos, observaciones
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

            $params = [
                $datos['nombre_estudiante'],
                $datos['documento_estudiante'],
                $datos['colegio_id'],
                $datos['grado'],
                $datos['nombre_acudiente'],
                $datos['telefono_acudiente'],
                $datos['email_acudiente'],
                $datos['usuario_id'] ?? null, // Agregar usuario_id
                $datos['direccion'],
                $datos['fecha_visita'] ?? null,
                $datos['hora_visita'] ?? null,
                json_encode($datos['documentos']),
                $datos['observaciones'] ?? ''
            ];
        }
        
        $result = insertAndGetId($sql, $params);
        
        if ($result && $result > 0) {
            error_log("Preinscripción creada exitosamente con ID: " . $result);
            return $result;
        } else {
            error_log("Error: insertAndGetId retornó: " . var_export($result, true));
            return false;
        }
    } catch (Exception $e) {
        error_log("Error en crearPreinscripcion: " . $e->getMessage());
        return false;
    }
}

// Función para subir archivos
function uploadFiles($files, $directory = 'uploads/') {
    error_log("FILES: " . print_r($files, true));
    $uploadedFiles = [];
    
    // Asegurar que el directorio sea relativo al directorio raíz del proyecto
    if (strpos($directory, '/') !== 0) {
        $directory = __DIR__ . '/../' . $directory;
    }
    
    if (!is_dir($directory)) {
        mkdir($directory, 0777, true);
    }
    
    foreach ($files['tmp_name'] as $key => $tmp_name) {
        $fileName = $files['name'][$key];
        $fileSize = $files['size'][$key];
        $fileType = $files['type'][$key];
        
        // Validar tipo de archivo
        $allowedTypes = ['application/pdf', 'image/jpeg', 'image/jpg', 'image/png'];
        if (!in_array($fileType, $allowedTypes)) {
            continue;
        }
        
        // Validar tamaño (5MB máximo)
        if ($fileSize > 5 * 1024 * 1024) {
            continue;
        }
        
        // Generar nombre único y forzar extensión correcta
        $extension = pathinfo($fileName, PATHINFO_EXTENSION);
        if ($fileType === 'application/pdf') {
            $extension = 'pdf';
        } elseif ($fileType === 'image/jpeg' || $fileType === 'image/jpg') {
            $extension = 'jpg';
        } elseif ($fileType === 'image/png') {
            $extension = 'png';
        }
        $newFileName = uniqid() . '_' . time() . '.' . $extension;
        $filePath = $directory . $newFileName;
        
        if (move_uploaded_file($tmp_name, $filePath)) {
            // Guardar solo la ruta relativa para la base de datos
            $relativePath = 'uploads/' . $newFileName;
            $uploadedFiles[] = $relativePath;
        } else {
            error_log("Fallo al mover el archivo: $tmp_name a $filePath");
        }
    }
    
    return $uploadedFiles;
}

// Función para enviar email
function sendEmail($to, $subject, $message) {
    // Verificar si existe configuración SMTP
    $smtpConfigFile = __DIR__ . '/../config/smtp.php';

    if (file_exists($smtpConfigFile)) {
        $smtpConfig = include $smtpConfigFile;

        // Verificar si la configuración está completa y válida
        if (!empty($smtpConfig['username']) &&
            $smtpConfig['username'] !== 'tu-email@gmail.com' &&
            !empty($smtpConfig['password']) &&
            $smtpConfig['password'] !== 'tu-contraseña-de-aplicacion' &&
            !empty($smtpConfig['host'])) {

            // Usar PHPMailer con SMTP
            return sendEmailWithSMTP($to, $subject, $message, $smtpConfig);
        }
    }

    // En desarrollo local, mostrar el enlace en pantalla en lugar de enviar email
    if ((isset($_SERVER['HTTP_HOST']) && ($_SERVER['HTTP_HOST'] === 'localhost' || strpos($_SERVER['HTTP_HOST'], '127.0.0.1') !== false)) ||
        php_sapi_name() === 'cli') {
        // Extraer el enlace del mensaje HTML
        preg_match('/href=[\'"]([^\'"]+)[\'"]/', $message, $matches);
        if (isset($matches[1])) {
            $resetLink = $matches[1];
            // Guardar el enlace en sesión para mostrarlo (solo si hay sesión)
            if (session_status() === PHP_SESSION_ACTIVE) {
                $_SESSION['password_reset_link'] = [
                    'email' => $to,
                    'link' => $resetLink,
                    'subject' => $subject
                ];
            }
            return true;
        }
    }

    // Fallback: usar la función mail() normal (solo si no estamos en desarrollo)
    if ((isset($_SERVER['HTTP_HOST']) && ($_SERVER['HTTP_HOST'] === 'localhost' || strpos($_SERVER['HTTP_HOST'], '127.0.0.1') !== false)) ||
        php_sapi_name() === 'cli') {
        // En desarrollo/CLI, no intentar enviar email real
        error_log("Email simulado enviado a $to (desarrollo/CLI)");
        return true;
    }

    $headers = "From: Sistema de Matrículas <noreply@matriculas-sincelejo.com>\r\n";
    $headers .= "Reply-To: noreply@matriculas-sincelejo.com\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";

    return mail($to, $subject, $message, $headers);
}

// Función para enviar email con SMTP usando PHPMailer
function sendEmailWithSMTP($to, $subject, $message, $smtpConfig) {
    try {
        // Verificar si PHPMailer está disponible
        if (!class_exists('PHPMailer\PHPMailer\PHPMailer')) {
            error_log("PHPMailer no está disponible, usando mail() como fallback");
            // Si no está PHPMailer, usar mail() normal
            $headers = "From: {$smtpConfig['from_name']} <{$smtpConfig['from_email']}>\r\n";
            $headers .= "Reply-To: {$smtpConfig['from_email']}\r\n";
            $headers .= "Content-Type: text/html; charset=UTF-8\r\n";

            return mail($to, $subject, $message, $headers);
        }

        // Crear instancia de PHPMailer
        $mail = new \PHPMailer\PHPMailer\PHPMailer(true);

        // Configuración del servidor
        $mail->isSMTP();
        $mail->Host = $smtpConfig['host'];
        $mail->SMTPAuth = true;
        $mail->Username = $smtpConfig['username'];
        $mail->Password = $smtpConfig['password'];
        $mail->SMTPSecure = $smtpConfig['encryption'] ?? 'tls';
        $mail->Port = $smtpConfig['port'] ?? 587;

        // Configuración adicional para debugging (solo en desarrollo)
        if ($_SERVER['HTTP_HOST'] === 'localhost' || strpos($_SERVER['HTTP_HOST'], '127.0.0.1') !== false) {
            $mail->SMTPDebug = 0; // Cambiar a 2 para debugging detallado
        }

        // Configuración del remitente
        $mail->setFrom($smtpConfig['from_email'], $smtpConfig['from_name']);
        $mail->addReplyTo($smtpConfig['from_email'], $smtpConfig['from_name']);

        // Configuración del destinatario
        $mail->addAddress($to);

        // Contenido
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $message;
        $mail->CharSet = 'UTF-8';

        // Intentar enviar
        $result = $mail->send();

        if ($result) {
            error_log("Email enviado exitosamente a: $to");
        } else {
            error_log("Error al enviar email a $to: " . $mail->ErrorInfo);
        }

        return $result;

    } catch (Exception $e) {
        error_log("Error enviando email SMTP a $to: " . $e->getMessage());

        // Fallback a mail() normal en caso de error
        $headers = "From: {$smtpConfig['from_name']} <{$smtpConfig['from_email']}>\r\n";
        $headers .= "Reply-To: {$smtpConfig['from_email']}\r\n";
        $headers .= "Content-Type: text/html; charset=UTF-8\r\n";

        return mail($to, $subject, $message, $headers);
    }
}

// Función para enviar notificación de cambio de estado de agendamiento
function enviarNotificacionAgendamiento($agendamientoId, $estado, $mensaje = '') {
    try {
        // Obtener datos del agendamiento
        $sql = "SELECT a.*, c.nombre as colegio_nombre
                FROM agendamientos a
                JOIN colegios c ON a.colegio_id = c.id
                WHERE a.id = ?";
        $agendamiento = getRow($sql, [$agendamientoId]);

        if (!$agendamiento) {
            error_log("Agendamiento no encontrado: $agendamientoId");
            return false;
        }

        $email = $agendamiento['email_acudiente'];
        $nombreAcudiente = $agendamiento['nombre_acudiente'];
        $nombreEstudiante = $agendamiento['nombre_estudiante'];
        $colegioNombre = $agendamiento['colegio_nombre'];
        $fechaVisita = date('d/m/Y', strtotime($agendamiento['fecha_visita']));
        $horaVisita = $agendamiento['hora_visita'];

        // Determinar el asunto y mensaje según el estado
        switch ($estado) {
            case 'confirmado':
                $subject = "✅ Agendamiento Confirmado - {$colegioNombre}";
                $estadoTexto = "CONFIRMADO";
                $colorEstado = "#16a34a";
                $iconoEstado = "✅";
                break;
            case 'cancelado':
                $subject = "❌ Agendamiento Cancelado - {$colegioNombre}";
                $estadoTexto = "CANCELADO";
                $colorEstado = "#dc2626";
                $iconoEstado = "❌";
                break;
            default:
                $subject = "📝 Actualización de Agendamiento - {$colegioNombre}";
                $estadoTexto = "ACTUALIZADO";
                $colorEstado = "#f59e0b";
                $iconoEstado = "📝";
        }

        // Crear mensaje HTML
        $message = "
        <html>
        <head>
            <meta charset='UTF-8'>
            <meta name='viewport' content='width=device-width, initial-scale=1.0'>
            <title>{$subject}</title>
            <style>
                body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; margin: 0; padding: 0; background-color: #f8fafc; }
                .container { max-width: 600px; margin: 0 auto; background-color: white; border-radius: 12px; overflow: hidden; box-shadow: 0 10px 25px rgba(0,0,0,0.1); }
                .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 30px 20px; text-align: center; }
                .header h1 { margin: 0; font-size: 24px; font-weight: 600; }
                .content { padding: 30px 20px; color: #374151; line-height: 1.6; }
                .status-badge { display: inline-block; background-color: {$colorEstado}; color: white; padding: 8px 16px; border-radius: 20px; font-weight: 600; font-size: 14px; margin: 10px 0; }
                .info-box { background-color: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 20px; margin: 20px 0; }
                .info-item { margin-bottom: 10px; }
                .info-label { font-weight: 600; color: #4b5563; }
                .info-value { color: #1f2937; }
                .message-box { background-color: #fef3c7; border: 1px solid #f59e0b; border-radius: 8px; padding: 20px; margin: 20px 0; }
                .footer { background-color: #f8fafc; padding: 20px; text-align: center; color: #6b7280; font-size: 14px; }
                .btn { display: inline-block; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; text-decoration: none; padding: 12px 24px; border-radius: 8px; font-weight: 600; margin: 10px 0; }
                .btn:hover { background: linear-gradient(135deg, #5a67d8 0%, #6b46c1 100%); }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>{$iconoEstado} {$estadoTexto}</h1>
                    <p>Sistema de Matrículas Sincelejo</p>
                </div>

                <div class='content'>
                    <p>Estimado(a) <strong>{$nombreAcudiente}</strong>,</p>

                    <p>Le informamos que su solicitud de agendamiento ha sido <strong>{$estadoTexto}</strong>.</p>

                    <div class='status-badge'>{$iconoEstado} {$estadoTexto}</div>

                    <div class='info-box'>
                        <h3 style='margin-top: 0; color: #1f2937;'>Detalles del Agendamiento:</h3>
                        <div class='info-item'>
                            <span class='info-label'>Estudiante:</span>
                            <span class='info-value'>{$nombreEstudiante}</span>
                        </div>
                        <div class='info-item'>
                            <span class='info-label'>Institución Educativa:</span>
                            <span class='info-value'>{$colegioNombre}</span>
                        </div>
                        <div class='info-item'>
                            <span class='info-label'>Fecha de Visita:</span>
                            <span class='info-value'>{$fechaVisita}</span>
                        </div>
                        <div class='info-item'>
                            <span class='info-label'>Hora de Visita:</span>
                            <span class='info-value'>{$horaVisita}</span>
                        </div>
                        <div class='info-item'>
                            <span class='info-label'>Fecha de Solicitud:</span>
                            <span class='info-value'>" . date('d/m/Y H:i', strtotime($agendamiento['fecha_solicitud'])) . "</span>
                        </div>
                    </div>";

        if (!empty($mensaje)) {
            $message .= "
                    <div class='message-box'>
                        <h3 style='margin-top: 0; color: #92400e;'>📝 Mensaje de la Institución:</h3>
                        <p style='margin-bottom: 0; color: #92400e;'>" . nl2br(htmlspecialchars($mensaje)) . "</p>
                    </div>";
        }

        $message .= "
                    <div style='text-align: center; margin: 30px 0;'>
                        <a href='" . (isset($_SERVER['HTTP_HOST']) ? "http://" . $_SERVER['HTTP_HOST'] : "http://localhost") . "/educa-sincelejo-main/dashboard_visitante.php' class='btn'>
                            Ver Mis Agendamientos
                        </a>
                    </div>

                    <p>Si tiene alguna pregunta o necesita más información, no dude en contactar a la institución educativa directamente.</p>

                    <p>Atentamente,<br>
                    <strong>Equipo del Sistema de Matrículas Sincelejo</strong></p>
                </div>

                <div class='footer'>
                    <p>Este es un mensaje automático, por favor no responda a este correo.</p>
                    <p>&copy; " . date('Y') . " Sistema de Matrículas Sincelejo. Todos los derechos reservados.</p>
                </div>
            </div>
        </body>
        </html>";

        // Enviar el email
        $resultado = sendEmail($email, $subject, $message);

        if ($resultado) {
            error_log("Notificación de agendamiento enviada exitosamente a: $email (Estado: $estado)");
            return true;
        } else {
            error_log("Error al enviar notificación de agendamiento a: $email");
            return false;
        }

    } catch (Exception $e) {
        error_log("Error en enviarNotificacionAgendamiento: " . $e->getMessage());
        return false;
    }
}

// Función para enviar notificación de cambio de estado de preinscripción
function enviarNotificacionPreinscripcion($preinscripcionId, $estado, $mensaje = '') {
    try {
        // Obtener datos de la preinscripción
        $sql = "SELECT p.*, c.nombre as colegio_nombre
                FROM preinscripciones p
                JOIN colegios c ON p.colegio_id = c.id
                WHERE p.id = ?";
        $preinscripcion = getRow($sql, [$preinscripcionId]);

        if (!$preinscripcion) {
            error_log("Preinscripción no encontrada: $preinscripcionId");
            return false;
        }

        $email = $preinscripcion['email_acudiente'];
        $nombreAcudiente = $preinscripcion['nombre_acudiente'];
        $nombreEstudiante = $preinscripcion['nombre_estudiante'];
        $colegioNombre = $preinscripcion['colegio_nombre'];
        $grado = $preinscripcion['grado'];

        // Determinar el asunto y mensaje según el estado
        switch ($estado) {
            case 'aprobada':
                $subject = "✅ Preinscripción Aprobada - {$colegioNombre}";
                $estadoTexto = "APROBADA";
                $colorEstado = "#16a34a";
                $iconoEstado = "✅";
                break;
            case 'rechazada':
                $subject = "❌ Preinscripción Rechazada - {$colegioNombre}";
                $estadoTexto = "RECHAZADA";
                $colorEstado = "#dc2626";
                $iconoEstado = "❌";
                break;
            case 'pendiente':
                $subject = "⏳ Preinscripción en Revisión - {$colegioNombre}";
                $estadoTexto = "EN REVISIÓN";
                $colorEstado = "#f59e0b";
                $iconoEstado = "⏳";
                break;
            default:
                $subject = "📝 Actualización de Preinscripción - {$colegioNombre}";
                $estadoTexto = "ACTUALIZADA";
                $colorEstado = "#6b7280";
                $iconoEstado = "📝";
        }

        // Crear mensaje HTML
        $message = "
        <html>
        <head>
            <meta charset='UTF-8'>
            <meta name='viewport' content='width=device-width, initial-scale=1.0'>
            <title>{$subject}</title>
            <style>
                body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; margin: 0; padding: 0; background-color: #f8fafc; }
                .container { max-width: 600px; margin: 0 auto; background-color: white; border-radius: 12px; overflow: hidden; box-shadow: 0 10px 25px rgba(0,0,0,0.1); }
                .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 30px 20px; text-align: center; }
                .header h1 { margin: 0; font-size: 24px; font-weight: 600; }
                .content { padding: 30px 20px; color: #374151; line-height: 1.6; }
                .status-badge { display: inline-block; background-color: {$colorEstado}; color: white; padding: 8px 16px; border-radius: 20px; font-weight: 600; font-size: 14px; margin: 10px 0; }
                .info-box { background-color: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 20px; margin: 20px 0; }
                .info-item { margin-bottom: 10px; }
                .info-label { font-weight: 600; color: #4b5563; }
                .info-value { color: #1f2937; }
                .message-box { background-color: #fef3c7; border: 1px solid #f59e0b; border-radius: 8px; padding: 20px; margin: 20px 0; }
                .footer { background-color: #f8fafc; padding: 20px; text-align: center; color: #6b7280; font-size: 14px; }
                .btn { display: inline-block; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; text-decoration: none; padding: 12px 24px; border-radius: 8px; font-weight: 600; margin: 10px 0; }
                .btn:hover { background: linear-gradient(135deg, #5a67d8 0%, #6b46c1 100%); }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>{$iconoEstado} {$estadoTexto}</h1>
                    <p>Sistema de Matrículas Sincelejo</p>
                </div>

                <div class='content'>
                    <p>Estimado(a) <strong>{$nombreAcudiente}</strong>,</p>

                    <p>Le informamos que su solicitud de preinscripción ha sido <strong>{$estadoTexto}</strong>.</p>

                    <div class='status-badge'>{$iconoEstado} {$estadoTexto}</div>

                    <div class='info-box'>
                        <h3 style='margin-top: 0; color: #1f2937;'>Detalles de la Preinscripción:</h3>
                        <div class='info-item'>
                            <span class='info-label'>Estudiante:</span>
                            <span class='info-value'>{$nombreEstudiante}</span>
                        </div>
                        <div class='info-item'>
                            <span class='info-label'>Grado Solicitado:</span>
                            <span class='info-value'>{$grado}</span>
                        </div>
                        <div class='info-item'>
                            <span class='info-label'>Institución Educativa:</span>
                            <span class='info-value'>{$colegioNombre}</span>
                        </div>
                        <div class='info-item'>
                            <span class='info-label'>Fecha de Solicitud:</span>
                            <span class='info-value'>" . date('d/m/Y H:i', strtotime($preinscripcion['fecha_solicitud'])) . "</span>
                        </div>
                    </div>";

        if (!empty($mensaje)) {
            $message .= "
                    <div class='message-box'>
                        <h3 style='margin-top: 0; color: #92400e;'>📝 Mensaje de la Institución:</h3>
                        <p style='margin-bottom: 0; color: #92400e;'>" . nl2br(htmlspecialchars($mensaje)) . "</p>
                    </div>";
        }

        $message .= "
                    <div style='text-align: center; margin: 30px 0;'>
                        <a href='" . (isset($_SERVER['HTTP_HOST']) ? "http://" . $_SERVER['HTTP_HOST'] : "http://localhost") . "/educa-sincelejo-main/dashboard_visitante.php' class='btn'>
                            Ver Mis Solicitudes
                        </a>
                    </div>

                    <p>Si tiene alguna pregunta o necesita más información, no dude en contactar a la institución educativa directamente.</p>

                    <p>Atentamente,<br>
                    <strong>Equipo del Sistema de Matrículas Sincelejo</strong></p>
                </div>

                <div class='footer'>
                    <p>Este es un mensaje automático, por favor no responda a este correo.</p>
                    <p>&copy; " . date('Y') . " Sistema de Matrículas Sincelejo. Todos los derechos reservados.</p>
                </div>
            </div>
        </body>
        </html>";

        // Enviar el email
        $resultado = sendEmail($email, $subject, $message);

        if ($resultado) {
            error_log("Notificación de preinscripción enviada exitosamente a: $email (Estado: $estado)");
            return true;
        } else {
            error_log("Error al enviar notificación de preinscripción a: $email");
            return false;
        }

    } catch (Exception $e) {
        error_log("Error en enviarNotificacionPreinscripcion: " . $e->getMessage());
        return false;
    }
}
function jsonResponse($data, $status = 200) {
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

// Función para validar email
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

// Función para validar teléfono
function isValidPhone($phone) {
    return preg_match('/^[0-9+\-\s\(\)]{7,15}$/', $phone);
}

// Función para obtener estadísticas del dashboard
function getDashboardStats() {
    $stats = [];
    $userRole = $_SESSION['user_role'] ?? '';
    $colegioId = $_SESSION['colegio_id'] ?? null;

    if ($userRole === 'admin_colegio' && $colegioId) {
        // Solo estadísticas de su colegio
        // Colegio
        $stats['total_colegios'] = 1;
        // Agendamientos de su colegio
        $sql = "SELECT COUNT(*) as total FROM agendamientos WHERE colegio_id = ?";
        $result = getRow($sql, [$colegioId]);
        $stats['total_agendamientos'] = $result['total'];
        // Agendamientos pendientes de su colegio
        $sql = "SELECT COUNT(*) as total FROM agendamientos WHERE colegio_id = ? AND estado = 'pendiente'";
        $result = getRow($sql, [$colegioId]);
        $stats['agendamientos_pendientes'] = $result['total'];
        // Agendamientos confirmados de su colegio
        $sql = "SELECT COUNT(*) as total FROM agendamientos WHERE colegio_id = ? AND estado = 'confirmado'";
        $result = getRow($sql, [$colegioId]);
        $stats['agendamientos_confirmados'] = $result['total'];
        // Cupos disponibles de su colegio
        $sql = "SELECT SUM(cupos_disponibles) as total FROM cupos WHERE colegio_id = ?";
        $result = getRow($sql, [$colegioId]);
        $stats['cupos_disponibles'] = $result['total'] ?? 0;
    } else {
        // Estadísticas globales
        $sql = "SELECT COUNT(*) as total FROM colegios WHERE activo = 1";
        $result = getRow($sql);
        $stats['total_colegios'] = $result['total'];
        $sql = "SELECT COUNT(*) as total FROM agendamientos";
        $result = getRow($sql);
        $stats['total_agendamientos'] = $result['total'];
        $sql = "SELECT COUNT(*) as total FROM agendamientos WHERE estado = 'pendiente'";
        $result = getRow($sql);
        $stats['agendamientos_pendientes'] = $result['total'];
        $sql = "SELECT COUNT(*) as total FROM agendamientos WHERE estado = 'confirmado'";
        $result = getRow($sql);
        $stats['agendamientos_confirmados'] = $result['total'];
        $sql = "SELECT SUM(cupos_disponibles) as total FROM cupos";
        $result = getRow($sql);
        $stats['cupos_disponibles'] = $result['total'] ?? 0;
    }
    return $stats;
}

// Función mejorada para el chatbot con IA avanzada
function getChatbotResponse($message) {
    $message = strtolower(trim($message));

    // Palabras clave expandidas con sinónimos
    $keywords = [
        'saludo' => ['hola', 'buenos', 'buenas', 'saludos', 'hey', 'hi', 'qué tal', 'como estas', 'cómo estás'],
        'cupos' => ['cupos', 'cupo', 'disponible', 'disponibles', 'plazas', 'vacantes', 'lugares'],
        'preinscripcion' => ['preinscripcion', 'preinscribir', 'inscripcion', 'inscribir', 'matricular', 'registro'],
        'documentos' => ['documentos', 'documento', 'papeles', 'requisitos', 'requerimientos'],
        'colegios' => ['colegios', 'colegio', 'escuelas', 'instituciones', 'centros'],
        'contacto' => ['contacto', 'contactar', 'telefono', 'teléfono', 'email', 'correo', 'llamar'],
        'horarios' => ['horarios', 'horario', 'atencion', 'atención', 'tiempo', 'cuando'],
        'ubicacion' => ['ubicacion', 'ubicación', 'donde', 'dónde', 'direccion', 'dirección', 'localizar'],
        'costos' => ['costos', 'costo', 'precio', 'pagar', 'dinero', 'gratuito', 'pago'],
        'fechas' => ['fechas', 'fecha', 'cuando', 'inicio', 'fin', 'periodo', 'período'],
        'zona' => ['zona', 'zonas', 'sector', 'sectores', 'barrio', 'barrios'],
        'jornada' => ['jornada', 'jornadas', 'turno', 'turnos', 'horario'],
        'transporte' => ['transporte', 'bus', 'trans', 'movilidad'],
        'alimentacion' => ['alimentacion', 'alimentación', 'comida', 'almuerzo', 'desayuno'],
        'deportes' => ['deportes', 'deportivo', 'actividades', 'fisico', 'físico'],
        'idiomas' => ['idiomas', 'ingles', 'inglés', 'extranjero', 'bilingue', 'bilingüe'],
        'tecnologia' => ['tecnologia', 'tecnología', 'computadoras', 'informatica', 'informática'],
        'arte' => ['arte', 'musica', 'música', 'danza', 'cultural'],
        'ayuda' => ['ayuda', 'ayudar', 'soporte', 'asistencia', 'que puedo', 'qué puedo']
    ];

    // Respuestas inteligentes
    $responses = [
        'saludo' => [
            '¡Hola! 👋 Soy EduBot, tu asistente especializado en matrículas escolares en Sincelejo. ¿En qué puedo ayudarte hoy?',
            '¡Buen día! 😊 Estoy aquí para ayudarte con toda la información sobre matrículas en Sincelejo. ¿Qué necesitas saber?',
            '¡Hola! ¡Qué gusto verte! 🎓 Soy tu guía para el proceso de matrícula. ¿Cómo puedo asistirte?'
        ],
        'cupos' => [
            'Para consultar cupos disponibles: Ve a la sección "Cupos" → Selecciona el colegio y grado → Haz clic en "Consultar Cupos". Te mostrará exactamente cuántos lugares hay disponibles.',
            'Los cupos se actualizan en tiempo real. Puedes verificar la disponibilidad en cualquier momento desde la sección "Cupos" de nuestra plataforma.',
            '¿Quieres saber si hay cupos? Dirígete a la sección "Cupos", elige el colegio que te interesa y el grado. ¡Te diremos inmediatamente cuántos lugares quedan!'
        ],
        'preinscripcion' => [
            'Para hacer una preinscripción: Ve a "Colegios" → Elige el colegio que te gusta → Haz clic en "Ver detalles" → Dentro del modal encontrarás el botón "Preinscripción". ¡Es súper fácil!',
            'El proceso de preinscripción es directo desde la ficha del colegio. Solo necesitas llenar el formulario con los datos del estudiante y acudiente.',
            '¿Listo para preinscribirte? En cada colegio tienes un botón directo para iniciar el proceso. ¡No necesitas ir a otra página!'
        ],
        'documentos' => [
            'Documentos necesarios: 📋 Carné de vacunas, 📄 Certificados académicos, 🆔 Documento de identidad del estudiante y acudiente. ¡Eso es todo!',
            'Para la preinscripción necesitas: El documento de identidad del estudiante y acudiente, certificados de estudio y el carné de vacunas actualizado.',
            'Los documentos básicos son: Identificación del estudiante y acudiente, certificados académicos del último grado cursado, y carné de vacunas.'
        ],
        'colegios' => [
            'Explora nuestros colegios usando los filtros: Por tipo (público/privado), zona, jornada y calendario. ¡Encuentra el perfecto para tu hijo!',
            'Tenemos colegios públicos y privados en diferentes zonas de Sincelejo. Usa los filtros para encontrar exactamente lo que buscas.',
            'Cada colegio tiene información detallada: ubicación, costos, jornada, calendario, y actividades extracurriculares. ¡Échales un vistazo!'
        ],
        'contacto' => getContactInfo() . ' 📞 También puedes visitarnos en horario de oficina.',
        'horarios' => [
            'Horario de atención: Lunes a viernes de 8:00 AM a 5:00 PM. ¡Estamos aquí para ayudarte!',
            'Nuestro horario de atención es de lunes a viernes, desde las 8:00 de la mañana hasta las 5:00 de la tarde.',
            '¿Necesitas hablar con nosotros? Estamos disponibles de lunes a viernes en horario de oficina (8 AM - 5 PM).'
        ],
        'ubicacion' => [
            'Los colegios están ubicados en diferentes zonas de Sincelejo. Cada ficha de colegio incluye un mapa con la ubicación exacta.',
            'Puedes ver la ubicación exacta de cada colegio en su ficha detallada. Incluimos mapas interactivos para que sea fácil llegar.',
            '¿Dónde queda el colegio? En la información detallada de cada institución encontrarás la dirección completa y un mapa.'
        ],
        'costos' => [
            'Los costos varían: Colegios públicos son gratuitos, colegios privados tienen diferentes tarifas según el grado y servicios.',
            'Los colegios públicos no tienen costo. Los privados varían según el grado, jornada y servicios adicionales como transporte o alimentación.',
            '¿Cuánto cuesta? Los colegios públicos son gratuitos. Para privados, consulta directamente con cada institución ya que varían por grado y servicios.'
        ],
        'fechas' => [
            'Las fechas de matrícula varían por colegio. Cada institución establece sus propias fechas de inicio y fin de inscripciones.',
            'Las fechas son diferentes para cada colegio. Te recomendamos revisar la información específica de cada institución.',
            '¿Cuándo inscribir? Cada colegio tiene sus propias fechas de matrícula. Consulta la información detallada de cada centro educativo.'
        ],
        'zona' => [
            'Colegios en diferentes zonas: Norte, Sur, Centro, Oriental y Occidental de Sincelejo. Usa los filtros para encontrar el más cercano.',
            'Sincelejo está dividido en zonas: Norte, Sur, Centro, Oriental y Occidental. Cada zona tiene excelentes opciones educativas.',
            '¿En qué zona prefieres? Tenemos colegios en todas las zonas de Sincelejo. Usa el filtro de zona para encontrar opciones cercanas.'
        ],
        'jornada' => [
            'Jornadas disponibles: Mañana (6:00-12:00), Tarde (12:00-18:00), y Completa (6:00-18:00). Elige la que mejor se adapte a tu rutina.',
            'Ofrecemos diferentes jornadas: Mañana para quienes prefieren estudiar temprano, tarde para quienes tienen otras actividades, y completa para flexibilidad total.',
            '¿Qué jornada prefieres? Mañana, tarde o completa. Cada colegio informa cuáles ofrece en su ficha detallada.'
        ],
        'transporte' => [
            'Algunos colegios ofrecen servicio de transporte escolar. Consulta directamente con cada institución para conocer rutas y costos.',
            'El transporte escolar está disponible en varios colegios. Las rutas y tarifas varían, así que contacta al colegio directamente.',
            '¿Necesitas transporte? Varios colegios ofrecen este servicio. Revisa la información específica de cada institución.'
        ],
        'alimentacion' => [
            'Muchos colegios ofrecen programas de alimentación balanceada. Consulta con cada institución sobre menús y costos.',
            'La alimentación escolar es importante. Varios colegios ofrecen desayunos y almuerzos nutritivos. Pregunta directamente.',
            '¿Alimentación incluida? Muchos colegios ofrecen servicio de alimentación. Los detalles varían por institución.'
        ],
        'deportes' => [
            'Actividades deportivas: Fútbol, baloncesto, voleibol, atletismo y más. ¡El deporte es fundamental para el desarrollo integral!',
            'Los colegios ofrecen diversas actividades deportivas: fútbol, baloncesto, natación, atletismo. ¡Para todas las edades y niveles!',
            '¿Deportes? ¡Por supuesto! Fútbol, baloncesto, voleibol, atletismo, natación... Cada colegio tiene su especialidad deportiva.'
        ],
        'idiomas' => [
            'Programas bilingües: Inglés desde primaria, con profesores nativos y certificaciones internacionales.',
            'Muchos colegios ofrecen educación bilingüe con inglés. Algunos tienen profesores nativos y certificaciones reconocidas.',
            '¿Aprendizaje de idiomas? Varios colegios ofrecen programas bilingües en inglés, con diferentes niveles de intensidad.'
        ],
        'tecnologia' => [
            'Laboratorios de computación, pizarras digitales, educación STEM. ¡La tecnología es parte del futuro educativo!',
            'Equipamiento tecnológico: Computadoras, tablets, pizarras interactivas, laboratorios especializados. ¡La vanguardia educativa!',
            '¿Tecnología educativa? Laboratorios de computación, aulas digitales, programas STEM. ¡La innovación al alcance de tus hijos!'
        ],
        'arte' => [
            'Actividades artísticas: Música, danza, teatro, artes plásticas. ¡Desarrolla la creatividad y expresión artística!',
            'Programas artísticos completos: Música (instrumentos, coro), danza, teatro, artes plásticas. ¡El arte enriquece el alma!',
            '¿Arte y cultura? Música, danza, teatro, pintura, escultura. Cada colegio ofrece diferentes expresiones artísticas.'
        ],
        'ayuda' => [
            '¡Claro que te ayudo! Puedo informarte sobre: 📚 Cupos disponibles, 📝 Preinscripciones, 🏫 Colegios, 📋 Documentos, 📍 Ubicaciones, 💰 Costos, 📅 Fechas, y mucho más.',
            'Estoy aquí para ayudarte con toda la información sobre matrículas. Pregúntame sobre cupos, colegios, documentos, costos, ubicaciones... ¡Lo que necesites!',
            '¡Por supuesto! Soy tu asistente especializado en matrículas escolares. Puedo ayudarte con consultas sobre cupos, preinscripciones, colegios, documentos, costos, horarios, y cualquier duda que tengas.'
        ]
    ];

    // Buscar coincidencias con palabras clave
    foreach ($keywords as $category => $words) {
        foreach ($words as $word) {
            if (strpos($message, $word) !== false) {
                $categoryResponses = $responses[$category];
                if (is_array($categoryResponses)) {
                    return $categoryResponses[array_rand($categoryResponses)]; // Respuesta aleatoria para variedad
                } else {
                    return $categoryResponses;
                }
            }
        }
    }

    // Respuestas contextuales para preguntas complejas
    if (preg_match('/como\s+(consultar|ver|revisar)\s+cupos/i', $message)) {
        return 'Para consultar cupos: 1) Ve a la sección "Cupos", 2) Selecciona el colegio, 3) Elige el grado, 4) Haz clic en "Consultar Cupos". ¡Verás la disponibilidad al instante!';
    }

    if (preg_match('/como\s+(hacer|realizar)\s+(preinscripcion|inscripcion)/i', $message)) {
        return 'Proceso de preinscripción: 1) Explora los colegios, 2) Elige el que te gusta, 3) Haz clic en "Ver detalles", 4) Dentro del modal encontrarás "Preinscripción", 5) Llena el formulario. ¡Listo!';
    }

    if (preg_match('/donde\s+(quedan|estan|están|ubicados)/i', $message)) {
        return 'Cada colegio tiene su ubicación exacta en la ficha detallada, con mapas interactivos. También puedes filtrar por zona: Norte, Sur, Centro, Oriental u Occidental.';
    }

    if (preg_match('/cuando\s+(empezar|iniciar|comenzar)/i', $message)) {
        return 'Las fechas varían por colegio. Cada institución establece sus propias fechas de inicio y fin de matrícula. ¡Revisa la información específica de cada colegio!';
    }

    if (preg_match('/que\s+(necesito|requiero|documentos)/i', $message)) {
        return 'Para preinscribirte necesitas: 🆔 Documento de identidad del estudiante y acudiente, 📄 Certificados académicos del último grado, 💉 Carné de vacunas actualizado. ¡Eso es todo!';
    }

    // Respuesta por defecto mejorada
    $defaultResponses = [
        'No entendí completamente tu pregunta. ¿Podrías reformularla? También puedo ayudarte con información sobre: 📚 cupos disponibles, 📝 preinscripciones, 🏫 colegios, 📋 documentos requeridos, 📍 ubicaciones, 💰 costos, 📅 fechas de matrícula, y mucho más.',
        'Hmm, no estoy seguro de entender. ¿Me lo puedes explicar de otra manera? Puedo ayudarte con consultas sobre matrículas, colegios, cupos, documentos, costos, horarios, y cualquier duda relacionada con la educación en Sincelejo.',
        'Disculpa, no capté bien tu pregunta. ¿Podrías ser más específico? Estoy especializado en información sobre: cupos escolares, proceso de preinscripción, colegios disponibles, documentos necesarios, costos, ubicaciones, y fechas de matrícula.',
        '¡Quiero ayudarte! Pero necesito que reformules tu pregunta. Puedo informarte sobre: cómo consultar cupos, cómo hacer preinscripciones, qué documentos necesitas, dónde quedan los colegios, cuáles son los costos, y cualquier otro aspecto de las matrículas escolares.'
    ];

    return $defaultResponses[array_rand($defaultResponses)];
}

// Función para obtener información de contacto actualizada
function getContactInfo() {
    // Intentar obtener desde la base de datos primero
    $sql = "SELECT valor FROM configuracion WHERE clave = 'contacto_chatbot'";
    $result = getRow($sql);
    
    if ($result && !empty($result['valor'])) {
        return $result['valor'];
    }
    
    // Si no existe en la base de datos, usar valor por defecto
    $defaultContact = 'Para más información puedes contactarnos al teléfono (605) 123-4567 o al correo info@matriculas-sincelejo.com';
    
    // Guardar en la base de datos para futuras consultas
    $sql = "INSERT INTO configuracion (clave, valor, descripcion) VALUES (?, ?, ?) 
            ON DUPLICATE KEY UPDATE valor = VALUES(valor)";
    executeQuery($sql, ['contacto_chatbot', $defaultContact, 'Información de contacto para el chatbot']);
    
    return $defaultContact;
}

// Función para verificar si el usuario está autenticado
function isAuthenticated() {
    return isset($_SESSION['user_id']);
}

// Función para verificar rol de usuario
function hasRole($role) {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === $role;
}

// Función para redirigir
function redirect($url) {
    header("Location: $url");
    exit;
}

// Función para mostrar mensajes de error/éxito
function showMessage($message, $type = 'info') {
    return "<div class='alert alert-{$type}'>{$message}</div>";
}

// Función para obtener mensaje y limpiarlo
function getMessage() {
    if (isset($_SESSION['message'])) {
        $message = $_SESSION['message'];
        unset($_SESSION['message']);
        return $message;
    }
    return null;
}
?> 