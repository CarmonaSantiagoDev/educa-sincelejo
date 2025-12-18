<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
require_once __DIR__ . '/../includes/functions.php';

// Asegurar codificación UTF-8
header('Content-Type: text/html; charset=UTF-8');
mb_internal_encoding('UTF-8');

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    echo '<p>ID de colegio no válido.</p>';
    exit;
}
$id = intval($_GET['id']);
$sql = "SELECT * FROM colegios WHERE id = ?";
$colegio = getRow($sql, [$id]);
if (!$colegio) {
    echo '<p>Colegio no encontrado.</p>';
    exit;
}
$mensaje = '';
// Definir variables para selects antes del HTML
$tipo = $colegio['tipo'] ?? '';
$jornada = $colegio['jornada'] ?? '';
$zona = $colegio['zona'] ?? '';
$calendario = $colegio['calendario'] ?? '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['actualizar_colegio'])) {
    $tipo = $_POST['tipo'] ?? $tipo;
    $jornada = $_POST['jornada'] ?? $jornada;
    $zona = $_POST['zona'] ?? $zona;
    $calendario = $_POST['calendario'] ?? $calendario;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['actualizar_colegio'])) {
    $nombre = trim($_POST['nombre'] ?? '');
    $direccion = trim($_POST['direccion'] ?? '');
    $telefono = trim($_POST['telefono'] ?? '');
    $activo = isset($_POST['activo']) ? 1 : 0;
    $destacado = isset($_POST['destacado']) ? 1 : 0;
    $inscripciones_activas = isset($_POST['inscripciones_activas']) ? 1 : 0;
    $fecha_inicio_inscripcion = !empty($_POST['fecha_inicio_inscripcion']) ? $_POST['fecha_inicio_inscripcion'] : null;
    $fecha_fin_inscripcion = !empty($_POST['fecha_fin_inscripcion']) ? $_POST['fecha_fin_inscripcion'] : null;
    $valor_matricula = isset($_POST['valor_matricula']) && $_POST['valor_matricula'] !== '' ? floatval($_POST['valor_matricula']) : null;
    $costo_mensual = isset($_POST['costo_mensual']) && $_POST['costo_mensual'] !== '' ? floatval($_POST['costo_mensual']) : null;
    // Procesar imagen
    $imagenPath = $colegio['imagen'];
    if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] === UPLOAD_ERR_OK) {
        $nombreArchivo = uniqid() . '_' . basename($_FILES['imagen']['name']);
        $rutaDestino = '../api/uploads/' . $nombreArchivo;
        if (move_uploaded_file($_FILES['imagen']['tmp_name'], $rutaDestino)) {
            $imagenPath = 'api/uploads/' . $nombreArchivo;
        }
    }
    if ($nombre === '') {
        $mensaje = '<div class="error">El nombre es obligatorio.</div>';
    } else {
        $sql = "UPDATE colegios SET nombre=?, direccion=?, telefono=?, tipo=?, jornada=?, zona=?, calendario=?, activo=?, destacado=?, inscripciones_activas=?, fecha_inicio_inscripcion=?, fecha_fin_inscripcion=?, imagen=?, valor_matricula=?, costo_mensual=? WHERE id=?";
        $ok = executeQuery($sql, [$nombre, $direccion, $telefono, $tipo, $jornada, $zona, $calendario, $activo, $destacado, $inscripciones_activas, $fecha_inicio_inscripcion, $fecha_fin_inscripcion, $imagenPath, $valor_matricula, $costo_mensual, $id]);
        if ($ok) {
            $mensaje = '<div class="success">Colegio actualizado correctamente. </div>';
            echo "<script>
                window.location.href = $1;
            </script>";
            $colegio['nombre'] = $nombre;
            $colegio['direccion'] = $direccion;
            $colegio['telefono'] = $telefono;
            $colegio['activo'] = $activo;
            $colegio['imagen'] = $imagenPath;
        } else {
            $mensaje = '<div class="error">Error al actualizar el colegio.</div>';
        }
    }
}

