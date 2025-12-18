<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
require_once __DIR__ . '/../includes/functions.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    echo '<p>ID de cupo no válido.</p>';
    exit;
}
$id = intval($_GET['id']);

// Obtener datos actuales del cupo
$sql = "SELECT c.*, co.nombre as colegio_nombre FROM cupos c JOIN colegios co ON c.colegio_id = co.id WHERE c.id = ?";
$cupo = getRow($sql, [$id]);
if (!$cupo) {
    echo '<p>Cupo no encontrado.</p>';
    exit;
}

$mensaje = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $cupos_disponibles = intval($_POST['cupos_disponibles']);
    $cupos_ocupados = intval($_POST['cupos_ocupados']);
    $cupos_total = intval($_POST['cupos_total']);
    $etapa = $_POST['etapa'] ?? '';
    $grado = $_POST['grado'] ?? '';
    if ($cupos_disponibles < 0 || $cupos_ocupados < 0 || $cupos_total < 0) {
        $mensaje = '<div class="error">Los valores no pueden ser negativos.</div>';
    } elseif ($cupos_disponibles + $cupos_ocupados > $cupos_total) {
        $mensaje = '<div class="error">La suma de disponibles y ocupados no puede superar el total.</div>';
    } else {
        $sql = "UPDATE cupos SET etapa=?, grado=?, cupos_disponibles=?, cupos_ocupados=?, cupos_total=?, fecha_actualizacion=NOW() WHERE id=?";
        $ok = executeQuery($sql, [$etapa, $grado, $cupos_disponibles, $cupos_ocupados, $cupos_total, $id]);
        if ($ok) {
            $mensaje = '<div class="success">Cupo actualizado correctamente. </div>';
            echo "<script>
                window.location.href = $1;
            </script>";
            $cupo['etapa'] = $etapa;
            $cupo['grado'] = $grado;
            $cupo['cupos_disponibles'] = $cupos_disponibles;
            $cupo['cupos_ocupados'] = $cupos_ocupados;
            $cupo['cupos_total'] = $cupos_total;
            $cupo['fecha_actualizacion'] = date('Y-m-d H:i:s');
        } else {
            $mensaje = '<div class="error">Error al actualizar el cupo.</div>';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Editar Cupo</title>
    <link rel="icon" href="../matricula.ico" type="image/x-icon">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/admin.css?v=<?php echo time(); ?>">
    <style>
        .form-edit {
            max-width: 400px;
            margin: 2rem auto;
            background: #fff;
            padding: 2rem;
            border-radius: 1rem;
            box-shadow: 0 2px 8px rgba(0,0,0,0.07);
        }
        .form-edit label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
        }
        .form-edit input[type="number"] {
            width: 100%;
            padding: 0.5rem;
            margin-bottom: 1rem;
            border: 1px solid #cbd5e1;
            border-radius: 0.4rem;
        }
        .form-edit button {
            background: #2563eb;
            color: #fff;
            border: none;
            padding: 0.7rem 1.5rem;
            border-radius: 0.4rem;
            font-size: 1rem;
            cursor: pointer;
        }
        .form-edit button:hover {
            background: #1d4ed8;
        }
        .success { color: #16a34a; margin-bottom: 1rem; }
        .error { color: #dc2626; margin-bottom: 1rem; }
        .volver { display: block; margin: 1rem auto 0; text-align: center; color: #2563eb; text-decoration: none; }
    </style>
</head>
<body>
    <!-- Loader global -->
    <div id="global-loader" class="global-loader">
        <div class="loader-animation">
            <span></span><span></span><span></span><span></span>
        </div>
    </div>
    
    <h1>Editar Cupo</h1>
    <div style="display:flex;justify-content:flex-end;align-items:center;gap:1rem;margin-bottom:2rem;">
        <a href="dashboard.php" class="btn-action" style="background:#2563eb;color:#fff;padding:0.5rem 1.2rem;border-radius:0.4rem;text-decoration:none;font-weight:700;display:inline-block;min-width:160px;text-align:center;">Ir al Dashboard</a>
    </div>
    <div class="form-edit">
        <?php echo $mensaje; ?>
        <form method="post">
            <label>Colegio</label>
            <div style="margin-bottom:1rem;"><strong><?php echo htmlspecialchars($cupo['colegio_nombre']); ?></strong></div>
            <label for="etapa">Etapa</label>
            <select name="etapa" id="etapa" required onchange="actualizarGrados()">
                <option value="">Seleccione etapa...</option>
                <option value="Preescolar" <?php if(($cupo['etapa']??'')=='Preescolar') echo 'selected'; ?>>Preescolar</option>
                <option value="Primaria" <?php if(($cupo['etapa']??'')=='Primaria') echo 'selected'; ?>>Primaria</option>
                <option value="Secundaria" <?php if(($cupo['etapa']??'')=='Secundaria') echo 'selected'; ?>>Secundaria</option>
            </select>
            <label for="grado">Grado</label>
            <select name="grado" id="grado" required>
                <!-- Opciones de grado se llenan por JS -->
            </select>
            <label for="cupos_disponibles">Cupos Disponibles</label>
            <input type="number" name="cupos_disponibles" id="cupos_disponibles" min="0" value="<?php echo $cupo['cupos_disponibles']; ?>" required>
            <label for="cupos_ocupados">Cupos Ocupados</label>
            <input type="number" name="cupos_ocupados" id="cupos_ocupados" min="0" value="<?php echo $cupo['cupos_ocupados']; ?>" required>
            <label for="cupos_total">Cupos Totales</label>
            <input type="number" name="cupos_total" id="cupos_total" min="0" value="<?php echo $cupo['cupos_total']; ?>" required>
            <button type="submit">Guardar Cambios</button>
        </form>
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

        // LÃ³gica dependiente de grados por etapa
        const gradosPorEtapa = {
            'Preescolar': ['TransiciÃ³n', '1'],
            'Primaria': ['2', '3', '4', '5', '6'],
            'Secundaria': ['7', '8', '9', '10', '11']
        };
        function actualizarGrados() {
            const etapa = document.getElementById('etapa').value;
            const gradoSel = document.getElementById('grado');
            gradoSel.innerHTML = '<option value="">Seleccione grado...</option>';
            if (gradosPorEtapa[etapa]) {
                gradosPorEtapa[etapa].forEach(function(grado) {
                    const opt = document.createElement('option');
                    opt.value = grado;
                    opt.textContent = grado;
                    if (grado == '<?php echo addslashes($cupo['grado']); ?>') opt.selected = true;
                    gradoSel.appendChild(opt);
                });
            }
        }
        document.addEventListener('DOMContentLoaded', actualizarGrados);
        </script>
        <a class="volver" href="cupos.php">&larr; Volver a la lista de cupos</a>
    </div>
</body>
</html> 



