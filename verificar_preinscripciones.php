<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

// Obtener todas las preinscripciones
$sql = "SELECT p.*, c.nombre as colegio_nombre 
        FROM preinscripciones p 
        JOIN colegios c ON p.colegio_id = c.id 
        ORDER BY p.fecha_solicitud DESC";
$preinscripciones = getRows($sql);

// Procesar eliminación si se solicita
$mensaje = '';
if (isset($_POST['eliminar_todas']) && $_POST['eliminar_todas'] === 'confirmar') {
    try {
        $sql = "DELETE FROM preinscripciones";
        $result = executeQuery($sql);
        if ($result) {
            $mensaje = '<div style="background: #d4edda; color: #155724; padding: 15px; border-radius: 5px; margin: 10px 0;">✅ Todas las preinscripciones han sido eliminadas</div>';
            // Recargar la lista
            $preinscripciones = [];
        } else {
            $mensaje = '<div style="background: #f8d7da; color: #721c24; padding: 15px; border-radius: 5px; margin: 10px 0;">❌ Error al eliminar las preinscripciones</div>';
        }
    } catch (Exception $e) {
        $mensaje = '<div style="background: #f8d7da; color: #721c24; padding: 15px; border-radius: 5px; margin: 10px 0;">❌ Error: ' . $e->getMessage() . '</div>';
    }
}

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verificar Preinscripciones - Base de Datos</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
            background-color: #f5f5f5;
        }
        .container {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .preinscripcion-card {
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 15px;
            background: #f9f9f9;
        }
        .preinscripcion-id {
            font-weight: bold;
            color: #007bff;
            font-size: 1.2em;
        }
        .preinscripcion-info {
            color: #666;
            font-size: 0.9em;
            margin: 5px 0;
        }
        .estado-pendiente {
            background: #fff3cd;
            border-color: #ffeaa7;
        }
        .estado-aprobada {
            background: #d4edda;
            border-color: #c3e6cb;
        }
        .estado-rechazada {
            background: #f8d7da;
            border-color: #f5c6cb;
        }
        .stats {
            background: #e9ecef;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        .btn {
            background: #007bff;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            margin: 5px;
        }
        .btn:hover {
            background: #0056b3;
        }
        .btn-danger {
            background: #dc3545;
        }
        .btn-danger:hover {
            background: #c82333;
        }
        .btn-success {
            background: #28a745;
        }
        .btn-success:hover {
            background: #218838;
        }
        .warning {
            background: #fff3cd;
            color: #856404;
            padding: 15px;
            border-radius: 5px;
            border: 1px solid #ffeaa7;
            margin: 15px 0;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>📋 Verificar Preinscripciones en Base de Datos</h1>
        
        <?php echo $mensaje; ?>
        
        <div class="stats">
            <h3>📊 Estadísticas</h3>
            <p><strong>Total de preinscripciones:</strong> <?php echo count($preinscripciones); ?></p>
            <p><strong>Pendientes:</strong> <?php echo count(array_filter($preinscripciones, function($p) { return $p['estado'] === 'pendiente'; })); ?></p>
            <p><strong>Aprobadas:</strong> <?php echo count(array_filter($preinscripciones, function($p) { return $p['estado'] === 'aprobada'; })); ?></p>
            <p><strong>Rechazadas:</strong> <?php echo count(array_filter($preinscripciones, function($p) { return $p['estado'] === 'rechazada'; })); ?></p>
        </div>

        <?php if (empty($preinscripciones)): ?>
            <div style="background: #d1ecf1; color: #0c5460; padding: 15px; border-radius: 5px; border: 1px solid #bee5eb;">
                <h3>📭 No hay preinscripciones en la base de datos</h3>
                <p>La base de datos está limpia. Puedes probar las preinscripciones sin problemas de duplicados.</p>
            </div>
        <?php else: ?>
            <div class="warning">
                <h4>⚠️ Preinscripciones Existentes</h4>
                <p>Hay preinscripciones en la base de datos que pueden causar errores de duplicados. Para pruebas, puedes eliminarlas todas.</p>
                <form method="POST" style="display: inline;" onsubmit="return confirm('¿Estás seguro de que quieres eliminar TODAS las preinscripciones? Esta acción no se puede deshacer.')">
                    <input type="hidden" name="eliminar_todas" value="confirmar">
                    <button type="submit" class="btn btn-danger">🗑️ Eliminar Todas las Preinscripciones</button>
                </form>
            </div>
            
            <h3>📚 Lista de Preinscripciones Existentes</h3>
            <p>Estas son las preinscripciones que están causando el error de duplicados:</p>
            
            <?php foreach ($preinscripciones as $preinscripcion): ?>
                <div class="preinscripcion-card estado-<?php echo $preinscripcion['estado']; ?>">
                    <div class="preinscripcion-id">ID: <?php echo $preinscripcion['id']; ?></div>
                    <div class="preinscripcion-info">
                        <strong>Estudiante:</strong> <?php echo htmlspecialchars($preinscripcion['nombre_estudiante']); ?> | 
                        <strong>Documento:</strong> <?php echo htmlspecialchars($preinscripcion['documento_estudiante']); ?>
                    </div>
                    <div class="preinscripcion-info">
                        <strong>Colegio:</strong> <?php echo htmlspecialchars($preinscripcion['colegio_nombre']); ?> | 
                        <strong>Grado:</strong> <?php echo htmlspecialchars($preinscripcion['grado']); ?>
                    </div>
                    <div class="preinscripcion-info">
                        <strong>Acudiente:</strong> <?php echo htmlspecialchars($preinscripcion['nombre_acudiente']); ?> | 
                        <strong>Email:</strong> <?php echo htmlspecialchars($preinscripcion['email_acudiente']); ?>
                    </div>
                    <div class="preinscripcion-info">
                        <strong>Estado:</strong> 
                        <?php 
                        $estadoColor = '';
                        switch($preinscripcion['estado']) {
                            case 'pendiente': $estadoColor = '#ffc107'; break;
                            case 'aprobada': $estadoColor = '#28a745'; break;
                            case 'rechazada': $estadoColor = '#dc3545'; break;
                        }
                        ?>
                        <span style="color: <?php echo $estadoColor; ?>; font-weight: bold;">
                            <?php echo ucfirst($preinscripcion['estado']); ?>
                        </span> | 
                        <strong>Fecha:</strong> <?php echo date('d/m/Y H:i', strtotime($preinscripcion['fecha_solicitud'])); ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
        
        <div style="margin-top: 30px;">
            <h3>🔧 Acciones Disponibles</h3>
            <a href="test_dashboard_fix.html" class="btn btn-success">Probar Dashboard Fix</a>
            <a href="test_conexion_simple.php" class="btn">Probar Conexión</a>
            <a href="verificar_colegios.php" class="btn">Ver Colegios</a>
            <a href="dashboard_visitante.php" class="btn">Ir al Dashboard</a>
        </div>
    </div>
</body>
</html> 