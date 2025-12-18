<?php
/**
 * AUDITORÍA COMPLETA DEL SISTEMA - EDUCA SINCELEJO
 * Este script revisa toda la aplicación y genera un reporte de readiness
 */

session_start();
require_once 'config/database.php';

$audit_results = [];
$critical_issues = [];
$warnings = [];
$info = [];

// ========== AUDITORÍA 1: BASE DE DATOS ==========
$audit_results['database'] = [];

try {
    // Verificar conexión
    $test_query = $pdo->query("SELECT 1");
    $audit_results['database']['conexion'] = 'OK ✓';
} catch (Exception $e) {
    $audit_results['database']['conexion'] = 'FALLO ✗';
    $critical_issues[] = 'No hay conexión a la base de datos: ' . $e->getMessage();
}

// Verificar tablas principales
$required_tables = ['usuarios', 'colegios', 'agendamientos', 'preinscripciones', 'cupos', 'notificaciones_leidas', 'configuracion'];
$audit_results['database']['tablas'] = [];

foreach ($required_tables as $table) {
    try {
        $result = $pdo->query("SHOW TABLES LIKE '$table'");
        if ($result->rowCount() > 0) {
            $audit_results['database']['tablas'][$table] = 'EXISTS ✓';
        } else {
            $audit_results['database']['tablas'][$table] = 'MISSING ✗';
            $critical_issues[] = "Tabla requerida no existe: $table";
        }
    } catch (Exception $e) {
        $audit_results['database']['tablas'][$table] = 'ERROR ✗';
    }
}

// Verificar columnas críticas en tabla agendamientos
$critical_columns = [
    'agendamientos' => ['id', 'usuario_id', 'colegio_id', 'nombre_estudiante', 'documento_estudiante', 'estado', 'fecha_visita', 'hora_visita', 'grado'],
    'usuarios' => ['id', 'email', 'contraseña', 'user_role'],
    'colegios' => ['id', 'nombre', 'direccion', 'activo'],
    'preinscripciones' => ['id', 'usuario_id', 'colegio_id', 'estado']
];

$audit_results['database']['columnas'] = [];

foreach ($critical_columns as $table => $columns) {
    foreach ($columns as $column) {
        try {
            $result = $pdo->query("SHOW COLUMNS FROM $table LIKE '$column'");
            if ($result->rowCount() > 0) {
                $audit_results['database']['columnas']["$table.$column"] = 'OK ✓';
            } else {
                $audit_results['database']['columnas']["$table.$column"] = 'MISSING ✗';
                $warnings[] = "Columna faltante: $table.$column";
            }
        } catch (Exception $e) {
            $audit_results['database']['columnas']["$table.$column"] = 'ERROR ✗';
        }
    }
}

// ========== AUDITORÍA 2: ESTADOS Y ENUMS ==========
$audit_results['estados'] = [];

try {
    // Verificar ENUM de estado en agendamientos
    $result = $pdo->query("SHOW COLUMNS FROM agendamientos WHERE Field='estado'");
    $col = $result->fetch(PDO::FETCH_ASSOC);
    
    $expected_values = ['pendiente', 'aprobada', 'rechazada', 'confirmado', 'cancelado', 'aceptado_usuario', 'rechazado_usuario'];
    
    if ($col && strpos($col['Type'], 'enum') !== false) {
        $audit_results['estados']['enum_definido'] = 'OK ✓';
        
        // Extractar valores
        preg_match('/enum\((.*)\)/i', $col['Type'], $matches);
        if ($matches) {
            $values = array_map(function($v) { return trim($v, "' \""); }, explode(',', $matches[1]));
            $audit_results['estados']['valores_enum'] = implode(', ', $values);
            
            // Verificar si tiene todos los estados necesarios
            $missing = array_diff($expected_values, $values);
            if (empty($missing)) {
                $info[] = 'ENUM en agendamientos.estado contiene todos los valores necesarios';
            } else {
                $warnings[] = 'ENUM faltantes en agendamientos.estado: ' . implode(', ', $missing);
            }
        }
    } else {
        $audit_results['estados']['enum_definido'] = 'NO ✗';
        $critical_issues[] = 'Columna agendamientos.estado no está definida como ENUM';
    }
} catch (Exception $e) {
    $audit_results['estados']['error'] = $e->getMessage();
}

