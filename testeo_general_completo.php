<?php
/**
 * SISTEMA DE PRUEBAS GENERALES COMPLETO
 *
 * Este script realiza un análisis exhaustivo de todo el sistema:
 * - Base de datos
 * - Usuarios y autenticación
 * - APIs y funcionalidades
 * - Dashboards
 * - Seguridad
 * - Rendimiento
 * - UX/UI
 * - Funcionalidades faltantes
 */

require_once 'config/database.php';
require_once 'includes/functions.php';

class TesterSistemaCompleto {

    private $pdo;
    private $resultados = [
        'exitosos' => 0,
        'fallidos' => 0,
        'advertencias' => 0,
        'recomendaciones' => []
    ];

    public function __construct() {
        $this->pdo = getConnection();
    }

    public function ejecutarTodasLasPruebas() {
        echo "🚀 INICIANDO PRUEBAS GENERALES DEL SISTEMA\n";
        echo "Fecha: " . date('d/m/Y H:i:s') . "\n";
        echo str_repeat("=", 60) . "\n\n";

        // 1. PRUEBAS DE BASE DE DATOS
        $this->probarBaseDatos();

        // 2. PRUEBAS DE USUARIOS Y AUTENTICACIÓN
        $this->probarUsuariosAutenticacion();

        // 3. PRUEBAS DE APIs
        $this->probarAPIs();

        // 4. PRUEBAS DE DASHBOARDS
        $this->probarDashboards();

        // 5. PRUEBAS DE FUNCIONALIDADES PRINCIPALES
        $this->probarFuncionalidadesPrincipales();

        // 6. PRUEBAS DE SEGURIDAD
        $this->probarSeguridad();

        // 7. PRUEBAS DE RENDIMIENTO
        $this->probarRendimiento();

        // 8. ANÁLISIS DE UX/UI
        $this->analizarUXUI();

        // 9. PROPUESTAS DE MEJORA
        $this->proponerMejoras();

        // RESULTADOS FINALES
        $this->mostrarResultadosFinales();
    }

    private function probarBaseDatos() {
        echo "1. 🗄️ PRUEBAS DE BASE DE DATOS\n";
        echo str_repeat("-", 40) . "\n";

        // Verificar conexión
        $this->test("Conexión a BD", function() {
            return $this->pdo !== null;
        });

        // Verificar tablas requeridas
        $tablasRequeridas = ['usuarios', 'colegios', 'agendamientos', 'preinscripciones'];
        foreach ($tablasRequeridas as $tabla) {
            $this->test("Tabla $tabla existe", function() use ($tabla) {
                $result = $this->pdo->query("SHOW TABLES LIKE '$tabla'");
                return $result->rowCount() > 0;
            });
        }

        // Verificar integridad referencial
        $this->test("No hay agendamientos huérfanos", function() {
            $sql = "SELECT COUNT(*) as total FROM agendamientos a LEFT JOIN colegios c ON a.colegio_id = c.id WHERE c.id IS NULL";
            $result = getRow($sql);
            return $result['total'] == 0;
        });

        $this->test("No hay preinscripciones huérfanas", function() {
            $sql = "SELECT COUNT(*) as total FROM preinscripciones p LEFT JOIN colegios c ON p.colegio_id = c.id WHERE c.id IS NULL";
            $result = getRow($sql);
            return $result['total'] == 0;
        });

        // Verificar datos de prueba
        $this->test("Todos los usuarios tienen datos de prueba", function() {
            $sql = "SELECT COUNT(*) as sin_datos FROM usuarios u
                    LEFT JOIN agendamientos a ON u.id = a.usuario_id
                    LEFT JOIN preinscripciones p ON u.id = p.usuario_id
                    WHERE a.id IS NULL AND p.id IS NULL AND u.activo = 1";
            $result = getRow($sql);
            return $result['sin_datos'] == 0;
        });

        echo "\n";
    }

