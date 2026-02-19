<?php
header('Content-Type: application/json');
session_start();

if (!isset($_SESSION['usuario_id'])) {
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

try {
    $stmt = $pdo->prepare("UPDATE notificaciones SET leido = 1 WHERE destino_usuario = ? AND leido = 0");
    $stmt->execute([$_SESSION['usuario_id']]);
    echo json_encode(['success' => true]);
} catch (PDOException $e) {
    error_log('mark_notifications_read error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error interno']);
}

?>