// ========== AUDITORÍA 3: DATOS Y CONSISTENCIA ==========
$audit_results['datos'] = [];

try {
    // Contar registros
    $counts = [];
    $tables = ['usuarios', 'colegios', 'agendamientos', 'preinscripciones'];
    
    foreach ($tables as $table) {
        $result = $pdo->query("SELECT COUNT(*) as cnt FROM $table");
        $row = $result->fetch(PDO::FETCH_ASSOC);
        $counts[$table] = $row['cnt'];
    }
    
    $audit_results['datos']['registros'] = $counts;
    
    // Verificar agendamientos con estados inválidos
    $invalid_states = $pdo->query("SELECT COUNT(*) as cnt FROM agendamientos WHERE estado NOT IN ('pendiente', 'aprobada', 'rechazada', 'confirmado', 'cancelado', 'aceptado_usuario', 'rechazado_usuario')")->fetch(PDO::FETCH_ASSOC);
    
    if ($invalid_states['cnt'] > 0) {
        $warnings[] = "Existen {$invalid_states['cnt']} agendamientos con estados inválidos";
    } else {
        $info[] = 'Todos los agendamientos tienen estados válidos';
    }
    
    // Verificar usuarios sin roles
    $no_roles = $pdo->query("SELECT COUNT(*) as cnt FROM usuarios WHERE user_role IS NULL OR user_role = ''")->fetch(PDO::FETCH_ASSOC);
    if ($no_roles['cnt'] > 0) {
        $warnings[] = "Existen {$no_roles['cnt']} usuarios sin rol asignado";
    }
    
} catch (Exception $e) {
    $audit_results['datos']['error'] = $e->getMessage();
}

// ========== AUDITORÍA 4: VALIDACIÓN DE CÓDIGO ==========
$audit_results['codigo'] = [];

$critical_files = [
    'config/database.php' => 'Configuración de BD',
    'includes/functions.php' => 'Funciones globales',
    'api/agendamientos.php' => 'API Agendamientos',
    'admin/agendamientos.php' => 'Admin Agendamientos',
    'dashboard_visitante.php' => 'Dashboard Visitante',
    'index.php' => 'Página principal'
];

foreach ($critical_files as $file => $desc) {
    $path = __DIR__ . '/' . $file;
    if (file_exists($path)) {
        $audit_results['codigo'][$file] = "EXISTS ✓";
    } else {
        $audit_results['codigo'][$file] = "MISSING ✗";
        $critical_issues[] = "Archivo crítico faltante: $file ($desc)";
    }
}

// ========== AUDITORÍA 5: SEGURIDAD ==========
$audit_results['seguridad'] = [];

// Verificar si hay contraseñas en hash
try {
    $result = $pdo->query("SELECT id, contraseña FROM usuarios LIMIT 1");
    $user = $result->fetch(PDO::FETCH_ASSOC);
    
    if ($user && strlen($user['contraseña']) > 30 && strpos($user['contraseña'], '$2') === 0) {
        $audit_results['seguridad']['password_hash'] = 'OK - Usando bcrypt ✓';
        $info[] = 'Las contraseñas están hasheadas con bcrypt';
    } else {
        $audit_results['seguridad']['password_hash'] = 'RIESGO - Contraseñas no están hasheadas ✗';
        $critical_issues[] = 'Las contraseñas deben estar hasheadas con bcrypt, no en plain text';
    }
} catch (Exception $e) {
    $audit_results['seguridad']['password_check'] = 'ERROR';
}

// Verificar si hay validación de entrada
$files_to_check = ['api/agendamientos.php', 'includes/functions.php'];
$audit_results['seguridad']['input_validation'] = 'REQUIERE REVISIÓN MANUAL';
$warnings[] = 'Se requiere revisión manual de validaciones de entrada y protección contra SQL injection';

// ========== AUDITORÍA 6: FLUJOS PRINCIPALES ==========
$audit_results['flujos'] = [];

// Flujo 1: Registro de visitante
$audit_results['flujos']['registro'] = 'REQUIERE TEST MANUAL ⚠';

// Flujo 2: Creación de agendamiento
$audit_results['flujos']['agendamiento'] = 'REQUIERE TEST MANUAL ⚠';

