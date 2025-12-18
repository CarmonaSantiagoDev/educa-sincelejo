<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

// Inicializar buffer para capturar mensajes
$mensajes = [];
$cuposActualizados = 0;
$totalCupos = 0;
$error = null;

try {
    $pdo = getConnection();

    // Grados por etapa
    $gradosPorEtapa = [
        'Preescolar' => ['Transición', '1'],
        'Primaria' => ['2', '3', '4', '5', '6'],
        'Secundaria' => ['7', '8', '9', '10', '11']
    ];

    // Obtener todos los cupos existentes
    $cuposExistentes = getRows("SELECT id, colegio_id, grado FROM cupos WHERE cupos_total = 0");

    foreach ($cuposExistentes as $cupo) {
        // Determinar etapa basada en grado
        $etapa = '';
        foreach ($gradosPorEtapa as $etapaNombre => $grados) {
            if (in_array($cupo['grado'], $grados)) {
                $etapa = $etapaNombre;
                break;
            }
        }

        if ($etapa) {
            // Generar cupos aleatorios
            $cuposTotal = rand(20, 40);
            $cuposOcupados = rand(0, (int)($cuposTotal * 0.7)); // Máximo 70% ocupados
            $cuposDisponibles = $cuposTotal - $cuposOcupados;

            // Actualizar cupo
            $sql = "UPDATE cupos SET cupos_disponibles = ?, cupos_ocupados = ?, cupos_total = ?, etapa = ? WHERE id = ?";
            $params = [$cuposDisponibles, $cuposOcupados, $cuposTotal, $etapa, $cupo['id']];

            $resultado = executeQuery($sql, $params);

            if ($resultado) {
                $mensajes[] = [
                    'type' => 'success',
                    'text' => "Actualizado cupo ID {$cupo['id']} - Grado {$cupo['grado']}: {$cuposDisponibles} disp, {$cuposOcupados} ocup, {$cuposTotal} total"
                ];
                $cuposActualizados++;
            } else {
                $mensajes[] = [
                    'type' => 'error',
                    'text' => "Error al actualizar cupo ID {$cupo['id']}"
                ];
            }
        }
    }

    // Verificar total final
    $row = getRow("SELECT COUNT(*) as total FROM cupos");
    $totalCupos = $row['total'];

} catch (Exception $e) {
    $error = $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Actualizar Cupos - Educa Sincelejo</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="icon" href="matricula.ico" type="image/x-icon">
    <style>
        body {
            background-color: #f8fafc;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            padding: 2rem;
            margin: 0;
        }
        .update-card {
            background: white;
            border-radius: 1rem;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1);
            max-width: 800px;
            width: 100%;
            overflow: hidden;
            border: 1px solid #e2e8f0;
        }
        .card-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 2rem;
            text-align: center;
        }
        .card-header h1 {
            margin: 0;
            font-size: 1.8rem;
            margin-bottom: 0.5rem;
        }
        .card-header p {
            margin: 0;
            opacity: 0.9;
        }
        .card-body {
            padding: 2rem;
            max-height: 50vh;
            overflow-y: auto;
            background: #fff;
        }
        .log-entry {
            padding: 0.75rem;
            border-bottom: 1px solid #f1f5f9;
            font-family: 'Consolas', monospace;
            font-size: 0.85rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .log-entry:last-child {
            border-bottom: none;
        }
        .log-success { color: #16a34a; background: #f0fdf4; }
        .log-error { color: #dc2626; background: #fef2f2; }
        
        .summary-box {
            background: #f8fafc;
            padding: 1.5rem 2rem;
            border-top: 1px solid #e2e8f0;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
        }
        .stats-container {
            display: flex;
            gap: 2rem;
        }
        .stat {
            text-align: center;
        }
        .stat-value {
            font-size: 1.5rem;
            font-weight: 700;
            color: #1e293b;
            line-height: 1;
        }
        .stat-label {
            font-size: 0.75rem;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-top: 0.25rem;
        }
        .btn-home {
            background: #2563eb;
            color: white;
            text-decoration: none;
            padding: 0.75rem 1.5rem;
            border-radius: 0.5rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            transition: background 0.2s;
        }
        .btn-home:hover {
            background: #1d4ed8;
        }
        
        /* Scrollbar */
        .card-body::-webkit-scrollbar {
            width: 8px;
        }
        .card-body::-webkit-scrollbar-track {
            background: #f1f5f9;
        }
        .card-body::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 4px;
        }
        .card-body::-webkit-scrollbar-thumb:hover {
            background: #94a3b8;
        }
    </style>
</head>
<body>
    <div class="update-card">
        <div class="card-header">
            <h1><i class="fas fa-sync-alt"></i> Actualización de Cupos</h1>
            <p>Generación de datos aleatorios para demostración</p>
        </div>
        
        <div class="card-body">
            <?php if ($error): ?>
                <div class="log-entry log-error">
                    <i class="fas fa-exclamation-triangle"></i> <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>
            
            <?php if (empty($mensajes) && !$error): ?>
                <div style="text-align: center; color: #64748b; padding: 3rem 1rem;">
                    <i class="fas fa-check-circle" style="font-size: 4rem; color: #cbd5e1; margin-bottom: 1.5rem;"></i>
                    <p style="font-size: 1.1rem;">No se encontraron cupos pendientes para inicializar.</p>
                    <p style="font-size: 0.9rem; margin-top: 0.5rem;">Todos los registros ya cuentan con datos.</p>
                </div>
            <?php else: ?>
                <?php foreach ($mensajes as $msg): ?>
                    <div class="log-entry <?php echo $msg['type'] === 'success' ? 'log-success' : 'log-error'; ?>">
                        <i class="fas fa-<?php echo $msg['type'] === 'success' ? 'check-circle' : 'times-circle'; ?>"></i>
                        <?php echo htmlspecialchars($msg['text']); ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        
        <div class="summary-box">
            <div class="stats-container">
                <div class="stat">
                    <div class="stat-value" style="color: #16a34a;"><?php echo $cuposActualizados; ?></div>
                    <div class="stat-label">Actualizados</div>
                </div>
                <div class="stat">
                    <div class="stat-value" style="color: #2563eb;"><?php echo $totalCupos; ?></div>
                    <div class="stat-label">Total en BD</div>
                </div>
            </div>
            
            <a href="index.php" class="btn-home">
                <i class="fas fa-home"></i> Volver al Inicio
            </a>
        </div>
    </div>
</body>
</html>