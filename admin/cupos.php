<?php
session_start();
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['user_role'], ['admin_secretaria', 'admin_colegio'])) {
    header('Location: login.php');
    exit;
}
require_once __DIR__ . '/../includes/functions.php';

// Obtener colegios para el filtro (solo para admin_secretaria)
$colegios = [];
if ($_SESSION['user_role'] === 'admin_secretaria') {
    $colegios = getColegios();
}

// Obtener cupos según el rol y filtros
$filtro_colegio = $_GET['colegio'] ?? '';
$filtro_etapa = $_GET['etapa'] ?? '';
$filtro_grado = $_GET['grado'] ?? '';

if ($_SESSION['user_role'] === 'admin_secretaria') {
    $sql = "SELECT c.id, c.colegio_id, c.etapa, c.grado, c.cupos_disponibles, c.cupos_ocupados, c.cupos_total, c.fecha_actualizacion, co.nombre as colegio_nombre
            FROM cupos c
            JOIN colegios co ON c.colegio_id = co.id
            WHERE co.activo = 1";
    $params = [];
    
    if ($filtro_colegio) {
        $sql .= " AND c.colegio_id = ?";
        $params[] = $filtro_colegio;
    }
    if ($filtro_etapa) {
        $sql .= " AND c.etapa = ?";
        $params[] = $filtro_etapa;
    }
    if ($filtro_grado) {
        $sql .= " AND c.grado = ?";
        $params[] = $filtro_grado;
    }
    
    $sql .= " ORDER BY co.nombre, c.etapa, c.grado";
    $cupos = getRows($sql, $params);
} else {
    // admin_colegio solo ve cupos de su colegio
    $sql = "SELECT c.id, c.colegio_id, c.etapa, c.grado, c.cupos_disponibles, c.cupos_ocupados, c.cupos_total, c.fecha_actualizacion, co.nombre as colegio_nombre
            FROM cupos c
            JOIN colegios co ON c.colegio_id = co.id
            WHERE co.activo = 1 AND c.colegio_id = ?";
    $params = [$_SESSION['colegio_id']];
    
    if ($filtro_etapa) {
        $sql .= " AND c.etapa = ?";
        $params[] = $filtro_etapa;
    }
    if ($filtro_grado) {
        $sql .= " AND c.grado = ?";
        $params[] = $filtro_grado;
    }
    
    $sql .= " ORDER BY c.etapa, c.grado";
    $cupos = getRows($sql, $params);
}

// Definir grados estándar (mover esto antes del guardado masivo)
$grados_estandar = [
    'Preescolar' => ['Transición', '1'],
    'Primaria' => ['2', '3', '4', '5', '6'],
    'Secundaria' => ['7', '8', '9', '10', '11']
];
// Procesar actualización masiva de cupos por colegio
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['actualizar_cupos_masivo']) && isset($_POST['colegio_id_masivo'])) {
    $colegio_id_masivo = intval($_POST['colegio_id_masivo']);
    $cupos = $_POST['cupos'] ?? [];
    $errores = 0;
    // Mapear grado a etapa para asegurar que siempre se guarde la etapa correcta
    $grado_a_etapa = [];
    foreach ($grados_estandar as $etapa => $grados) {
        foreach ($grados as $grado) {
            $grado_a_etapa[$grado] = $etapa;
        }
    }
    foreach ($cupos as $grado => $data) {
        // Usar la etapa correcta según el grado
        $etapa = $grado_a_etapa[$grado] ?? ($data['etapa'] ?? '');
        $total = intval($data['cupos_total'] ?? 0);
        
        if ($total < 0) {
            $errores++;
            continue;
        }
        
        // Contar preinscripciones aprobadas para este grado
        $sql_aprobadas = "SELECT COUNT(*) as aprobadas FROM preinscripciones WHERE colegio_id = ? AND grado = ? AND estado = 'aprobada'";
        $resultado = getRow($sql_aprobadas, [$colegio_id_masivo, $grado]);
        $ocupados = intval($resultado['aprobadas']);
        
        // Calcular disponibles automáticamente
        $disponibles = max(0, $total - $ocupados);
        
        $cupoExistente = getRow("SELECT id FROM cupos WHERE colegio_id = ? AND grado = ?", [$colegio_id_masivo, $grado]);
        if ($cupoExistente) {
            executeQuery("UPDATE cupos SET etapa=?, cupos_disponibles=?, cupos_ocupados=?, cupos_total=?, fecha_actualizacion=NOW() WHERE colegio_id=? AND grado= ?", [$etapa, $disponibles, $ocupados, $total, $colegio_id_masivo, $grado]);
        } else {
            executeQuery("INSERT INTO cupos (colegio_id, etapa, grado, cupos_disponibles, cupos_ocupados, cupos_total, fecha_actualizacion) VALUES (?, ?, ?, ?, ?, ?, NOW())", [$colegio_id_masivo, $etapa, $grado, $disponibles, $ocupados, $total]);
        }
    }
    if ($errores === 0) {
        echo '<div class="success-message">✓ Cupos actualizados correctamente</div>';
    } else {
        echo '<div class="error-message">✗ Algunos cupos no se actualizaron por datos inválidos</div>';
    }
}

