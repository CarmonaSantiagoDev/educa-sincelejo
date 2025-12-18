<?php
require_once 'config/database.php';
$pdo = getConnection();

echo "=== VERIFICACIÓN DE USUARIOS SANTIAGO Y YULISA ===\n\n";

// Buscar usuario Santiago
echo "BUSCANDO USUARIO SANTIAGO:\n";
$stmt = $pdo->prepare('SELECT id, username, nombre, email, rol, activo FROM usuarios WHERE nombre LIKE ? OR username LIKE ? OR email LIKE ?');
$stmt->execute(['%Santiago%', '%Santiago%', '%Santiago%']);
$santiagos = $stmt->fetchAll();

if (count($santiagos) > 0) {
    foreach($santiagos as $u) {
        echo "✓ ENCONTRADO - ID: {$u['id']}, Username: {$u['username']}, Nombre: {$u['nombre']}, Email: {$u['email']}, Rol: {$u['rol']}, Activo: {$u['activo']}\n";

        // Verificar agendamientos
        $stmt2 = $pdo->prepare('SELECT COUNT(*) as total FROM agendamientos WHERE usuario_id = ?');
        $stmt2->execute([$u['id']]);
        $ag = $stmt2->fetch();
        echo "  → Agendamientos: {$ag['total']}\n";

        // Verificar preinscripciones
        $stmt2 = $pdo->prepare('SELECT COUNT(*) as total FROM preinscripciones WHERE usuario_id = ?');
        $stmt2->execute([$u['id']]);
        $pre = $stmt2->fetch();
        echo "  → Preinscripciones: {$pre['total']}\n\n";
    }
} else {
    echo "❌ No se encontró usuario Santiago\n\n";
}

// Buscar usuario Yulisa
echo "BUSCANDO USUARIO YULISA:\n";
$stmt = $pdo->prepare('SELECT id, username, nombre, email, rol, activo FROM usuarios WHERE nombre LIKE ? OR username LIKE ? OR email LIKE ?');
$stmt->execute(['%Yulisa%', '%Yulisa%', '%Yulisa%']);
$yulisas = $stmt->fetchAll();

if (count($yulisas) > 0) {
    foreach($yulisas as $u) {
        echo "✓ ENCONTRADO - ID: {$u['id']}, Username: {$u['username']}, Nombre: {$u['nombre']}, Email: {$u['email']}, Rol: {$u['rol']}, Activo: {$u['activo']}\n";

        // Verificar agendamientos
        $stmt2 = $pdo->prepare('SELECT COUNT(*) as total FROM agendamientos WHERE usuario_id = ?');
        $stmt2->execute([$u['id']]);
        $ag = $stmt2->fetch();
        echo "  → Agendamientos: {$ag['total']}\n";

        // Verificar preinscripciones
        $stmt2 = $pdo->prepare('SELECT COUNT(*) as total FROM preinscripciones WHERE usuario_id = ?');
        $stmt2->execute([$u['id']]);
        $pre = $stmt2->fetch();
        echo "  → Preinscripciones: {$pre['total']}\n\n";
    }
} else {
    echo "❌ No se encontró usuario Yulisa\n\n";
}

// Verificar si hay registros sin usuario_id asignado
echo "VERIFICANDO REGISTROS SIN USUARIO_ID:\n";
$stmt = $pdo->query('SELECT COUNT(*) as ag_sin_usuario FROM agendamientos WHERE usuario_id IS NULL');
$ag_sin = $stmt->fetch();
echo "Agendamientos sin usuario_id: {$ag_sin['ag_sin_usuario']}\n";

$stmt = $pdo->query('SELECT COUNT(*) as pre_sin_usuario FROM preinscripciones WHERE usuario_id IS NULL');
$pre_sin = $stmt->fetch();
echo "Preinscripciones sin usuario_id: {$pre_sin['pre_sin_usuario']}\n\n";

// Mostrar algunos registros recientes sin usuario_id
if ($ag_sin['ag_sin_usuario'] > 0) {
    echo "ÚLTIMOS AGENDAMIENTOS SIN USUARIO_ID:\n";
    $stmt = $pdo->query('SELECT id, email_acudiente, fecha_solicitud FROM agendamientos WHERE usuario_id IS NULL ORDER BY fecha_solicitud DESC LIMIT 3');
    while ($row = $stmt->fetch()) {
        echo "ID: {$row['id']}, Email: {$row['email_acudiente']}, Fecha: {$row['fecha_solicitud']}\n";
    }
    echo "\n";
}

if ($pre_sin['pre_sin_usuario'] > 0) {
    echo "ÚLTIMAS PREINSCRIPCIONES SIN USUARIO_ID:\n";
    $stmt = $pdo->query('SELECT id, email_acudiente, fecha_solicitud FROM preinscripciones WHERE usuario_id IS NULL ORDER BY fecha_solicitud DESC LIMIT 3');
    while ($row = $stmt->fetch()) {
        echo "ID: {$row['id']}, Email: {$row['email_acudiente']}, Fecha: {$row['fecha_solicitud']}\n";
    }
    echo "\n";
}
?>