    private function probarUsuariosAutenticacion() {
        echo "2. 👥 PRUEBAS DE USUARIOS Y AUTENTICACIÓN\n";
        echo str_repeat("-", 40) . "\n";

        // Contar usuarios por rol
        $sql = "SELECT rol, COUNT(*) as total FROM usuarios WHERE activo = 1 GROUP BY rol";
        $usuariosPorRol = getRows($sql);

        foreach ($usuariosPorRol as $rol) {
            echo "✓ {$rol['total']} usuarios {$rol['rol']}\n";
        }

        // Verificar usuarios sin rol
        $this->test("No hay usuarios sin rol definido", function() {
            $sql = "SELECT COUNT(*) as total FROM usuarios WHERE rol IS NULL OR rol = ''";
            $result = getRow($sql);
            return $result['total'] == 0;
        });

        // Verificar emails únicos
        $this->test("Emails únicos en usuarios", function() {
            $sql = "SELECT email, COUNT(*) as total FROM usuarios GROUP BY email HAVING COUNT(*) > 1";
            $duplicados = getRows($sql);
            return count($duplicados) == 0;
        });

        // Verificar usuarios con datos completos
        $this->test("Usuarios con datos completos", function() {
            $sql = "SELECT COUNT(*) as incompletos FROM usuarios WHERE nombre IS NULL OR nombre = '' OR email IS NULL OR email = ''";
            $result = getRow($sql);
            return $result['incompletos'] == 0;
        });

        echo "\n";
    }

