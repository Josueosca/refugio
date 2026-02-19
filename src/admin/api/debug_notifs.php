<?php
// debug_notifs.php - script de diagnóstico para listar notificaciones (local)
header('Content-Type: application/json');
session_start();

// Requiere sesión admin para evitar exponer datos accidentalmente
if (!isset($_SESSION['usuario_id']) || ($_SESSION['usuario_rol'] ?? '') !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'No autorizado - inicia sesión como admin']);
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
    echo json_encode(['success' => false, 'message' => 'Error de conexión PDO']);
    exit;
}

try {
    $s = $pdo->prepare("SELECT * FROM notificaciones ORDER BY fecha DESC LIMIT 50");
    $s->execute();
    $rows = $s->fetchAll();
    echo json_encode(['success' => true, 'count' => count($rows), 'rows' => $rows]);
} catch (Exception $e) {
    error_log('debug_notifs error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error al leer notificaciones', 'error' => $e->getMessage()]);
}

?>
