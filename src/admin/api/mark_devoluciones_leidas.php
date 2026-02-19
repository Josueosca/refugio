<?php
header('Content-Type: application/json');
session_start();

// Verificar sesión y rol (compatibilidad con distintas claves de sesión)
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

try {
    // Si se envía 'id' como POST, marcar sólo esa notificación y devolver redirect
    $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
    if ($id > 0) {
        // Obtener notificación
        $s = $pdo->prepare("SELECT * FROM notificaciones WHERE id_notificacion = ? AND destino_usuario = 'admin'");
        $s->execute([$id]);
        $n = $s->fetch();
        if (!$n) {
            echo json_encode(['success' => false, 'message' => 'Notificación no encontrada']);
            exit;
        }
        // Marcar como leída
        $u = $pdo->prepare("UPDATE notificaciones SET leido = 1 WHERE id_notificacion = ?");
        $u->execute([$id]);

        // Determinar URL de destino según tipo
        $redirect = '/proyecto-refugio/src/admin/index.php';
        if (!empty($n['tipo'])) {
            switch ($n['tipo']) {
                case 'adopcion':
                    $redirect = '/proyecto-refugio/src/admin/modules/adopciones/adopciones.php';
                    if (!empty($n['tipo_id'])) $redirect .= '?id=' . intval($n['tipo_id']);
                    break;
                case 'jornada':
                    $redirect = '/proyecto-refugio/src/admin/modules/jornadas/jornadas.php';
                    break;
                case 'devolucion':
                    $redirect = '/proyecto-refugio/src/admin/modules/adopciones/adopciones.php';
                    break;
                default:
                    $redirect = '/proyecto-refugio/src/admin/index.php';
            }
        }

        echo json_encode(['success' => true, 'redirect' => $redirect]);
        exit;
    }

    // Si no se pasó id, marcar todas las devoluciones y notificaciones como leídas
    $pdo->beginTransaction();
    $stmt = $pdo->prepare("UPDATE historial_devoluciones SET leido = 1 WHERE leido = 0");
    $stmt->execute();
    // Marcar notificaciones admin como leídas
    $stmt2 = $pdo->prepare("UPDATE notificaciones SET leido = 1 WHERE destino_usuario = 'admin' AND leido = 0");
    $stmt2->execute();
    $pdo->commit();
    echo json_encode(['success' => true]);
} catch (PDOException $e) {
    // Si la columna no existe, devolver éxito para evitar bloquear UI
    error_log('mark_devoluciones_leidas error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error al marcar']);
}

?>