// Si hay colegio seleccionado, obtener sus cupos existentes y calcular automáticamente
$cupos_por_grado = [];
if ($filtro_colegio) {
    $cupos_existentes = getCuposColegio($filtro_colegio, null, $filtro_etapa);
    foreach ($cupos_existentes as $cupo) {
        // Contar preinscripciones aprobadas para este grado
        $sql_aprobadas = "SELECT COUNT(*) as aprobadas FROM preinscripciones WHERE colegio_id = ? AND grado = ? AND estado = 'aprobada'";
        $resultado = getRow($sql_aprobadas, [$filtro_colegio, $cupo['grado']]);
        $ocupados = intval($resultado['aprobadas']);
        
        // Calcular disponibles automáticamente
        $disponibles = max(0, $cupo['cupos_total'] - $ocupados);
        
        $cupos_por_grado[$cupo['grado']] = [
            'cupos_disponibles' => $disponibles,
            'cupos_ocupados' => $ocupados,
            'cupos_total' => $cupo['cupos_total']
        ];
    }
}

// Después de guardar, actualizar los cupos_por_grado con los valores guardados
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['actualizar_cupos_masivo']) && isset($_POST['colegio_id_masivo'])) {
    $colegio_id_masivo = intval($_POST['colegio_id_masivo']);
    $cupos_post = $_POST['cupos'] ?? [];
    
    // Actualizar cupos_por_grado con los valores del POST para mantenerlos en el formulario
    foreach ($cupos_post as $grado => $data) {
        $cupos_por_grado[$grado] = [
            'cupos_disponibles' => intval($data['cupos_disponibles'] ?? 0),
            'cupos_ocupados' => intval($data['cupos_ocupados'] ?? 0),
            'cupos_total' => intval($data['cupos_total'] ?? 0)
        ];
    }
}

// Manejar creación de nuevo cupo
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['crear_cupo'])) {
    $colegio_id = intval($_POST['colegio_id']);
    $etapa = cleanInput($_POST['etapa']);
    $grado = cleanInput($_POST['grado']);
    $cupos_total = intval($_POST['cupos_total']);
    
    // Validar permisos
    if ($_SESSION['user_role'] === 'admin_colegio' && $colegio_id !== $_SESSION['colegio_id']) {
        $mensaje_error = 'No tienes permisos para crear cupos en este colegio.';
    } elseif (empty($etapa) || empty($grado)) {
        $mensaje_error = 'Etapa y grado son obligatorios.';
    } elseif ($cupos_total < 0) {
        $mensaje_error = 'Los cupos totales no pueden ser negativos.';
    } else {
        // Verificar si ya existe
        $existe = getRow("SELECT id FROM cupos WHERE colegio_id = ? AND grado = ?", [$colegio_id, $grado]);
        if ($existe) {
            $mensaje_error = 'Ya existe un cupo para este colegio y grado.';
        } else {
            $sql = "INSERT INTO cupos (colegio_id, etapa, grado, cupos_disponibles, cupos_ocupados, cupos_total, fecha_actualizacion) 
                    VALUES (?, ?, ?, ?, ?, ?, NOW())";
            $ok = executeQuery($sql, [$colegio_id, $etapa, $grado, $cupos_total, 0, $cupos_total]);
            if ($ok) {
                $mensaje_exito = 'Cupo creado correctamente.';
                // Recargar los cupos
                header("Location: " . $_SERVER['PHP_SELF'] . "?" . http_build_query($_GET));
                exit;
            } else {
                $mensaje_error = 'Error al crear el cupo.';
            }
        }
    }
}

