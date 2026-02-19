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

$id = isset($_POST['id_denuncia']) ? intval($_POST['id_denuncia']) : 0;
$accion = $_POST['accion'] ?? ''; // valores esperados: asignada, en_camino, resuelta, rechazada, en_proceso

if (!$id || !$accion) {
    echo json_encode(['success' => false, 'message' => 'Parámetros inválidos']);
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT * FROM denuncias WHERE id_denuncia = ?");
    $stmt->execute([$id]);
    $den = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$den) {
        echo json_encode(['success' => false, 'message' => 'Denuncia no encontrada']);
        exit;
    }

    // Actualizar estado
    $allowed = ['asignada','en_camino','resuelta','rechazada','en_proceso'];
    if (!in_array($accion, $allowed)) {
        echo json_encode(['success' => false, 'message' => 'Acción no permitida']);
        exit;
    }

    $pdo->prepare("UPDATE denuncias SET estado = ? WHERE id_denuncia = ?")->execute([$accion, $id]);

    // Notificar al usuario reportante (si existe)
    try {
        $mensaje_usuario = "La denuncia {$den['codigo_seguimiento']} ha cambiado a estado: {$accion}.";
        $destino = $den['id_reportante'];
        if (!empty($destino)) {
            $ins = $pdo->prepare("INSERT INTO notificaciones (tipo, tipo_id, mensaje, destino_usuario, leido) VALUES ('denuncia', ?, ?, ?, 0)");
            $ins->execute([$id, $mensaje_usuario, $destino]);
        }
    } catch (Exception $e) {
        error_log('Error notificando usuario denuncia: ' . $e->getMessage());
    }

    echo json_encode(['success' => true, 'message' => 'Estado actualizado']);
} catch (Exception $e) {
    error_log('handle_denuncia error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error interno']);
}

?>