// Flujo 3: Confirmación de agendamiento
$audit_results['flujos']['confirmacion'] = 'REQUIERE TEST MANUAL ⚠';

// Flujo 4: Dashboards
$audit_results['flujos']['dashboards'] = 'REQUIERE TEST MANUAL ⚠';

// ========== AUDITORÍA 7: NOTIFICACIONES Y EMAIL ==========
$audit_results['comunicacion'] = [];

try {
    $result = $pdo->query("SELECT * FROM configuracion WHERE clave = 'smtp_host' LIMIT 1");
    $config = $result->fetch(PDO::FETCH_ASSOC);
    
    if ($config && !empty($config['valor'])) {
        $audit_results['comunicacion']['email'] = 'CONFIGURADO ✓';
        $info[] = 'Sistema de email SMTP está configurado';
    } else {
        $audit_results['comunicacion']['email'] = 'NO CONFIGURADO ⚠';
        $warnings[] = 'Sistema de email SMTP no está configurado - Los emails no se enviarán';
    }
} catch (Exception $e) {
    $audit_results['comunicacion']['email'] = 'NO VERIFICADO ⚠';
}

// ========== RESUMEN Y RECOMENDACIONES ==========
$audit_results['resumen'] = [
    'total_issues_criticos' => count($critical_issues),
    'total_warnings' => count($warnings),
    'total_info' => count($info)
];

