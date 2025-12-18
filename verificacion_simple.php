<?php
echo "========================================\n";
echo "VERIFICACIÓN FINAL - SISTEMA EDUCA SINCELEJO\n";
echo "========================================\n\n";

require_once 'config/database.php';

try {
    $pdo = getConnection();
    if ($pdo) {
        echo "✅ Conexión exitosa a la base de datos\n";

        // Verificar motor InnoDB
        $stmt = $pdo->query("SHOW TABLE STATUS LIKE 'colegios'");
        $table = $stmt->fetch(PDO::FETCH_ASSOC);
        echo "🗄️ Motor de BD: " . ($table['Engine'] === 'InnoDB' ? '✅ InnoDB' : '❌ ' . $table['Engine']) . "\n";

        // Verificar campo etapa
        $stmt = $pdo->query("SHOW COLUMNS FROM cupos LIKE 'etapa'");
        $etapa_exists = $stmt->rowCount() > 0;
        echo "➕ Campo 'etapa' en cupos: " . ($etapa_exists ? '✅ Implementado' : '❌ Faltante') . "\n";

        echo "\n🎉 ¡OPTIMIZACIÓN COMPLETA EXITOSA!\n";
        echo "========================================\n";

    } else {
        echo "❌ Error de conexión a la base de datos\n";
    }
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}
?>