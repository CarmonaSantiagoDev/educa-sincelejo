<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Diagnóstico Completo - Sistema de Matrículas</title>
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
        .section {
            margin-bottom: 30px;
            padding: 20px;
            border: 1px solid #ddd;
            border-radius: 8px;
        }
        .success { border-color: #28a745; background: #d4edda; }
        .error { border-color: #dc3545; background: #f8d7da; }
        .warning { border-color: #ffc107; background: #fff3cd; }
        .info { border-color: #17a2b8; background: #d1ecf1; }
        .test-button {
            background: #007bff;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            margin: 5px;
        }
        .test-button:hover { background: #0056b3; }
        .log {
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            padding: 10px;
            border-radius: 5px;
            font-family: monospace;
            font-size: 12px;
            max-height: 200px;
            overflow-y: auto;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔍 Diagnóstico Completo - Sistema de Matrículas</h1>
        
        <div class="section info">
            <h2>📋 Información del Sistema</h2>
            <p><strong>PHP Version:</strong> <?php echo phpversion(); ?></p>
            <p><strong>Server:</strong> <?php echo $_SERVER['SERVER_SOFTWARE'] ?? 'Desconocido'; ?></p>
            <p><strong>Document Root:</strong> <?php echo $_SERVER['DOCUMENT_ROOT'] ?? 'Desconocido'; ?></p>
            <p><strong>Current Path:</strong> <?php echo __DIR__; ?></p>
        </div>

        <div class="section" id="database-section">
            <h2>🗄️ Base de Datos</h2>
            <div id="database-status">Verificando...</div>
        </div>

        <div class="section" id="api-section">
            <h2>🔌 API de Preinscripciones</h2>
            <div id="api-status">Verificando...</div>
            <button class="test-button" onclick="testAPI()">Probar API</button>
        </div>

        <div class="section" id="files-section">
            <h2>📁 Archivos Críticos</h2>
            <div id="files-status">Verificando...</div>
        </div>

        <div class="section" id="permissions-section">
            <h2>🔐 Permisos</h2>
            <div id="permissions-status">Verificando...</div>
        </div>

        <div class="section" id="logs-section">
            <h2>📝 Logs de Error</h2>
            <div id="logs-content">Cargando...</div>
        </div>

        <div class="section">
            <h2>🛠️ Acciones de Reparación</h2>
            <button class="test-button" onclick="createTestData()">Crear Datos de Prueba</button>
            <button class="test-button" onclick="testFullFlow()">Probar Flujo Completo</button>
            <button class="test-button" onclick="clearLogs()">Limpiar Logs</button>
        </div>
    </div>

    <script>
        // Verificar base de datos
        async function checkDatabase() {
            const statusDiv = document.getElementById('database-status');
            try {
                const response = await fetch('./api/test_database.php');
                const data = await response.json();
                
                if (data.success) {
                    statusDiv.innerHTML = `
                        <div class="success">
                            <p>✅ Conexión exitosa</p>
                            <p><strong>Host:</strong> ${data.host}</p>
                            <p><strong>Base de datos:</strong> ${data.database}</p>
                            <p><strong>Tablas encontradas:</strong> ${data.tables.join(', ')}</p>
                        </div>
                    `;
                } else {
                    statusDiv.innerHTML = `
                        <div class="error">
                            <p>❌ Error de conexión: ${data.message}</p>
                        </div>
                    `;
                }
            } catch (error) {
                statusDiv.innerHTML = `
                    <div class="error">
                        <p>❌ Error al verificar base de datos: ${error.message}</p>
                    </div>
                `;
            }
        }

        // Verificar API
        async function checkAPI() {
            const statusDiv = document.getElementById('api-status');
            try {
                const response = await fetch('./api/preinscripciones_no_email.php', {
                    method: 'OPTIONS'
                });
                
                statusDiv.innerHTML = `
                    <div class="success">
                        <p>✅ API accesible</p>
                        <p><strong>Status:</strong> ${response.status}</p>
                        <p><strong>Headers:</strong> ${response.headers.get('content-type')}</p>
                    </div>
                `;
            } catch (error) {
                statusDiv.innerHTML = `
                    <div class="error">
                        <p>❌ Error al acceder a la API: ${error.message}</p>
                    </div>
                `;
            }
        }

        // Verificar archivos
        async function checkFiles() {
            const statusDiv = document.getElementById('files-status');
            const criticalFiles = [
                'config/database.php',
                'includes/functions.php',
                'api/preinscripciones.php',
                'api/preinscripciones_no_email.php'
            ];
            
            let html = '';
            for (const file of criticalFiles) {
                try {
                    const response = await fetch(file);
                    if (response.ok) {
                        html += `<p>✅ ${file} - Accesible</p>`;
                    } else {
                        html += `<p>❌ ${file} - Error ${response.status}</p>`;
                    }
                } catch (error) {
                    html += `<p>❌ ${file} - ${error.message}</p>`;
                }
            }
            
            statusDiv.innerHTML = html;
        }

        // Verificar permisos
        async function checkPermissions() {
            const statusDiv = document.getElementById('permissions-status');
            try {
                const response = await fetch('./api/test_permissions.php');
                const data = await response.json();
                
                let html = '';
                if (data.uploads_writable) {
                    html += '<p>✅ Directorio uploads es escribible</p>';
                } else {
                    html += '<p>❌ Directorio uploads no es escribible</p>';
                }
                
                if (data.logs_writable) {
                    html += '<p>✅ Logs son escribibles</p>';
                } else {
                    html += '<p>❌ Logs no son escribibles</p>';
                }
                
                statusDiv.innerHTML = html;
            } catch (error) {
                statusDiv.innerHTML = `<p>❌ Error verificando permisos: ${error.message}</p>`;
            }
        }

        // Cargar logs
        async function loadLogs() {
            const logsDiv = document.getElementById('logs-content');
            try {
                const response = await fetch('./api/get_logs.php');
                const data = await response.json();
                
                if (data.success) {
                    logsDiv.innerHTML = `<div class="log">${data.logs}</div>`;
                } else {
                    logsDiv.innerHTML = `<p>No se pudieron cargar los logs: ${data.message}</p>`;
                }
            } catch (error) {
                logsDiv.innerHTML = `<p>Error cargando logs: ${error.message}</p>`;
            }
        }

        // Probar API
        async function testAPI() {
            const formData = new FormData();
            formData.append('nombre_estudiante', 'Test Estudiante');
            formData.append('documento_estudiante', '12345678');
            formData.append('colegio_id', '1');
            formData.append('grado', '5');
            formData.append('nombre_acudiente', 'Test Acudiente');
            formData.append('telefono_acudiente', '3001234567');
            formData.append('email_acudiente', 'test@example.com');
            formData.append('direccion', 'Test Dirección');
            
            try {
                const response = await fetch('./api/preinscripciones_no_email.php', {
                    method: 'POST',
                    body: formData
                });
                
                const data = await response.json();
                alert(`API Test: ${data.success ? 'Éxito' : 'Error'} - ${data.message}`);
            } catch (error) {
                alert(`Error en test API: ${error.message}`);
            }
        }

        // Crear datos de prueba
        async function createTestData() {
            try {
                const response = await fetch('./api/create_test_data.php');
                const data = await response.json();
                alert(`Datos de prueba: ${data.message}`);
                location.reload();
            } catch (error) {
                alert(`Error creando datos de prueba: ${error.message}`);
            }
        }

        // Probar flujo completo
        async function testFullFlow() {
            window.open('./test_api_simple.php', '_blank');
        }

        // Limpiar logs
        async function clearLogs() {
            try {
                const response = await fetch('./api/clear_logs.php');
                const data = await response.json();
                alert(`Logs: ${data.message}`);
                loadLogs();
            } catch (error) {
                alert(`Error limpiando logs: ${error.message}`);
            }
        }

        // Ejecutar todas las verificaciones al cargar
        document.addEventListener('DOMContentLoaded', function() {
            checkDatabase();
            checkAPI();
            checkFiles();
            checkPermissions();
            loadLogs();
        });
    </script>
</body>
</html>