// Procesar actualización masiva de cupos
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['actualizar_cupos'])) {
    $cupos = $_POST['cupos'] ?? [];
    $errores = 0;
    
    foreach ($cupos as $grado => $data) {
        $etapa = $data['etapa'] ?? '';
        $disponibles = intval($data['cupos_disponibles'] ?? 0);
        $ocupados = intval($data['cupos_ocupados'] ?? 0);
        $total = intval($data['cupos_total'] ?? 0);
        
        if ($disponibles < 0 || $ocupados < 0 || $total < 0 || ($disponibles + $ocupados > $total)) {
            $errores++;
            continue;
        }
        
        // Verificar si existe el cupo para este grado
        $cupoExistente = getRow("SELECT id FROM cupos WHERE colegio_id = ? AND grado = ?", [$id, $grado]);
        
        if ($cupoExistente) {
            // Actualizar cupo existente
            executeQuery("UPDATE cupos SET etapa=?, cupos_disponibles=?, cupos_ocupados=?, cupos_total=?, fecha_actualizacion=NOW() WHERE colegio_id=? AND grado=?", 
                [$etapa, $disponibles, $ocupados, $total, $id, $grado]);
        } else {
            // Crear nuevo cupo
            executeQuery("INSERT INTO cupos (colegio_id, etapa, grado, cupos_disponibles, cupos_ocupados, cupos_total, fecha_actualizacion) VALUES (?, ?, ?, ?, ?, ?, NOW())", 
                [$id, $etapa, $disponibles, $ocupados, $total, $grado]);
        }
    }
    
    if ($errores === 0) {
        $mensaje = '<div class="success">Cupos actualizados correctamente. </div>';
        echo "<script>
            setTimeout(function() {
                window.location.reload();
            }, 2000);
        </script>";
    } else {
        $mensaje = '<div class="error">Algunos cupos no se actualizaron por datos inválidos.</div>';
    }
}

// Definir todos los grados estándar organizados por etapa
$grados_estandar = [
    'Preescolar' => ['Transición', '1'],
    'Primaria' => ['2', '3', '4', '5', '6'],
    'Secundaria' => ['7', '8', '9', '10', '11']
];