$readiness = empty($critical_issues) && count($warnings) <= 3 ? 'LISTO PARA PRODUCCIÓN ✓' : 'NO LISTO - REQUIERE CORRECCIONES ✗';

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Auditoría del Sistema - EducaSincelejo</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: 'Segoe UI', Tahoma, Geneva, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: white;
            border-radius: 10px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            overflow: hidden;
        }
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 2rem;
            text-align: center;
        }
        .header h1 {
            font-size: 2rem;
            margin-bottom: 0.5rem;
        }
        .content {
            padding: 2rem;
        }
        .readiness-badge {
            display: inline-block;
            padding: 1rem 2rem;
            border-radius: 8px;
            font-size: 1.25rem;
            font-weight: 700;
            margin-bottom: 2rem;
            text-align: center;
            width: 100%;
        }
        .ready { background: #d1fae5; color: #065f46; border: 2px solid #10b981; }
        .not-ready { background: #fee2e2; color: #991b1b; border: 2px solid #ef4444; }
        .section {
            margin-bottom: 2rem;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            overflow: hidden;
        }
        .section-header {
            background: #f3f4f6;
            padding: 1rem 1.5rem;
            border-bottom: 1px solid #e5e7eb;
            font-weight: 600;
            color: #1f2937;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .section-content {
            padding: 1.5rem;
        }
        .item {
            padding: 0.75rem 0;
            border-bottom: 1px solid #f3f4f6;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .item:last-child { border-bottom: none; }
        .item-label { color: #374151; }
        .item-value {
            font-weight: 500;
            padding: 0.25rem 0.75rem;
            border-radius: 4px;
        }
        .ok { background: #d1fae5; color: #065f46; }
        .error { background: #fee2e2; color: #991b1b; }
        .warning { background: #fef3c7; color: #92400e; }
        .info { background: #dbeafe; color: #0c4a6e; }
        .critical-box {
            background: #fee2e2;
            border-left: 4px solid #ef4444;
            padding: 1rem;
            margin-bottom: 1rem;
            border-radius: 4px;
        }
        .critical-box h3 { color: #991b1b; margin-bottom: 0.5rem; }
        .critical-box li { color: #7f1d1d; margin-left: 1.5rem; }
        .warning-box {
            background: #fef3c7;
            border-left: 4px solid #f59e0b;
            padding: 1rem;
            margin-bottom: 1rem;
            border-radius: 4px;
        }
        .warning-box h3 { color: #92400e; margin-bottom: 0.5rem; }
        .warning-box li { color: #78350f; margin-left: 1.5rem; }
        .info-box {
            background: #dbeafe;
            border-left: 4px solid #3b82f6;
            padding: 1rem;
            margin-bottom: 1rem;
            border-radius: 4px;
        }
        .info-box h3 { color: #0c4a6e; margin-bottom: 0.5rem; }
        .info-box li { color: #164e63; margin-left: 1.5rem; }
        .checklist {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1rem;
        }
        .check-item {
            padding: 1rem;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        .check-item.ok { border-left: 4px solid #16a34a; background: #f0fdf4; }
        .check-item.missing { border-left: 4px solid #dc2626; background: #fef2f2; }
        .icon { font-size: 1.5rem; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1><i class="fas fa-stethoscope"></i> Auditoría del Sistema</h1>
            <p>EducaSincelejo - Revisión Completa de Readiness</p>
        </div>
        
        <div class="content">
            <div class="readiness-badge <?php echo strpos($readiness, 'LISTO') !== false ? 'ready' : 'not-ready'; ?>">
                <?php echo $readiness; ?>
            </div>
            
            <?php if (!empty($critical_issues)): ?>
            <div class="critical-box">
                <h3><i class="fas fa-exclamation-triangle"></i> PROBLEMAS CRÍTICOS (<?php echo count($critical_issues); ?>)</h3>
                <ul>
                    <?php foreach ($critical_issues as $issue): ?>
                    <li><?php echo htmlspecialchars($issue); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <?php endif; ?>
            
            <?php if (!empty($warnings)): ?>
            <div class="warning-box">
                <h3><i class="fas fa-exclamation-circle"></i> ADVERTENCIAS (<?php echo count($warnings); ?>)</h3>
                <ul>
                    <?php foreach ($warnings as $warning): ?>
                    <li><?php echo htmlspecialchars($warning); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <?php endif; ?>
            
            <?php if (!empty($info)): ?>
            <div class="info-box">
                <h3><i class="fas fa-info-circle"></i> INFORMACIÓN (<?php echo count($info); ?>)</h3>
                <ul>
                    <?php foreach ($info as $item): ?>
                    <li><?php echo htmlspecialchars($item); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <?php endif; ?>
            
            <!-- Sección Base de Datos -->
            <div class="section">
                <div class="section-header">
                    <i class="fas fa-database"></i> Base de Datos
                </div>
                <div class="section-content">
                    <div class="item">
                        <span class="item-label">Conexión</span>
                        <span class="item-value ok"><?php echo $audit_results['database']['conexion']; ?></span>
                    </div>
                    <div style="margin-top: 1rem;">
                        <h4 style="color: #374151; margin-bottom: 0.75rem;">Tablas Requeridas:</h4>
                        <div class="checklist">
                            <?php foreach ($audit_results['database']['tablas'] as $table => $status): ?>
                            <div class="check-item <?php echo strpos($status, '✓') !== false ? 'ok' : 'missing'; ?>">
                                <div class="icon"><?php echo strpos($status, '✓') !== false ? '✓' : '✗'; ?></div>
                                <div><strong><?php echo $table; ?></strong></div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Sección Estados -->
            <div class="section">
                <div class="section-header">
                    <i class="fas fa-tags"></i> Estados y Validación
                </div>
                <div class="section-content">
                    <div class="item">
                        <span class="item-label">ENUM Definido</span>
                        <span class="item-value ok"><?php echo $audit_results['estados']['enum_definido']; ?></span>
                    </div>
                    <?php if (isset($audit_results['estados']['valores_enum'])): ?>
                    <div class="item">
                        <span class="item-label">Valores ENUM</span>
                    </div>
                    <div style="background: #f9fafb; padding: 1rem; border-radius: 4px; margin-top: 0.5rem; font-size: 0.9rem; color: #374151;">
                        <?php echo htmlspecialchars($audit_results['estados']['valores_enum']); ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Sección Datos -->
            <div class="section">
                <div class="section-header">
                    <i class="fas fa-chart-bar"></i> Datos y Registros
                </div>
                <div class="section-content">
                    <?php if (isset($audit_results['datos']['registros'])): ?>
                    <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 1rem;">
                        <?php foreach ($audit_results['datos']['registros'] as $table => $count): ?>
                        <div style="padding: 1rem; background: #f9fafb; border-radius: 4px;">
                            <div style="color: #6b7280; font-size: 0.9rem; text-transform: uppercase; font-weight: 600; margin-bottom: 0.25rem;">
                                <?php echo ucfirst($table); ?>
                            </div>
                            <div style="color: #667eea; font-size: 1.75rem; font-weight: 700;">
                                <?php echo $count; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Sección Archivos -->
            <div class="section">
                <div class="section-header">
                    <i class="fas fa-file-code"></i> Archivos Críticos
                </div>
                <div class="section-content">
                    <div class="checklist">
                        <?php foreach ($audit_results['codigo'] as $file => $status): ?>
                        <div class="check-item <?php echo strpos($status, '✓') !== false ? 'ok' : 'missing'; ?>">
                            <div class="icon"><?php echo strpos($status, '✓') !== false ? '✓' : '✗'; ?></div>
                            <div><strong><?php echo basename($file); ?></strong><br><small style="color: #6b7280;"><?php echo $file; ?></small></div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            
            <!-- Sección Seguridad -->
            <div class="section">
                <div class="section-header">
                    <i class="fas fa-shield-alt"></i> Seguridad
                </div>
                <div class="section-content">
                    <div class="item">
                        <span class="item-label">Hash de Contraseñas</span>
                        <span class="item-value <?php echo strpos($audit_results['seguridad']['password_hash'], '✓') !== false ? 'ok' : 'error'; ?>">
                            <?php echo $audit_results['seguridad']['password_hash']; ?>
                        </span>
                    </div>
                    <div class="item">
                        <span class="item-label">Validación de Entrada</span>
                        <span class="item-value warning"><?php echo $audit_results['seguridad']['input_validation']; ?></span>
                    </div>
                </div>
            </div>
            
            <!-- Sección Flujos -->
            <div class="section">
                <div class="section-header">
                    <i class="fas fa-code-branch"></i> Flujos Principales (Requieren Test Manual)
                </div>
                <div class="section-content">
                    <div class="item">
                        <span class="item-label">1. Registro de Visitante</span>
                        <span class="item-value warning"><?php echo $audit_results['flujos']['registro']; ?></span>
                    </div>
                    <div class="item">
                        <span class="item-label">2. Creación de Agendamiento</span>
                        <span class="item-value warning"><?php echo $audit_results['flujos']['agendamiento']; ?></span>
                    </div>
                    <div class="item">
                        <span class="item-label">3. Confirmación de Agendamiento</span>
                        <span class="item-value warning"><?php echo $audit_results['flujos']['confirmacion']; ?></span>
                    </div>
                    <div class="item">
                        <span class="item-label">4. Dashboards (Admin y Visitante)</span>
                        <span class="item-value warning"><?php echo $audit_results['flujos']['dashboards']; ?></span>
                    </div>
                </div>
            </div>
            
            <!-- Sección Comunicación -->
            <div class="section">
                <div class="section-header">
                    <i class="fas fa-envelope"></i> Comunicación y Notificaciones
                </div>
                <div class="section-content">
                    <div class="item">
                        <span class="item-label">Email SMTP</span>
                        <span class="item-value <?php echo strpos($audit_results['comunicacion']['email'], '✓') !== false ? 'ok' : 'warning'; ?>">
                            <?php echo $audit_results['comunicacion']['email']; ?>
                        </span>
                    </div>
                </div>
            </div>
            
            <!-- Recomendaciones -->
            <div class="section">
                <div class="section-header">
                    <i class="fas fa-clipboard-list"></i> Recomendaciones para Producción
                </div>
                <div class="section-content">
                    <ol style="margin-left: 1.5rem; line-height: 1.8;">
                        <li><strong>Testing Completo:</strong> Ejecutar suite de pruebas end-to-end en todos los flujos</li>
                        <li><strong>Backup de BD:</strong> Implementar plan de respaldo automático</li>
                        <li><strong>Logs y Monitoreo:</strong> Configurar sistema de logging y alertas</li>
                        <li><strong>Seguridad SSL:</strong> Implementar HTTPS en producción</li>
                        <li><strong>Rate Limiting:</strong> Agregar limitación de tasa en API</li>
                        <li><strong>CORS:</strong> Configurar headers CORS correctamente</li>
                        <li><strong>Email Transaccional:</strong> Confirmar que el sistema de email funciona</li>
                        <li><strong>Plan de Escalabilidad:</strong> Documentar cómo escalar la aplicación</li>
                        <li><strong>Capacitación de Usuarios:</strong> Entrenar a administradores y usuarios</li>
                        <li><strong>Manual de Usuario:</strong> Crear documentación para usuarios finales</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
