<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Verificar si el usuario está autenticado (simplificado)
if (!isset($_SESSION['user_id'])) {
    redirect('../login_visitante.php');
}

$id = $_GET['id'] ?? null;
if (!$id) {
    $error = "No se proporcionó ID de preinscripción";
}

// Obtener datos de la preinscripción
$sql = "SELECT p.*, c.nombre as colegio_nombre FROM preinscripciones p 
        LEFT JOIN colegios c ON p.colegio_id = c.id 
        WHERE p.id = ?";
$pre = getRow($sql, [$id]);

// Debug: verificar si se encontró la preinscripción
if (!$pre) {
    // Si no se encuentra, mostrar error en lugar de redirigir
    $error = "No se encontró la preinscripción con ID: " . $id . ". SQL: " . $sql . " Params: " . implode(',', [$id]);
}

$mensaje = '';

// Procesar cambios de estado
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['nuevo_estado'])) {
    $nuevo_estado = $_POST['nuevo_estado'];
    $fecha_revision = date('Y-m-d H:i:s');
    $mensaje_aprobacion = $_POST['mensaje_aprobacion'] ?? '';
    $fecha_visita = $_POST['fecha_visita'] ?? null;
    $hora_visita = $_POST['hora_visita'] ?? null;

    // Si se asigna fecha_visita y hora_visita, forzar estado a 'aprobada'
    if ($nuevo_estado === 'aprobada' || (!empty($fecha_visita) && !empty($hora_visita))) {
        $sql = "UPDATE preinscripciones SET estado = 'aprobada', fecha_revision = ?, mensaje_aprobacion = ?, fecha_visita = ?, hora_visita = ? WHERE id = ?";
        $result = executeQuery($sql, [$fecha_revision, $mensaje_aprobacion, $fecha_visita, $hora_visita, $id]);
        if ($result) {
            $mensaje = 'success:Preinscripción aprobada exitosamente.';
        }
    } elseif ($nuevo_estado === 'rechazada') {
        $razon_rechazo = $_POST['razon_rechazo'] ?? '';
        if (empty($razon_rechazo)) {
            $mensaje = 'error:Debes especificar una razón para el rechazo.';
        } else {
            $sql = "UPDATE preinscripciones SET estado = ?, fecha_revision = ?, razon_rechazo = ? WHERE id = ?";
            $result = executeQuery($sql, [$nuevo_estado, $fecha_revision, $razon_rechazo, $id]);
            if ($result) {
                $mensaje = 'success:Preinscripción rechazada exitosamente.';
            }
        }
    }
    
    if (strpos($mensaje, 'success') !== false) {
        // Redirigir después de un breve delay
        header("refresh:2;url=preinscripciones.php");
    }
}

