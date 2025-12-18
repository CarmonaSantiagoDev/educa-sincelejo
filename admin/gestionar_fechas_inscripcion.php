<?php
session_start();
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['user_role'], ['admin_secretaria', 'admin_colegio', 'super_admin'])) {
    header('Location: login.php');
    exit;
}
require_once __DIR__ . '/../includes/functions.php';

// Asegurar codificación UTF-8
header('Content-Type: text/html; charset=UTF-8');
mb_internal_encoding('UTF-8');

$mensaje = '';

// Procesar formulario de fechas
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $colegio_id = $_POST['colegio_id'];
    $fecha_inicio = $_POST['fecha_inicio'];
    $fecha_fin = $_POST['fecha_fin'];
    $inscripciones_activas = isset($_POST['inscripciones_activas']) ? 1 : 0;
    $estado_inscripcion = $_POST['estado_inscripcion'] ?? '';
    
    // Si se seleccionó un estado específico, ajustar las fechas y estado según corresponda
    if ($estado_inscripcion) {
        $hoy = date('Y-m-d');
        
        switch ($estado_inscripcion) {
            case 'abiertas':
                // Si no hay fechas, establecer fechas por defecto
                if (!$fecha_inicio) {
                    $fecha_inicio = $hoy;
                }
                if (!$fecha_fin) {
                    $fecha_fin = date('Y-m-d', strtotime('+30 days'));
                }
                $inscripciones_activas = 1;
                break;
                
            case 'cerradas':
                // Mantener fechas pero desactivar inscripciones
                $inscripciones_activas = 0;
                break;
                
            case 'pronto':
                // Establecer fechas futuras
                $fecha_inicio = date('Y-m-d', strtotime('+7 days'));
                $fecha_fin = date('Y-m-d', strtotime('+37 days'));
                $inscripciones_activas = 1;
                break;
                
            case 'sin_fechas':
                // Limpiar fechas y desactivar
                $fecha_inicio = null;
                $fecha_fin = null;
                $inscripciones_activas = 0;
                break;
        }
    }
    
    // Guardar siempre sin bloquear por el orden de fechas
    $sql = "UPDATE colegios SET fecha_inicio_inscripcion = ?, fecha_fin_inscripcion = ?, inscripciones_activas = ? WHERE id = ?";
    $result = executeQuery($sql, [$fecha_inicio, $fecha_fin, $inscripciones_activas, $colegio_id]);
    if ($result) {
        $mensaje = '<div class="alert alert-success"><i class="fas fa-check-circle"></i> Estado de inscripciones actualizado correctamente.</div>';
    } else {
        $mensaje = '<div class="alert alert-error"><i class="fas fa-exclamation-triangle"></i> Error al actualizar las fechas.</div>';
    }
}

// Obtener datos del colegio
$colegio_id = $_GET['id'] ?? null;
if (!$colegio_id) {
    header('Location: colegios.php');
    exit;
}

$sql = "SELECT * FROM colegios WHERE id = ?";
$colegio = getRow($sql, [$colegio_id]);