// Obtener cupos existentes del colegio
$cupos_existentes = getCuposColegio($id);
$cupos_por_grado = [];
foreach ($cupos_existentes as $cupo) {
    $cupos_por_grado[$cupo['grado']] = $cupo;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <title>Editar Colegio</title>
    <link rel="icon" href="../matricula.ico" type="image/x-icon">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            min-height: 100vh;
            margin: 0;
            padding: 0;
            background: linear-gradient(135deg, #233554 0%, #3b5998 100%);
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
        }
        h1 {
            text-align: center;
            color: #fff;
            font-size: 2.3rem;
            font-weight: 700;
            margin-top: 2rem;
            margin-bottom: 2rem;
            letter-spacing: 1px;
            text-shadow: 0 2px 8px rgba(0,0,0,0.12);
        }
        .form-edit {
            max-width: 430px;
            margin: 2rem auto;
            background: #fff;
            padding: 2.5rem 2rem 2rem 2rem;
            border-radius: 1.2rem;
            box-shadow: 0 8px 32px rgba(0,0,0,0.13);
            border: 1px solid #e5e7eb;
        }
        .form-edit label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: #1e293b;
            font-size: 1rem;
        }
        .form-edit input[type="text"],
        .form-edit input[type="tel"],
        .form-edit select {
            width: 100%;
            padding: 0.85rem;
            margin-bottom: 1.1rem;
            border: 2px solid #e5e7eb;
            border-radius: 0.7rem;
            font-size: 1rem;
            background: #f8fafc;
            transition: border-color 0.2s;
        }
        .form-edit input[type="text"]:focus,
        .form-edit input[type="tel"]:focus,
        .form-edit select:focus {
            border-color: #2563eb;
            outline: none;
        }
        .form-edit input[type="checkbox"] {
            margin-right: 0.5rem;
        }
        .form-edit button {
            background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);
            color: #fff;
            border: none;
            padding: 0.9rem 2rem;
            border-radius: 0.7rem;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            margin-top: 0.5rem;
            box-shadow: 0 2px 8px rgba(37,99,235,0.10);
            transition: background 0.2s, transform 0.2s;
        }
        .form-edit button:hover {
            background: linear-gradient(135deg, #1d4ed8 0%, #2563eb 100%);
            transform: translateY(-2px) scale(1.03);
        }
        
        /* Estilos para campos de fecha */
        .form-edit input[type="date"]:focus {
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
            transform: translateY(-1px);
        }
        
        .form-edit input[type="date"]:hover {
            border-color: #1d4ed8;
            box-shadow: 0 4px 12px rgba(14, 165, 233, 0.15);
        }
        
        /* Animación para el checkbox */
        .form-edit input[type="checkbox"]:checked {
            animation: pulse 0.3s ease-in-out;
        }
        
        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.1); }
            100% { transform: scale(1); }
        }
        .success { color: #16a34a; margin-bottom: 1rem; font-weight: 600; }
        .error { color: #dc2626; margin-bottom: 1rem; font-weight: 600; }
        .volver { display: block; margin: 1rem auto 0; text-align: center; color: #2563eb; text-decoration: none; font-weight: 600; }
        .form-edit img {
            display: block;
            margin: 1.2rem auto 0.5rem auto;
            max-width: 220px;
            border-radius: 1rem;
            box-shadow: 0 2px 12px rgba(0,0,0,0.10);
        }
        /* Sección de cupos */
        .cupos-section {
            max-width: 950px;
            margin: 2.5rem auto 2rem auto;
            background: #f8fafc;
            border-radius: 1.2rem;
            box-shadow: 0 4px 24px rgba(0,0,0,0.10);
            padding: 2rem 2rem 2.5rem 2rem;
            border: 1px solid #e5e7eb;
        }
        .cupos-section h2 {
            color: #1e293b;
            font-size: 1.4rem;
            font-weight: 700;
            margin-bottom: 1.5rem;
            text-align: center;
        }
        .cupos-section table {
            width: 100%;
            border-collapse: collapse;
            background: #fff;
            border-radius: 0.7rem;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0,0,0,0.04);
        }
        .cupos-section th, .cupos-section td {
            padding: 0.85rem;
            border: 1px solid #e2e8f0;
            text-align: center;
        }
        .cupos-section th {
            background: #e0e7ef;
            color: #1e293b;
            font-weight: 700;
        }
        .cupos-section input[type="number"] {
            width: 80px;
            padding: 0.4rem;
            border: 1px solid #d1d5db;
            border-radius: 0.4rem;
            background: #f1f5f9;
        }
        .cupos-section button {
            margin-top: 1.2rem;
            background: linear-gradient(135deg, #059669 0%, #16a34a 100%);
            color: #fff;
            border: none;
            padding: 0.8rem 1.7rem;
            border-radius: 0.7rem;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            box-shadow: 0 2px 8px rgba(22,163,74,0.10);
            transition: background 0.2s, transform 0.2s;
        }
        .cupos-section button:hover {
            background: linear-gradient(135deg, #16a34a 0%, #059669 100%);
            transform: translateY(-2px) scale(1.03);
        }
    </style>
</head>
<body>
    <h1>Editar Colegio</h1>
    <div class="form-edit">
        <?php echo $mensaje; ?>
        <form method="post" enctype="multipart/form-data">
            <label for="nombre">Nombre del colegio *</label>
            <input type="text" name="nombre" id="nombre" maxlength="100" required value="<?php echo htmlspecialchars($colegio['nombre']); ?>">
            <label for="direccion">Dirección</label>
            <input type="text" name="direccion" id="direccion" maxlength="150" value="<?php echo htmlspecialchars($colegio['direccion']); ?>">
            <label for="telefono">Teléfono</label>
            <input type="tel" name="telefono" id="telefono" maxlength="20" value="<?php echo htmlspecialchars($colegio['telefono']); ?>">
            <label for="tipo">Tipo</label>
            <select name="tipo" id="tipo">
                <option value="">Seleccione...</option>
                <option value="publico" <?php if(strtolower($tipo)=='publico') echo 'selected'; ?>>Público</option>
                <option value="privado" <?php if(strtolower($tipo)=='privado') echo 'selected'; ?>>Privado</option>
                <option value="oficial" <?php if(strtolower($tipo)=='oficial') echo 'selected'; ?>>Oficial</option>
            </select>
            <label for="jornada">Jornada</label>
            <select name="jornada" id="jornada">
                <option value="">Seleccione...</option>
                <option value="mañana" <?php if(strtolower($jornada)=='mañana') echo 'selected'; ?>>Mañana</option>
                <option value="tarde" <?php if(strtolower($jornada)=='tarde') echo 'selected'; ?>>Tarde</option>
                <option value="unica" <?php if(strtolower($jornada)=='unica') echo 'selected'; ?>>Única</option>
                <option value="completa" <?php if(strtolower($jornada)=='completa') echo 'selected'; ?>>Completa</option>
            </select>
            <label for="calendario">Calendario</label>
            <select name="calendario" id="calendario">
                <option value="">Seleccione...</option>
                <option value="A" <?php if(strtoupper($calendario)=='A') echo 'selected'; ?>>A</option>
                <option value="B" <?php if(strtoupper($calendario)=='B') echo 'selected'; ?>>B</option>
            </select>
            <label for="imagen">Imagen del colegio</label>
            <input type="file" name="imagen" id="imagen" accept="image/*">
            <?php if (!empty($colegio['imagen'])): ?>
                <div style="margin-bottom:1rem;">
                    <img src="../<?php echo htmlspecialchars($colegio['imagen']); ?>" alt="Imagen actual" style="max-width:200px;">
                </div>
            <?php endif; ?>
            <label><input type="checkbox" name="activo" <?php if ($colegio['activo']) echo 'checked'; ?>> Activo</label>
            <label><input type="checkbox" name="destacado" <?php if ($colegio['destacado']) echo 'checked'; ?>> Destacado (aparece en página principal)</label>
            
            <!-- Configuración de Inscripciones -->
            <div style="margin-top: 1.5rem;">
                <label style="font-size: 1.1rem; color: #1e293b; margin-bottom: 1rem; display: block;">
                    <i class="fas fa-calendar-alt" style="color: #2563eb; margin-right: 0.5rem;"></i>
                    Configuración de Inscripciones
                </label>
                
                <div style="background: #f8fafc; padding: 1rem; border-radius: 0.7rem; border: 1px solid #e2e8f0; margin-bottom: 1.5rem;">
                    <label style="display: flex; align-items: center; gap: 0.5rem; font-weight: 600; color: #374151;">
                        <input type="checkbox" name="inscripciones_activas" <?php if ($colegio['inscripciones_activas'] ?? 1) echo 'checked'; ?> style="width: 18px; height: 18px; accent-color: #2563eb;">
                        <i class="fas fa-toggle-on" style="color: #16a34a;"></i>
                        Inscripciones activas
                    </label>
                </div>
            </div>
            
            <!-- Campos de fechas de inscripción -->
            <div style="background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%); padding: 1.5rem; border-radius: 1rem; border: 1px solid #0ea5e9; margin-bottom: 1.5rem;">
                <div style="margin-bottom: 1rem;">
                    <label for="fecha_inicio_inscripcion" style="color: #0c4a6e; font-weight: 700; margin-bottom: 0.8rem; display: block;">
                        <i class="fas fa-play-circle" style="color: #16a34a; margin-right: 0.5rem;"></i>
                        Fecha de inicio de inscripciones
                    </label>
                    <div style="position: relative;">
                        <input type="date" name="fecha_inicio_inscripcion" id="fecha_inicio_inscripcion" 
                               value="<?php echo htmlspecialchars($colegio['fecha_inicio_inscripcion'] ?? ''); ?>"
                               style="width: 100%; padding: 0.8rem 1rem; border: 2px solid #0ea5e9; border-radius: 0.7rem; font-size: 1rem; background: #fff; outline: none; transition: all 0.3s ease; box-shadow: 0 2px 8px rgba(14, 165, 233, 0.1);">
                        <div style="position: absolute; right: 1rem; top: 50%; transform: translateY(-50%); color: #0ea5e9; pointer-events: none;">
                            <i class="fas fa-calendar-day"></i>
                        </div>
                    </div>
                </div>
                <div>
                    <label for="fecha_fin_inscripcion" style="color: #0c4a6e; font-weight: 700; margin-bottom: 0.8rem; display: block;">
                        <i class="fas fa-stop-circle" style="color: #dc2626; margin-right: 0.5rem;"></i>
                        Fecha de fin de inscripciones
                    </label>
                    <div style="position: relative;">
                        <input type="date" name="fecha_fin_inscripcion" id="fecha_fin_inscripcion" 
                               value="<?php echo htmlspecialchars($colegio['fecha_fin_inscripcion'] ?? ''); ?>"
                               style="width: 100%; padding: 0.8rem 1rem; border: 2px solid #0ea5e9; border-radius: 0.7rem; font-size: 1rem; background: #fff; outline: none; transition: all 0.3s ease; box-shadow: 0 2px 8px rgba(14, 165, 233, 0.1);">
                        <div style="position: absolute; right: 1rem; top: 50%; transform: translateY(-50%); color: #0ea5e9; pointer-events: none;">
                            <i class="fas fa-calendar-day"></i>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Campos de costos para colegios privados -->
            <div id="campos-costos" style="display: <?php echo ($colegio['tipo'] === 'privado') ? 'block' : 'none'; ?>;">
                <div style="margin-top: 1rem;">
                    <label for="valor_matricula">Valor de la Matrícula ($)</label>
                    <input type="number" name="valor_matricula" id="valor_matricula" min="0" step="0.01" placeholder="0.00" value="<?php echo htmlspecialchars($colegio['valor_matricula'] ?? ''); ?>">
                </div>
                <div style="margin-top: 1rem;">
                    <label for="costo_mensual">Costo Mensual ($)</label>
                    <input type="number" name="costo_mensual" id="costo_mensual" min="0" step="0.01" placeholder="0.00" value="<?php echo htmlspecialchars($colegio['costo_mensual'] ?? ''); ?>">
                </div>
            </div>
            
            <button type="submit" name="actualizar_colegio">Guardar Cambios</button>
        </form>
        <a class="volver" href="colegios.php">&larr; Volver a la lista de colegios</a>
    </div>
    
    <script>
        // Mostrar/ocultar campos de costos según el tipo de colegio
        document.getElementById('tipo').addEventListener('change', function() {
            const camposCostos = document.getElementById('campos-costos');
            if (this.value === 'privado') {
                camposCostos.style.display = 'block';
            } else {
                camposCostos.style.display = 'none';
                // Limpiar campos cuando no es privado
                document.getElementById('valor_matricula').value = '';
                document.getElementById('costo_mensual').value = '';
            }
        });
        
        
    </script>
</body>
</html> 



