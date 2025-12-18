<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Aplicar Cambios de Costos</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 800px;
            margin: 50px auto;
            padding: 20px;
            background: #f3f6fa;
        }
        .container {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        .success {
            background: #d1fae5;
            color: #065f46;
            padding: 15px;
            border-radius: 5px;
            margin: 10px 0;
        }
        .error {
            background: #fee2e2;
            color: #991b1b;
            padding: 15px;
            border-radius: 5px;
            margin: 10px 0;
        }
        .btn {
            background: #2563eb;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            margin: 10px 5px;
        }
        .btn:hover {
            background: #1d4ed8;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔧 Aplicar Cambios de Costos para Colegios</h1>
        
        <?php
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            require_once 'config/database.php';
            require_once 'includes/functions.php';
            
            try {
                $pdo = getConnection();
                
                // Verificar si los campos ya existen
                $sql = "SHOW COLUMNS FROM colegios LIKE 'valor_matricula'";
                $result = $pdo->query($sql);
                $existeValorMatricula = $result->rowCount() > 0;
                
                $sql = "SHOW COLUMNS FROM colegios LIKE 'costo_mensual'";
                $result = $pdo->query($sql);
                $existeCostoMensual = $result->rowCount() > 0;
                
                if (!$existeValorMatricula) {
                    $sql = "ALTER TABLE colegios ADD COLUMN valor_matricula DECIMAL(10,2) NULL DEFAULT NULL COMMENT 'Valor de la matrícula para colegios privados'";
                    $pdo->exec($sql);
                    echo '<div class="success">✅ Campo valor_matricula agregado correctamente</div>';
                } else {
                    echo '<div class="success">✅ Campo valor_matricula ya existe</div>';
                }
                
                if (!$existeCostoMensual) {
                    $sql = "ALTER TABLE colegios ADD COLUMN costo_mensual DECIMAL(10,2) NULL DEFAULT NULL COMMENT 'Costo mensual para colegios privados'";
                    $pdo->exec($sql);
                    echo '<div class="success">✅ Campo costo_mensual agregado correctamente</div>';
                } else {
                    echo '<div class="success">✅ Campo costo_mensual ya existe</div>';
                }
                
                echo '<div class="success">🎉 Todos los cambios se aplicaron correctamente</div>';
                echo '<p><strong>Ahora puedes:</strong></p>';
                echo '<ul>';
                echo '<li>Crear nuevos colegios privados con información de costos</li>';
                echo '<li>Editar colegios privados existentes para agregar costos</li>';
                echo '<li>Ver la información de costos al hacer clic en "Ver más información"</li>';
                echo '</ul>';
                
            } catch (Exception $e) {
                echo '<div class="error">❌ Error: ' . $e->getMessage() . '</div>';
            }
        } else {
        ?>
            <p>Este script agregará los campos necesarios para mostrar información de costos en los colegios privados.</p>
            
            <h3>Cambios que se aplicarán:</h3>
            <ul>
                <li><strong>valor_matricula</strong> - Campo para almacenar el valor de la matrícula</li>
                <li><strong>costo_mensual</strong> - Campo para almacenar el costo mensual</li>
            </ul>
            
            <form method="post">
                <button type="submit" class="btn">🔧 Aplicar Cambios</button>
            </form>
        <?php
        }
        ?>
        
        <div style="margin-top: 30px;">
            <a href="admin/dashboard.php" class="btn">🏠 Ir al Dashboard</a>
            <a href="admin/colegios.php" class="btn">🏫 Gestionar Colegios</a>
            <a href="dashboard_visitante_colegios.php" class="btn">👀 Ver Colegios</a>
        </div>
    </div>
</body>
</html> 