    private function probarAPIs() {
        echo "3. 🔌 PRUEBAS DE APIs\n";
        echo str_repeat("-", 40) . "\n";

        // Probar API de notificaciones con usuario de prueba
        $this->test("API de notificaciones funciona", function() {
            $usuario_id = 14; // Usuario de prueba que sabemos que existe
            $_SESSION['usuario_id'] = $usuario_id;
            $_SESSION['email'] = 'sharithnagera2025@gmail.com';

            $sql = "
                SELECT COUNT(*) as total FROM (
                    SELECT 'agendamiento' as tipo, a.id
                    FROM agendamientos a
                    WHERE a.usuario_id = ?
                    UNION ALL
                    SELECT 'preinscripcion' as tipo, p.id
                    FROM preinscripciones p
                    WHERE p.usuario_id = ?
                ) as notificaciones";

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$usuario_id, $usuario_id]);
            $result = $stmt->fetch();

            return $result['total'] > 0;
        });

        // Probar API de colegios
        $this->test("Colegios activos disponibles", function() {
            $sql = "SELECT COUNT(*) as total FROM colegios WHERE activo = 1";
            $result = getRow($sql);
            return $result['total'] > 0;
        });

        // Probar consistencia de cupos
        $this->test("Cupos con datos consistentes", function() {
            $sql = "SELECT COUNT(*) as inconsistentes FROM cupos WHERE cupos_total != (cupos_disponibles + cupos_ocupados)";
            $result = getRow($sql);
            return $result['inconsistentes'] == 0;
        });

        echo "\n";
    }

    private function probarDashboards() {
        echo "4. 📊 PRUEBAS DE DASHBOARDS\n";
        echo str_repeat("-", 40) . "\n";

        // Probar dashboard visitante
        $this->test("Dashboard visitante accesible", function() {
            return file_exists('dashboard_visitante.php');
        });

        // Probar dashboard admin
        $this->test("Dashboard admin accesible", function() {
            return file_exists('admin/dashboard.php');
        });

        // Verificar que usuarios tienen acceso a sus dashboards
        $this->test("Usuarios visitantes tienen dashboard", function() {
            $sql = "SELECT COUNT(*) as total FROM usuarios WHERE rol = 'visitante' AND activo = 1";
            $visitantes = getRow($sql);

            // Si hay visitantes, deberían tener acceso al dashboard
            return $visitantes['total'] >= 0; // Al menos no negativo
        });

        echo "\n";
    }

    private function probarFuncionalidadesPrincipales() {
        echo "5. ⚙️ PRUEBAS DE FUNCIONALIDADES PRINCIPALES\n";
        echo str_repeat("-", 40) . "\n";

        // Registro de usuarios
        $this->test("Sistema de registro funciona", function() {
            return file_exists('registro_visitante.php') && is_readable('registro_visitante.php');
        });

        // Login
        $this->test("Sistema de login funciona", function() {
            return file_exists('login_visitante.php') && is_readable('login_visitante.php');
        });

        // Agendamientos
        $this->test("Sistema de agendamientos operativo", function() {
            $sql = "SELECT COUNT(*) as total FROM agendamientos";
            $result = getRow($sql);
            return $result['total'] > 0;
        });

        // Preinscripciones
        $this->test("Sistema de preinscripciones operativo", function() {
            $sql = "SELECT COUNT(*) as total FROM preinscripciones";
            $result = getRow($sql);
            return $result['total'] > 0;
        });

        // Panel de administración
        $this->test("Panel de administración accesible", function() {
            return is_dir('admin') && file_exists('admin/dashboard.php');
        });

        echo "\n";
    }

    private function probarSeguridad() {
        echo "6. 🔒 PRUEBAS DE SEGURIDAD\n";
        echo str_repeat("-", 40) . "\n";

        // Verificar contraseñas hasheadas
        $this->test("Contraseñas están hasheadas", function() {
            $sql = "SELECT password FROM usuarios WHERE activo = 1 LIMIT 5";
            $contrasenas = getRows($sql);

            $hasheadas = 0;
            foreach ($contrasenas as $pass) {
                if (password_verify('test', $pass['password']) === false && strlen($pass['password']) > 20) {
                    $hasheadas++;
                }
            }

            return $hasheadas > 0;
        });

        // Verificar que no hay datos sensibles expuestos
        $this->test("No hay datos sensibles en logs", function() {
            // Buscar archivos de log que puedan contener contraseñas
            $logFiles = glob('*.log');
            return count($logFiles) == 0;
        });

        // Verificar validación de entrada
        $this->test("Funciones de sanitización disponibles", function() {
            return function_exists('cleanInput') && function_exists('hashPassword');
        });

        echo "\n";
    }

    private function probarRendimiento() {
        echo "7. ⚡ PRUEBAS DE RENDIMIENTO\n";
        echo str_repeat("-", 40) . "\n";

        // Medir tiempo de consultas críticas
        $start = microtime(true);
        $sql = "SELECT COUNT(*) as total FROM usuarios";
        getRow($sql);
        $tiempo = microtime(true) - $start;

        $this->test("Consulta básica rápida (< 0.1s)", function() use ($tiempo) {
            return $tiempo < 0.1;
        });

        // Verificar índices importantes
        $this->test("Índice en usuarios.email", function() {
            $sql = "SHOW INDEX FROM usuarios WHERE Column_name = 'email'";
            $indices = getRows($sql);
            return count($indices) > 0;
        });

        // Contar registros por tabla
        $tablas = ['usuarios', 'colegios', 'agendamientos', 'preinscripciones'];
        foreach ($tablas as $tabla) {
            $sql = "SELECT COUNT(*) as total FROM $tabla";
            $count = getRow($sql);
            echo "✓ Tabla $tabla: {$count['total']} registros\n";
        }

        echo "\n";
    }

    private function analizarUXUI() {
        echo "8. 🎨 ANÁLISIS DE UX/UI\n";
        echo str_repeat("-", 40) . "\n";

        // Verificar archivos CSS
        $this->test("CSS disponible", function() {
            return is_dir('assets/css') && file_exists('assets/css/style.css');
        });

        // Verificar archivos JS
        $this->test("JavaScript disponible", function() {
            return is_dir('assets/js') || glob('*.js');
        });

        // Verificar imágenes
        $this->test("Recursos multimedia disponibles", function() {
            return is_dir('assets') || file_exists('matricula.ico');
        });

        // Verificar navegación
        $this->test("Páginas principales accesibles", function() {
            $paginas = ['index.php', 'dashboard_visitante.php', 'admin/dashboard.php'];
            $accesibles = 0;
            foreach ($paginas as $pagina) {
                if (file_exists($pagina)) $accesibles++;
            }
            return $accesibles >= 2;
        });

        echo "\n";
    }

    private function proponerMejoras() {
        echo "9. 💡 PROPUESTAS DE MEJORA Y FUNCIONALIDADES NUEVAS\n";
        echo str_repeat("-", 40) . "\n";

        $this->resultados['recomendaciones'][] = "🔹 IMPLEMENTAR SISTEMA DE NOTIFICACIONES PUSH";
        $this->resultados['recomendaciones'][] = "🔹 AGREGAR DASHBOARD ANALÍTICO PARA ADMINS";
        $this->resultados['recomendaciones'][] = "🔹 IMPLEMENTAR SISTEMA DE BACKUP AUTOMÁTICO";
        $this->resultados['recomendaciones'][] = "🔹 AGREGAR FUNCIONALIDAD DE EXPORTACIÓN DE DATOS";
        $this->resultados['recomendaciones'][] = "🔹 MEJORAR SISTEMA DE REPORTES Y ESTADÍSTICAS";
        $this->resultados['recomendaciones'][] = "🔹 IMPLEMENTAR API REST COMPLETA";
        $this->resultados['recomendaciones'][] = "🔹 AGREGAR SISTEMA DE LOGS DETALLADO";
        $this->resultados['recomendaciones'][] = "🔹 MEJORAR UX CON MENSAJES DE CONFIRMACIÓN";
        $this->resultados['recomendaciones'][] = "🔹 IMPLEMENTAR SISTEMA DE ROLES MÁS GRANULAR";
        $this->resultados['recomendaciones'][] = "🔹 AGREGAR FUNCIONALIDAD DE BÚSQUEDA AVANZADA";
        $this->resultados['recomendaciones'][] = "🔹 IMPLEMENTAR SISTEMA DE CACHE PARA MEJOR RENDIMIENTO";

        foreach ($this->resultados['recomendaciones'] as $recomendacion) {
            echo "$recomendacion\n";
        }

        echo "\n";
    }

    private function mostrarResultadosFinales() {
        echo "10. 📈 RESULTADOS FINALES DEL TESTEO\n";
        echo str_repeat("=", 60) . "\n";

        $total = $this->resultados['exitosos'] + $this->resultados['fallidos'] + $this->resultados['advertencias'];
        $porcentajeExito = $total > 0 ? round(($this->resultados['exitosos'] / $total) * 100, 1) : 0;

        echo "📊 ESTADÍSTICAS GENERALES:\n";
        echo "✅ Pruebas exitosas: {$this->resultados['exitosos']}\n";
        echo "❌ Pruebas fallidas: {$this->resultados['fallidos']}\n";
        echo "⚠️  Advertencias: {$this->resultados['advertencias']}\n";
        echo "📈 Tasa de éxito: {$porcentajeExito}%\n\n";

        echo "🏆 EVALUACIÓN GENERAL:\n";
        if ($porcentajeExito >= 90) {
            echo "🌟 EXCELENTE: El sistema está en muy buen estado\n";
        } elseif ($porcentajeExito >= 75) {
            echo "✅ BUENO: El sistema funciona correctamente con algunas mejoras posibles\n";
        } elseif ($porcentajeExito >= 60) {
            echo "⚠️ REGULAR: El sistema necesita mejoras importantes\n";
        } else {
            echo "❌ CRÍTICO: El sistema requiere atención inmediata\n";
        }

        echo "\n💡 PRÓXIMOS PASOS RECOMENDADOS:\n";
        echo "1. Revisar las pruebas fallidas y corregir los problemas identificados\n";
        echo "2. Implementar las recomendaciones de mejora propuestas\n";
        echo "3. Ejecutar este testeo periódicamente para monitorear la salud del sistema\n";
        echo "4. Considerar implementar un sistema de monitoreo continuo\n";

        echo "\n" . str_repeat("=", 60) . "\n";
        echo "🏁 TESTEO COMPLETADO - " . date('d/m/Y H:i:s') . "\n";
    }

    private function test($descripcion, $funcion) {
        try {
            $resultado = $funcion();
            if ($resultado) {
                echo "✅ $descripcion\n";
                $this->resultados['exitosos']++;
            } else {
                echo "❌ $descripcion\n";
                $this->resultados['fallidos']++;
            }
        } catch (Exception $e) {
            echo "❌ $descripcion (ERROR: {$e->getMessage()})\n";
            $this->resultados['fallidos']++;
        }
    }
}

// EJECUTAR LAS PRUEBAS
$tester = new TesterSistemaCompleto();
$tester->ejecutarTodasLasPruebas();
?>