function estadoLabel($estado) {
    switch ($estado) {
        case 'pendiente':
            return '<span style="background: #fef3c7; color: #92400e; padding: 0.3rem 0.6rem; border-radius: 0.25rem; font-size: 0.8rem; font-weight: 600;">Pendiente</span>';
        case 'aprobada':
            return '<span style="background: #d1fae5; color: #065f46; padding: 0.3rem 0.6rem; border-radius: 0.25rem; font-size: 0.8rem; font-weight: 600;">Aprobada</span>';
        case 'rechazada':
            return '<span style="background: #fee2e2; color: #991b1b; padding: 0.3rem 0.6rem; border-radius: 0.25rem; font-size: 0.8rem; font-weight: 600;">Rechazada</span>';
        default:
            return '<span style="background: #e5e7eb; color: #374151; padding: 0.3rem 0.6rem; border-radius: 0.25rem; font-size: 0.8rem; font-weight: 600;">' . ucfirst($estado) . '</span>';
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detalle de Preinscripción - Panel Administrativo</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background: #f8fafc;
            margin: 0;
            padding: 2rem;
        }
        .detalle-box {
            background: white;
            border-radius: 1rem;
            padding: 2rem;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            max-width: 800px;
            margin: 0 auto;
        }
        h1 {
            color: #1e293b;
            margin-bottom: 2rem;
            text-align: center;
        }
        h2 {
            color: #2563eb;
            margin-bottom: 1.5rem;
            font-size: 1.5rem;
        }
        dl {
            display: grid;
            grid-template-columns: 1fr 2fr;
            gap: 1rem;
            margin-bottom: 2rem;
        }
        dt {
            font-weight: 600;
            color: #374151;
        }
        dd {
            color: #1f2937;
            margin: 0;
        }
        .btn-estado {
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 0.5rem;
            font-weight: 600;
            cursor: pointer;
            margin-right: 1rem;
            margin-bottom: 1rem;
            transition: all 0.2s;
        }
        .btn-aceptar {
            background: #16a34a;
            color: white;
        }
        .btn-aceptar:hover {
            background: #15803d;
        }
        .btn-rechazar {
            background: #dc2626;
            color: white;
        }
        .btn-rechazar:hover {
            background: #b91c1c;
        }
        .razon-rechazo {
            background: #fef2f2;
            border: 1px solid #fecaca;
            border-radius: 0.5rem;
            padding: 1rem;
            margin-top: 1rem;
        }
        .razon-rechazo h4 {
            color: #991b1b;
            margin: 0 0 0.5rem 0;
        }
        .volver {
            display: inline-block;
            margin-top: 2rem;
            color: #2563eb;
            text-decoration: none;
            font-weight: 600;
        }
        .volver:hover {
            text-decoration: underline;
        }
        .form-rechazo {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 0.5rem;
            padding: 1rem;
            margin-top: 1rem;
        }
        .form-rechazo textarea {
            width: 100%;
            padding: 0.5rem;
            border: 1px solid #cbd5e1;
            border-radius: 0.3rem;
            margin-bottom: 1rem;
            min-height: 80px;
            font-family: inherit;
        }
        .alert {
            padding: 1rem;
            margin-bottom: 1rem;
            border-radius: 0.5rem;
            font-size: 1.1rem;
        }
        .alert.success {
            background: #d1fae5;
            color: #065f46;
            border: 1px solid #16a34a;
        }
        .alert.error {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #dc2626;
        }
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }
        .modal-content {
            background: white;
            padding: 2rem;
            border-radius: 0.5rem;
            max-width: 400px;
            width: 90%;
            text-align: center;
        }
        .modal-content h3 {
            margin-bottom: 1rem;
            color: #2563eb;
        }
        .modal-content p {
            color: #334155;
            margin-bottom: 1.5rem;
        }
        .modal-actions {
            display: flex;
            gap: 1rem;
            justify-content: center;
        }
        .modal-btn {
            padding: 0.6rem 1.5rem;
            border-radius: 0.4rem;
            border: none;
            font-size: 1rem;
            cursor: pointer;
            font-weight: 600;
            transition: background 0.15s;
        }
        .modal-btn.confirm {
            background: #16a34a;
            color: #fff;
        }
        .modal-btn.confirm:hover {
            background: #15803d;
        }
        .modal-btn.cancel {
            background: #e5e7eb;
            color: #334155;
        }
        .modal-btn.cancel:hover {
            background: #cbd5e1;
        }
        .modal-close-x {
            position: absolute;
            top: 0.7rem;
            right: 1rem;
            background: none;
            border: none;
            font-size: 1.3rem;
            color: #64748b;
            cursor: pointer;
        }
    </style>