// Manejar eliminación de cupo
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['eliminar_cupo'])) {
    $cupo_id = intval($_POST['cupo_id']);
    
    // Obtener el cupo para verificar permisos
    $cupo = getRow("SELECT colegio_id FROM cupos WHERE id = ?", [$cupo_id]);
    if (!$cupo) {
        $mensaje_error = 'Cupo no encontrado.';
    } elseif ($_SESSION['user_role'] === 'admin_colegio' && $cupo['colegio_id'] !== $_SESSION['colegio_id']) {
        $mensaje_error = 'No tienes permisos para eliminar este cupo.';
    } else {
        $ok = executeQuery("DELETE FROM cupos WHERE id = ?", [$cupo_id]);
        if ($ok) {
            $mensaje_exito = 'Cupo eliminado correctamente.';
            // Recargar los cupos
            header("Location: " . $_SERVER['PHP_SELF'] . "?" . http_build_query($_GET));
            exit;
        } else {
            $mensaje_error = 'Error al eliminar el cupo.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Gestión de Cupos</title>
    <link rel="icon" href="../matricula.ico" type="image/x-icon">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/admin.css?v=<?php echo time(); ?>">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .cupos-readonly {
            background-color: #f3f4f6;
            color: #6b7280;
            border-color: #e5e7eb;
            cursor: not-allowed;
        }
        .cupos-input {
            width: 100px;
            text-align: center;
        }
    </style>
</head>
<body>
    <!-- Loader global -->
    <div id="global-loader" class="global-loader">
        <div class="loader-animation">
            <span></span><span></span><span></span><span></span>
        </div>
    </div>
    
    <script>
    // Ocultar loader al cargar la página
    function hideLoader() {
        var loader = document.getElementById('global-loader');
        if (loader) loader.classList.add('hide');
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', hideLoader);
    } else {
        hideLoader();
    }
    
    window.addEventListener('load', hideLoader);
    setTimeout(hideLoader, 1000);

    // Loader básico para navegación
    function showLoader() {
        var loader = document.getElementById('global-loader');
        if (loader) loader.classList.remove('hide');
        setTimeout(hideLoader, 4000); 
    }
    
    // Solo para logout y forms
    document.addEventListener('DOMContentLoaded', function() {
        var logoutBtn = document.querySelector('a.logout-btn');
        if(logoutBtn) logoutBtn.addEventListener('click', showLoader);
    });
    </script>

    <h1>Gestión de Cupos</h1>
    
    <!-- Mostrar mensajes de éxito/error -->
    <?php if (isset($mensaje_exito)): ?>
        <div class="success-message">
            <i class="fas fa-check-circle"></i> <?php echo $mensaje_exito; ?>
        </div>
    <?php endif; ?>
    
    <?php if (isset($mensaje_error)): ?>
        <div class="error-message">
            <i class="fas fa-exclamation-triangle"></i> <?php echo $mensaje_error; ?>
        </div>
    <?php endif; ?>

    <div style="display:flex;justify-content:flex-end;align-items:center;gap:1rem;margin-bottom:2rem;">
        <a href="dashboard.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Ir al Dashboard
        </a>
    </div>

    <?php if ($_SESSION['user_role'] === 'admin_secretaria'): ?>
    <div class="filtros-container">
        <h2 style="color:var(--text-dark); margin-bottom: 1.5rem;"><i class="fas fa-filter"></i> Filtros de Búsqueda</h2>
        <form method="GET" class="filtros-form">
            <div>
                <label for="colegio">Colegio:</label>
                <select name="colegio" id="colegio" class="form-select" onchange="this.form.submit()">
                    <option value="">-- Seleccionar colegio --</option>
                    <?php foreach ($colegios as $colegio): ?>
                        <option value="<?php echo $colegio['id']; ?>" <?php echo ($filtro_colegio == $colegio['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($colegio['nombre']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </form>
    </div>
    <?php elseif ($_SESSION['user_role'] === 'admin_colegio'): ?>
        <?php 
        $colegio_info = getRow("SELECT nombre FROM colegios WHERE id = ?", [$_SESSION['colegio_id']]); 
        $filtro_colegio = $_SESSION['colegio_id'];
        ?>
        <div class="info-message">
            <i class="fas fa-school"></i> Gestionando cupos para: <strong><?php echo htmlspecialchars($colegio_info['nombre']); ?></strong>
        </div>
    <?php endif; ?>

    <?php if ($filtro_colegio): 
        // Lógica para mostrar y calcular cupos
        $grados_estandar = [
            'Preescolar' => ['Transición'],
            'Primaria' => ['1', '2', '3', '4', '5'],
            'Secundaria' => ['6', '7', '8', '9', '10', '11']
        ];
        
        $cupos_db = getRows("SELECT * FROM cupos WHERE colegio_id = ?", [$filtro_colegio]);
        $cupos_map = [];
        foreach ($cupos_db as $c) {
            $cupos_map[$c['grado']] = $c;
        }
    ?>
        <div class="filtros-container">
             <div class="info-message">
                <i class="fas fa-info-circle"></i> 
                <strong>Sistema automático:</strong> Los cupos disponibles se calculan como (Total - Ocupados). Ocupados se basa en las preinscripciones aprobadas en el sistema.
            </div>

            <form method="post">
                <input type="hidden" name="actualizar_cupos_masivo" value="1">
                <input type="hidden" name="colegio_id_masivo" value="<?php echo intval($filtro_colegio); ?>">
                
                <table class="cupos-table">
                    <thead>
                        <tr>
                            <th>Etapa</th>
                            <th>Grado</th>
                            <th>Cupos Totales (Editable)</th>
                            <th>Ocupados (Automático)</th>
                            <th>Disponibles (Automático)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($grados_estandar as $etapa => $grados): ?>
                            <?php foreach ($grados as $grado): 
                                $datos = $cupos_map[$grado] ?? ['cupos_total' => 0, 'cupos_ocupados' => 0, 'cupos_disponibles' => 0];
                                
                                // Recalcular ocupados en tiempo real para mostrar dato fresco
                                $sql_aprobadas = "SELECT COUNT(*) as aprobadas FROM preinscripciones WHERE colegio_id = ? AND grado = ? AND estado = 'aprobada'";
                                $res_aprob = getRow($sql_aprobadas, [$filtro_colegio, $grado]);
                                $ocupados_real = intval($res_aprob['aprobadas']);
                                $total_actual = intval($datos['cupos_total']);
                                $disponibles_real = max(0, $total_actual - $ocupados_real);
                            ?>
                            <tr>
                                <td><?php echo $etapa; ?></td>
                                <td><strong><?php echo $grado; ?>°</strong></td>
                                <td>
                                    <input type="hidden" name="cupos[<?php echo $grado; ?>][etapa]" value="<?php echo $etapa; ?>">
                                    <input type="number" 
                                           name="cupos[<?php echo $grado; ?>][cupos_total]" 
                                           class="form-control cupos-input" 
                                           min="0" 
                                           value="<?php echo $total_actual; ?>"
                                           style="border: 2px solid var(--primary); font-weight: bold;">
                                </td>
                                <td>
                                    <input type="text" 
                                           class="form-control cupos-input cupos-readonly" 
                                           value="<?php echo $ocupados_real; ?>" 
                                           readonly>
                                </td>
                                <td>
                                    <input type="text" 
                                           class="form-control cupos-input cupos-readonly" 
                                           value="<?php echo $disponibles_real; ?>" 
                                           readonly 
                                           style="color: <?php echo $disponibles_real > 0 ? 'var(--success)' : 'var(--danger)'; ?>; font-weight: bold;">
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                
                <div style="margin-top: 2rem; text-align: right;">
                    <button type="submit" class="btn btn-primary btn-lg">
                        <i class="fas fa-save"></i> Guardar Cambios
                    </button>
                </div>
            </form>
        </div>
    <?php else: ?>
        <div class="empty-state" style="text-align: center; padding: 3rem; background: white; border-radius: 1rem; box-shadow: var(--shadow);">
            <i class="fas fa-school" style="font-size: 4rem; color: #cbd5e1; margin-bottom: 1rem;"></i>
            <h3 style="color: #64748b;">Seleccione un colegio para gestionar sus cupos</h3>
        </div>
    <?php endif; ?>

</body>
</html>
