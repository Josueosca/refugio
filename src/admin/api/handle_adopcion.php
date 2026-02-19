<?php
header('Content-Type: application/json');
session_start();

if (!isset($_SESSION['usuario_id']) || (($_SESSION['usuario_rol'] ?? $_SESSION['rol'] ?? '') !== 'admin')) {
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit;
}

$rootPath = dirname(__DIR__, 3);
$conexionPath = $rootPath . '/config/conexion.php';
if (!file_exists($conexionPath)) {
    echo json_encode(['success' => false, 'message' => 'Archivo de conexión no encontrado']);
    exit;
}
require_once $conexionPath;

if ($pdo === null) {
    echo json_encode(['success' => false, 'message' => 'Error de conexión']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Método no permitido']);
    exit;
}

$id_adopcion = isset($_POST['id_adopcion']) ? intval($_POST['id_adopcion']) : 0;
$accion = $_POST['accion'] ?? ''; // 'aprobar' o 'rechazar'
$razon = isset($_POST['razon']) ? trim($_POST['razon']) : '';

if (!$id_adopcion || !in_array($accion, ['aprobar','rechazar'])) {
    echo json_encode(['success' => false, 'message' => 'Parámetros inválidos']);
    exit;
}

try {
    // Obtener adopción
    $stmt = $pdo->prepare("SELECT * FROM adopciones WHERE id_adopcion = ?");
    $stmt->execute([$id_adopcion]);
    $ad = $stmt->fetch();
    if (!$ad) {
        echo json_encode(['success' => false, 'message' => 'Adopción no encontrada']);
        exit;
    }

    if ($accion === 'aprobar') {
        $pdo->prepare("UPDATE adopciones SET estado = 'aprobada', fecha_aprobacion = NOW() WHERE id_adopcion = ?")->execute([$id_adopcion]);
        // Marcar animal adoptado
        $pdo->prepare("UPDATE animales SET estado = 'adoptado' WHERE id_animal = ?")->execute([$ad['id_animal']]);
        // Notificar al usuario
        $mensaje = "Tu solicitud de adopción (ID: $id_adopcion) ha sido aprobada.";
        $ins = $pdo->prepare("INSERT INTO notificaciones (tipo, tipo_id, mensaje, destino_usuario, leido) VALUES ('adopcion', ?, ?, ?, 0)");
        $ins->execute([$id_adopcion, $mensaje, $ad['id_adoptante']]);
        echo json_encode(['success'=>true,'message'=>'Adopción aprobada']);
        exit;
    } else {
        // Añadir motivo en observaciones (si hay) y marcar rechazada
        if ($razon !== '') {
            $pdo->prepare("UPDATE adopciones SET estado = 'rechazada', observaciones = CONCAT(IFNULL(observaciones,''), '\nRECHAZO: ', ?) WHERE id_adopcion = ?")->execute([$razon, $id_adopcion]);
        } else {
            $pdo->prepare("UPDATE adopciones SET estado = 'rechazada' WHERE id_adopcion = ?")->execute([$id_adopcion]);
        }
        // Devolver animal a adoptable (si aplica)
        $pdo->prepare("UPDATE animales SET estado = 'adoptable' WHERE id_animal = ?")->execute([$ad['id_animal']]);
        // Notificar al usuario
        $mensaje = "Tu solicitud de adopción (ID: $id_adopcion) ha sido rechazada." . ($razon ? " Motivo: $razon" : '');
        $ins = $pdo->prepare("INSERT INTO notificaciones (tipo, tipo_id, mensaje, destino_usuario, leido) VALUES ('adopcion', ?, ?, ?, 0)");
        $ins->execute([$id_adopcion, $mensaje, $ad['id_adoptante']]);
        echo json_encode(['success'=>true,'message'=>'Adopción rechazada']);
        exit;
    }

} catch (PDOException $e) {
    error_log('handle_adopcion error: ' . $e->getMessage());
    echo json_encode(['success'=>false,'message'=>'Error interno']);
}

?>