</head>
<body>
    <h1>Detalle de Preinscripción</h1>
    <div style="display:flex;justify-content:flex-end;align-items:center;gap:1rem;margin-bottom:2rem;">
        <a href="dashboard.php" class="btn-action" style="background:linear-gradient(135deg,#2563eb 0%,#1d4ed8 100%);color:#fff;padding:0.75rem 1.5rem;border-radius:0.6rem;text-decoration:none;font-weight:700;display:inline-block;min-width:160px;text-align:center;box-shadow:0 4px 12px rgba(37,99,235,0.25);transition:all 0.2s ease;" onmouseover="this.style.transform='translateY(-2px)';this.style.boxShadow='0 6px 16px rgba(37,99,235,0.35)'" onmouseout="this.style.transform='translateY(0)';this.style.boxShadow='0 4px 12px rgba(37,99,235,0.25)'">Ir al Dashboard</a>
    </div>
    <div class="detalle-box">
        <?php if (isset($error)): ?>
            <div class="alert error">
                <?php echo $error; ?>
            </div>
            <a class="volver" href="preinscripciones.php">&larr; Volver a la lista</a>
        <?php elseif ($mensaje): ?>
            <div class="alert <?php echo strpos($mensaje,'success')!==false?'success':'error'; ?>">
                <?php echo str_replace(['success:', 'error:'], '', $mensaje); ?>
            </div>
            <?php if (strpos($mensaje,'success')!==false): ?>
            <script>
                setTimeout(function() {
                    window.location.href = 'preinscripciones.php';
                }, 2000);
            </script>
            <?php endif; ?>
        <?php endif; ?>
        
        <?php if (!isset($error) && $pre): ?>
        <h2><?php echo htmlspecialchars($pre['nombre_estudiante']); ?></h2>
        <dl>
            <dt>Documento:</dt>
            <dd><?php echo htmlspecialchars($pre['documento_estudiante']); ?></dd>
            <dt>Colegio Solicitado:</dt>
            <dd><?php echo htmlspecialchars($pre['colegio_nombre']); ?></dd>
            <dt>Grado:</dt>
            <dd><?php echo ucfirst($pre['grado']); ?></dd>
            <dt>Estado:</dt>
            <dd><?php echo estadoLabel($pre['estado']); ?></dd>
            <dt>Fecha de Solicitud:</dt>
            <dd><?php echo date('d/m/Y H:i', strtotime($pre['fecha_solicitud'])); ?></dd>
            <?php if ($pre['fecha_revision']): ?>
            <dt>Fecha de Revisión:</dt>
            <dd><?php echo date('d/m/Y H:i', strtotime($pre['fecha_revision'])); ?></dd>
            <?php endif; ?>
            <dt>Correo de contacto:</dt>
            <dd><?php echo isset($pre['email_acudiente']) && $pre['email_acudiente'] ? htmlspecialchars($pre['email_acudiente']) : 'No registrado'; ?></dd>
            <dt>Teléfono de contacto:</dt>
            <dd><?php echo isset($pre['telefono_acudiente']) && $pre['telefono_acudiente'] ? htmlspecialchars($pre['telefono_acudiente']) : 'No registrado'; ?></dd>
            <?php if (!empty($pre['archivo_pdf'])): ?>
            <dt>Archivo PDF:</dt>
            <dd><a href="../uploads/<?php echo urlencode($pre['archivo_pdf']); ?>" target="_blank">Ver/Descargar PDF</a></dd>
            <?php endif; ?>
            <dt>Documentos adjuntos:</dt>
            <dd>
            <?php
            $documentos = [];
            if (isset($pre['documentos']) && $pre['documentos']) {
                $documentos = json_decode($pre['documentos'], true);
                if (!is_array($documentos)) {
                    $documentos = [];
                }
            }
            if (count($documentos) > 0) {
                echo '<ul style="list-style: none; padding: 0;">';
                foreach ($documentos as $doc) {
                    // Usar la ruta correcta desde la raíz del proyecto
                    $filePath = '../' . $doc;
                    if (file_exists($filePath)) {
                        echo '<li style="margin-bottom: 0.5rem;"><a href="../' . htmlspecialchars($doc) . '" target="_blank" style="color: #2563eb; text-decoration: none; font-weight: 600; padding: 0.5rem 1rem; background: #f8fafc; border-radius: 0.5rem; display: inline-block; border: 1px solid #e2e8f0;"><i class="fas fa-file-pdf"></i> ' . basename($doc) . '</a></li>';
                    } else {
                        echo '<li style="margin-bottom: 0.5rem;"><span style="color: #dc2626; padding: 0.5rem 1rem; background: #fee2e2; border-radius: 0.5rem; display: inline-block; border: 1px solid #fecaca;"><i class="fas fa-exclamation-triangle"></i> Archivo no encontrado: ' . basename($doc) . '</span></li>';
                    }
                }
                echo '</ul>';
            } else {
                echo '<span style="color:#888; font-style: italic;">No se adjuntaron documentos.</span>';
            }
            ?>
            </dd>
        </dl>
        
        <?php if ($pre['estado'] === 'rechazada' && !empty($pre['razon_rechazo'])): ?>
        <div class="razon-rechazo">
            <h4><i class="fas fa-exclamation-triangle"></i> Razón del Rechazo:</h4>
            <p><?php echo nl2br(htmlspecialchars($pre['razon_rechazo'])); ?></p>
        </div>
        <?php endif; ?>
        
        <?php if ($pre['estado'] === 'aprobada'): ?>
        <div class="mensaje-aprobacion" style="background: #d1fae5; border: 1px solid #a7f3d0; border-radius: 0.5rem; padding: 1rem; margin-top: 1rem;">
            <h4 style="color: #166534; margin: 0 0 0.5rem 0;"><i class="fas fa-check-circle"></i> Información de Aprobación:</h4>
            <?php if ($pre['fecha_visita'] && $pre['hora_visita']): ?>
            <p style="margin: 0 0 0.5rem 0; color: #065f46;"><strong>Fecha de visita:</strong> <?php echo date('d/m/Y', strtotime($pre['fecha_visita'])); ?> a las <?php echo date('H:i', strtotime($pre['hora_visita'])); ?></p>
            <?php endif; ?>
            <?php if (!empty($pre['mensaje_aprobacion'])): ?>
            <p style="margin: 0; color: #065f46;"><?php echo nl2br(htmlspecialchars($pre['mensaje_aprobacion'])); ?></p>
            <?php endif; ?>
        </div>
        <?php endif; ?>
        
        <?php if ($pre['estado'] === 'pendiente'): ?>
        <div class="acciones">
            <!-- Botón de Aprobar - Formulario separado -->
            <form method="post" id="form-aprobar" style="display: none; margin-top: 1rem; padding: 1rem; background: #f0fdf4; border-radius: 0.5rem; border: 1px solid #bbf7d0;">
                <input type="hidden" name="nuevo_estado" value="aprobada">
                
                <div style="margin-bottom: 1rem;">
                    <label for="fecha_visita" style="display: block; margin-bottom: 0.5rem; font-weight: 600; color: #166534;">Fecha de visita:</label>
                    <input type="date" name="fecha_visita" id="fecha_visita" style="width: 100%; padding: 0.5rem; border: 1px solid #bbf7d0; border-radius: 0.3rem; margin-bottom: 0.5rem; font-family: inherit;" min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>">
                </div>
                
                <div style="margin-bottom: 1rem;">
                    <label for="hora_visita" style="display: block; margin-bottom: 0.5rem; font-weight: 600; color: #166534;">Hora de visita:</label>
                    <input type="time" name="hora_visita" id="hora_visita" style="width: 100%; padding: 0.5rem; border: 1px solid #bbf7d0; border-radius: 0.3rem; margin-bottom: 0.5rem; font-family: inherit;">
                </div>
                
                <label for="mensaje_aprobacion" style="display: block; margin-bottom: 0.5rem; font-weight: 600; color: #166534;">Mensaje de aprobación (opcional):</label>
                <textarea name="mensaje_aprobacion" id="mensaje_aprobacion" placeholder="Información adicional sobre la visita..." style="width: 100%; padding: 0.5rem; border: 1px solid #bbf7d0; border-radius: 0.3rem; margin-bottom: 1rem; min-height: 80px; font-family: inherit;"></textarea>
                <button class="btn-estado btn-aceptar" type="submit" onclick="return confirm('¿Estás seguro de que deseas aprobar esta preinscripción?')">
                    <i class="fas fa-check"></i> Confirmar Aprobación
                </button>
                <button type="button" class="btn-estado" style="background: #6b7280; color: #fff; margin-left: 0.5rem;" onclick="ocultarFormAprobar()">
                    <i class="fas fa-times"></i> Cancelar
                </button>
            </form>
            
            <!-- Botón para mostrar formulario de aprobación -->
            <button class="btn-estado btn-aceptar" type="button" onclick="mostrarFormAprobar()" id="btn-aprobar">
                <i class="fas fa-check"></i> Aprobar
            </button>
            
            <!-- Botón de Rechazar -->
            <button class="btn-estado btn-rechazar" type="button" onclick="mostrarFormRechazo()" id="btn-rechazar">
                <i class="fas fa-times"></i> Rechazar
            </button>
            
            <!-- Formulario de rechazo -->
            <form method="post" id="form-rechazo" class="form-rechazo" style="display: none; margin-top: 1rem; padding: 1rem; background: #f8fafc; border-radius: 0.5rem; border: 1px solid #e2e8f0;">
                <input type="hidden" name="nuevo_estado" value="rechazada">
                <label for="razon_rechazo" style="display: block; margin-bottom: 0.5rem; font-weight: 600;">Razón del rechazo (obligatorio):</label>
                <textarea name="razon_rechazo" id="razon_rechazo" placeholder="Escribe la razón por la cual rechazas esta preinscripción..." required style="width: 100%; padding: 0.5rem; border: 1px solid #cbd5e1; border-radius: 0.3rem; margin-bottom: 1rem; min-height: 80px;"></textarea>
                <button class="btn-estado btn-rechazar" type="submit" onclick="return confirm('¿Estás seguro de que deseas rechazar esta preinscripción?')">
                    <i class="fas fa-times"></i> Confirmar Rechazo
                </button>
                <button type="button" class="btn-estado" style="background: #6b7280; color: #fff; margin-left: 0.5rem;" onclick="ocultarFormRechazo()">
                    <i class="fas fa-times"></i> Cancelar
                </button>
            </form>
        </div>
        <?php endif; ?>
        <script>
        // Funciones para mostrar/ocultar formularios
        function mostrarFormAprobar() {
            document.getElementById('form-aprobar').style.display = 'block';
            document.getElementById('btn-aprobar').style.display = 'none';
        }
        
        function ocultarFormAprobar() {
            document.getElementById('form-aprobar').style.display = 'none';
            document.getElementById('btn-aprobar').style.display = 'inline-block';
            document.getElementById('mensaje_aprobacion').value = '';
        }
        
        function mostrarFormRechazo() {
            document.getElementById('form-rechazo').style.display = 'block';
        }
        
        function ocultarFormRechazo() {
            document.getElementById('form-rechazo').style.display = 'none';
            document.getElementById('razon_rechazo').value = '';
        }
        </script>
        <a class="volver" href="preinscripciones.php">&larr; Volver a la lista</a>
        <?php endif; ?>
    </div>
</body>
</html> 