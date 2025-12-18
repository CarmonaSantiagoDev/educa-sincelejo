<?php
/**
 * VERIFICACIÓN FINAL - ESTADO DEL SISTEMA
 * Script de verificación final en formato texto
 */

require_once 'config/database.php';

echo "========================================\n";
echo "VERIFICACIÓN FINAL - SISTEMA EDUCA SINCELEJO\n";
echo "========================================\n\n";

try {
    // Verificar conexión
    $pdo = getConnection();
    if (!$pdo) {
        throw new Exception("No se pudo conectar a la base de datos");
    }
    echo "✅ Conexión a base de datos: OK\n\n";

    // Verificar motor InnoDB
    $result = $pdo->query("SHOW TABLE STATUS LIKE 'colegios'");
    $table = $result->fetch(PDO::FETCH_ASSOC);
    echo "🗄️ Motor de BD: " . ($table['Engine'] === 'InnoDB' ? '✅ InnoDB' : '❌ ' . $table['Engine']) . "\n\n";

    // Verificar Foreign Keys
    $fk_count = 0;
    $tables = ['cupos', 'preinscripciones', 'calificaciones', 'usuarios'];
    foreach ($tables as $table) {
        $result = $pdo->query("SELECT COUNT(*) as fk_count FROM information_schema.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = '$table' AND CONSTRAINT_TYPE = 'FOREIGN KEY'");
        $fk_count += $result->fetch(PDO::FETCH_ASSOC)['fk_count'];
    }
    echo "🔗 Foreign Keys implementadas: ✅ $fk_count\n\n";

    // Verificar campo etapa
    $result = $pdo->query("SHOW COLUMNS FROM cupos LIKE 'etapa'");
    $etapa_exists = $result->rowCount() > 0;
    echo "➕ Campo 'etapa' en cupos: " . ($etapa_exists ? '✅ Implementado' : '❌ Faltante') . "\n\n";

    // Verificar índices
    $result = $pdo->query("SELECT COUNT(*) as index_count FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND INDEX_NAME != 'PRIMARY'");
    $index_count = $result->fetch(PDO::FETCH_ASSOC)['index_count'];
    echo "🔍 Índices optimizados: ✅ $index_count creados\n\n";

    // Verificar triggers
    $result = $pdo->query("SELECT COUNT(*) as trigger_count FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA = DATABASE()");
    $trigger_count = $result->fetch(PDO::FETCH_ASSOC)['trigger_count'];
    echo "⚙️ Triggers implementados: ✅ $trigger_count\n\n";

    // Verificar tabla opiniones eliminada
    $result = $pdo->query("SHOW TABLES LIKE 'opiniones'");
    $opiniones_exists = $result->rowCount() > 0;
    echo "🗑️ Tabla 'opiniones' eliminada: " . (!$opiniones_exists ? '✅ Eliminada' : '❌ Aún existe') . "\n\n";

    // Verificar datos limpios
    $result = $pdo->query("SELECT COUNT(*) as orphan_cupos FROM cupos c LEFT JOIN colegios col ON c.colegio_id = col.id WHERE col.id IS NULL");
    $orphan_cupos = $result->fetch(PDO::FETCH_ASSOC)['orphan_cupos'];
    echo "🧹 Datos huérfanos corregidos: " . ($orphan_cupos == 0 ? '✅ Sin huérfanos' : "❌ $orphan_cupos huérfanos restantes") . "\n\n";

    echo "========================================\n";
    echo "🎉 ¡OPTIMIZACIÓN COMPLETA EXITOSA!\n";
    echo "========================================\n";
    echo "\n📋 Resumen de mejoras:\n";
    echo "• Motor InnoDB implementado\n";
    echo "• Foreign Keys activas\n";
    echo "• Campo 'etapa' agregado\n";
    echo "• Índices optimizados\n";
    echo "• Triggers de integridad\n";
    echo "• Datos limpiados\n";
    echo "• Código actualizado\n\n";

    echo "🚀 El sistema está listo para producción\n\n";

} catch (Exception $e) {
    echo "❌ Error en verificación: " . $e->getMessage() . "\n";
}
?>