if (!$colegio) {
    header('Location: colegios.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestionar Fechas de Inscripción - <?php echo htmlspecialchars($colegio['nombre']); ?></title>
    <link rel="icon" href="../matricula.ico" type="image/x-icon">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            color: #1f2937;
            line-height: 1.6;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 2rem;
        }

        /* Header */
        .header {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .header-title {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .header-title h1 {
            font-size: 2.5rem;
            font-weight: 700;
            color: #1f2937;
            margin: 0;
        }

        .header-title i {
            font-size: 2.5rem;
            color: #667eea;
            background: linear-gradient(135deg, #667eea, #764ba2);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .btn-back {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 1rem 2rem;
            border: none;
            border-radius: 12px;
            text-decoration: none;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            transition: all 0.3s ease;
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.3);
        }

        .btn-back:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 35px rgba(102, 126, 234, 0.4);
        }

        /* Alerts */
        .alert {
            padding: 1rem 1.5rem;
            border-radius: 12px;
            margin-bottom: 2rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            font-weight: 500;
        }

        .alert-success {
            background: #d1fae5;
            color: #065f46;
            border: 1px solid #a7f3d0;
        }

        .alert-error {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fecaca;
        }

        /* Main Content */
        .main-content {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 2rem;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        /* School Info */
        .school-info {
            display: grid;
            grid-template-columns: 1fr auto;
            gap: 2rem;
            align-items: start;
            margin-bottom: 2rem;
            padding-bottom: 2rem;
            border-bottom: 2px solid #f1f5f9;
        }

        .school-details h2 {
            font-size: 2rem;
            font-weight: 700;
            color: #1f2937;
            margin-bottom: 1rem;
        }

        .school-meta {
            display: flex;
            gap: 2rem;
            flex-wrap: wrap;
        }

        .meta-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: #64748b;
            font-weight: 500;
        }

        .meta-item i {
            color: #667eea;
            width: 16px;
        }

        .status-badge {
            padding: 0.75rem 1.5rem;
            border-radius: 12px;
            font-weight: 700;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .status-open {
            background: #d1fae5;
            color: #065f46;
        }

        .status-closed {
            background: #fee2e2;
            color: #991b1b;
        }

        .status-soon {
            background: #fef3c7;
            color: #92400e;
        }

        .status-no-dates {
            background: #f1f5f9;
            color: #374151;
        }

        /* Current Dates Section */
        .current-dates {
            background: #f8fafc;
            border-radius: 16px;
            padding: 2rem;
            margin-bottom: 2rem;
            border-left: 4px solid #667eea;
        }

        .current-dates h3 {
            color: #1f2937;
            font-size: 1.25rem;
            font-weight: 600;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .dates-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
        }

        .date-item {
            background: white;
            padding: 1rem;
            border-radius: 12px;
            border: 1px solid #e2e8f0;
        }

        .date-item strong {
            color: #1f2937;
            display: block;
            margin-bottom: 0.25rem;
        }

        .date-item span {
            color: #64748b;
            font-weight: 500;
        }

        /* Form Styles */
        .form-section {
            background: #f8fafc;
            border-radius: 16px;
            padding: 2rem;
            margin-bottom: 2rem;
        }

        .form-section h3 {
            color: #1f2937;
            font-size: 1.25rem;
            font-weight: 600;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1.5rem;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            color: #374151;
            font-weight: 600;
            margin-bottom: 0.5rem;
            font-size: 0.9rem;
        }

        .form-group input[type="date"] {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-size: 1rem;
            transition: all 0.3s ease;
            background: white;
        }

        .form-group input:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 1rem;
            background: white;
            border-radius: 12px;
            border: 2px solid #e2e8f0;
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .checkbox-group:hover {
            border-color: #667eea;
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.1);
        }

        .checkbox-group input[type="checkbox"] {
            width: 1.2rem;
            height: 1.2rem;
            accent-color: #667eea;
        }

        .checkbox-group label {
            color: #374151;
            font-weight: 600;
            margin: 0;
            cursor: pointer;
            flex: 1;
        }

        .checkbox-group i {
            color: #667eea;
            font-size: 1.1rem;
        }

        /* Buttons */
        .btn-save {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
            padding: 1rem 2rem;
            border: none;
            border-radius: 12px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            width: 100%;
            margin-top: 1rem;
        }

        .btn-save:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(16, 185, 129, 0.3);
        }

        /* Responsive */
        @media (max-width: 768px) {
            .container {
                padding: 1rem;
            }

            .header-content {
                flex-direction: column;
                text-align: center;
            }

            .header-title h1 {
                font-size: 2rem;
            }

            .school-info {
                grid-template-columns: 1fr;
                gap: 1rem;
            }

            .school-meta {
                flex-direction: column;
                gap: 0.5rem;
            }

            .form-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <div class="header-content">
                <div class="header-title">
                    <i class="fas fa-calendar-alt"></i>
                    <h1>Gestionar Fechas de Inscripción</h1>
                </div>
                <a href="dashboard.php" class="btn-back">
                    <i class="fas fa-arrow-left"></i>
                    Ir al Dashboard
                </a>
            </div>
        </div>

        <?php echo $mensaje; ?>

        <!-- Main Content -->
        <div class="main-content">
            <!-- School Information -->
            <div class="school-info">
                <div class="school-details">
                    <h2><?php echo htmlspecialchars($colegio['nombre']); ?></h2>
                    <div class="school-meta">
                        <div class="meta-item">
                            <i class="fas fa-school"></i>
                            <span>Tipo: <?php echo ucfirst($colegio['tipo']); ?></span>
                        </div>
                        <div class="meta-item">
                            <i class="fas fa-map-marker-alt"></i>
                            <span>Zona: <?php echo ucfirst($colegio['zona']); ?></span>
                        </div>
                        <div class="meta-item">
                            <i class="fas fa-clock"></i>
                            <span>Jornada: <?php echo ucfirst($colegio['jornada']); ?></span>
                        </div>
                    </div>
                </div>
                
                <!-- Current Status -->
                <div class="status-display">
                    <?php
                    $estado_actual = 'CERRADAS';
                    $status_class = 'status-closed';
                    $status_icon = 'fas fa-times-circle';
                    
                    if ($colegio['inscripciones_activas']) {
                        if ($colegio['fecha_inicio_inscripcion'] && $colegio['fecha_fin_inscripcion']) {
                            $hoy = date('Y-m-d');
                            $inicio = $colegio['fecha_inicio_inscripcion'];
                            $fin = $colegio['fecha_fin_inscripcion'];
                            
                            if ($hoy >= $inicio && $hoy <= $fin) {
                                $estado_actual = 'ABIERTAS';
                                $status_class = 'status-open';
                                $status_icon = 'fas fa-check-circle';
                            } elseif ($hoy < $inicio) {
                                $estado_actual = 'PRONTO';
                                $status_class = 'status-soon';
                                $status_icon = 'fas fa-clock';
                            }
                        } else {
                            $estado_actual = 'SIN FECHAS';
                            $status_class = 'status-no-dates';
                            $status_icon = 'fas fa-question-circle';
                        }
                    }
                    ?>
                    <div class="status-badge <?php echo $status_class; ?>">
                        <i class="<?php echo $status_icon; ?>"></i>
                        <?php echo $estado_actual; ?>
                    </div>
                </div>
            </div>

            <!-- Current Dates -->
            <div class="current-dates">
                <h3>
                    <i class="fas fa-clock"></i>
                    Fechas Actuales
                </h3>
                <div class="dates-grid">
                    <div class="date-item">
                        <strong>Fecha de Inicio</strong>
                        <span><?php echo $colegio['fecha_inicio_inscripcion'] ? date('d/m/Y', strtotime($colegio['fecha_inicio_inscripcion'])) : 'No definida'; ?></span>
                    </div>
                    <div class="date-item">
                        <strong>Fecha de Fin</strong>
                        <span><?php echo $colegio['fecha_fin_inscripcion'] ? date('d/m/Y', strtotime($colegio['fecha_fin_inscripcion'])) : 'No definida'; ?></span>
                    </div>
                    <div class="date-item">
                        <strong>Estado</strong>
                        <span><?php echo $colegio['inscripciones_activas'] ? 'Activas' : 'Inactivas'; ?></span>
                    </div>
                </div>
            </div>

            <!-- Form -->
            <div class="form-section">
                <h3>
                    <i class="fas fa-edit"></i>
                    Configurar Fechas
                </h3>
                <form method="POST">
                    <input type="hidden" name="colegio_id" value="<?php echo $colegio['id']; ?>">
                    
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="fecha_inicio">
                                <i class="fas fa-calendar-plus"></i>
                                Fecha de Inicio
                            </label>
                            <input type="date" id="fecha_inicio" name="fecha_inicio" 
                                   value="<?php echo $colegio['fecha_inicio_inscripcion']; ?>">
                            <div id="fecha_inicio_status" style="font-size: 0.8rem; margin-top: 0.25rem;"></div>
                        </div>
                        
                        <div class="form-group">
                            <label for="fecha_fin">
                                <i class="fas fa-calendar-check"></i>
                                Fecha de Fin
                            </label>
                            <input type="date" id="fecha_fin" name="fecha_fin" 
                                   value="<?php echo $colegio['fecha_fin_inscripcion']; ?>">
                            <div id="fecha_fin_status" style="font-size: 0.8rem; margin-top: 0.25rem;"></div>
                        </div>
                    </div>
                    
                    <div class="form-group" style="margin-bottom: 1.5rem;">
                        <label for="estado_inscripcion" style="display: block; color: #374151; font-weight: 600; margin-bottom: 0.5rem; font-size: 0.9rem;">
                            <i class="fas fa-cog"></i>
                            Estado de Inscripciones
                        </label>
                        <?php
                        // Determinar el estado actual correctamente
                        $estado_actual_select = '';
                        $hoy = date('Y-m-d');
                        
                        if ($colegio['inscripciones_activas'] && $colegio['fecha_inicio_inscripcion'] && $colegio['fecha_fin_inscripcion']) {
                            if ($hoy >= $colegio['fecha_inicio_inscripcion'] && $hoy <= $colegio['fecha_fin_inscripcion']) {
                                $estado_actual_select = 'abiertas';
                            } elseif ($hoy < $colegio['fecha_inicio_inscripcion']) {
                                $estado_actual_select = 'pronto';
                            } else {
                                $estado_actual_select = 'cerradas';
                            }
                        } elseif (!$colegio['inscripciones_activas']) {
                            $estado_actual_select = 'cerradas';
                        } else {
                            $estado_actual_select = 'sin_fechas';
                        }
                        ?>
                        <select id="estado_inscripcion" name="estado_inscripcion" style="width: 100%; padding: 0.75rem 1rem; border: 2px solid #e2e8f0; border-radius: 8px; font-size: 1rem; transition: all 0.3s ease; background: white;" onchange="actualizarFechasSegunEstado()">
                            <option value="">Selecciona un estado</option>
                            <option value="abiertas" <?php echo ($estado_actual_select === 'abiertas') ? 'selected' : ''; ?>> Inscripciones Abiertas</option>
                            <option value="cerradas" <?php echo ($estado_actual_select === 'cerradas') ? 'selected' : ''; ?>> Inscripciones Cerradas</option>
                            <option value="pronto" <?php echo ($estado_actual_select === 'pronto') ? 'selected' : ''; ?>> Inscripciones Pronto</option>
                            <option value="sin_fechas" <?php echo ($estado_actual_select === 'sin_fechas') ? 'selected' : ''; ?>> Sin fechas definidas</option>
                        </select>
                        
                        <!-- Información sobre los estados -->
                        <div style="margin-top: 1rem; padding: 1rem; background: #f8fafc; border-radius: 8px; border-left: 4px solid #667eea;">
                            <h4 style="margin: 0 0 0.5rem 0; color: #374151; font-size: 0.9rem;">
                                <i class="fas fa-info-circle"></i> Información sobre los estados:
                            </h4>
                            <ul style="margin: 0; padding-left: 1.5rem; color: #64748b; font-size: 0.85rem;">
                                <li><strong> Inscripciones Abiertas:</strong> Los usuarios pueden inscribirse ahora</li>
                                <li><strong> Inscripciones Cerradas:</strong> Las inscripciones están desactivadas</li>
                                <li><strong> Inscripciones Pronto:</strong> Las inscripciones abrirán en una fecha futura</li>
                                <li><strong> Sin fechas definidas:</strong> No hay fechas configuradas</li>
                            </ul>
                        </div>
                    </div>
                    
                    <div class="checkbox-group">
                        <input type="checkbox" id="inscripciones_activas" name="inscripciones_activas" 
                               <?php echo $colegio['inscripciones_activas'] ? 'checked' : ''; ?>>
                        <label for="inscripciones_activas">
                            <i class="fas fa-toggle-on"></i>
                            Inscripciones Activas
                        </label>
                    </div>
                    
                    <button type="submit" class="btn-save">
                        <i class="fas fa-save"></i>
                        Guardar Cambios
                    </button>
                </form>
            </div>
        </div>
    </div>
    
    <script>
        // Función para actualizar fechas según el estado seleccionado
        function actualizarFechasSegunEstado() {
            const estadoSelect = document.getElementById('estado_inscripcion');
            const fechaInicio = document.getElementById('fecha_inicio');
            const fechaFin = document.getElementById('fecha_fin');
            const inscripcionesActivas = document.getElementById('inscripciones_activas');
            const hoy = new Date().toISOString().split('T')[0];
            
            switch(estadoSelect.value) {
                case 'abiertas':
                    // Si no hay fechas, establecer fechas por defecto (hoy hasta 30 días después)
                    if (!fechaInicio.value) {
                        fechaInicio.value = hoy;
                    }
                    if (!fechaFin.value) {
                        const fechaFinDefault = new Date();
                        fechaFinDefault.setDate(fechaFinDefault.getDate() + 30);
                        fechaFin.value = fechaFinDefault.toISOString().split('T')[0];
                    }
                    inscripcionesActivas.checked = true;
                    break;
                    
                case 'cerradas':
                    // Mantener fechas existentes pero desactivar inscripciones
                    inscripcionesActivas.checked = false;
                    break;
                    
                case 'pronto':
                    // Establecer fecha de inicio en el futuro (7 días desde hoy)
                    const fechaPronto = new Date();
                    fechaPronto.setDate(fechaPronto.getDate() + 7);
                    fechaInicio.value = fechaPronto.toISOString().split('T')[0];
                    
                    // Establecer fecha de fin 30 días después del inicio
                    const fechaFinPronto = new Date(fechaPronto);
                    fechaFinPronto.setDate(fechaFinPronto.getDate() + 30);
                    fechaFin.value = fechaFinPronto.toISOString().split('T')[0];
                    
                    inscripcionesActivas.checked = true;
                    break;
                    
                case 'sin_fechas':
                    // Limpiar fechas y desactivar inscripciones
                    fechaInicio.value = '';
                    fechaFin.value = '';
                    inscripcionesActivas.checked = false;
                    break;
            }
        }
    </script>
</body>
</html>