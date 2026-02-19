<?php
session_start();

$root_path = dirname(__DIR__, 4); // C:\xampp\htdocs\proyecto-refugio
$conexion_path = $root_path . '/config/conexion.php';

header('Content-Type: application/json');

// Incluir conexión
if (file_exists($conexion_path)) {
    require_once $conexion_path;
} else {
    echo json_encode(['success' => false, 'message' => "Archivo de conexión no encontrado: $conexion_path"]);
    exit;
}

if (!isset($mysqli) || $mysqli === null) {
    echo json_encode(['success' => false, 'message' => 'No se pudo establecer conexión con la base de datos']);
    exit;
}

// Leer body (JSON) o POST form
$input = file_get_contents('php://input');
$data = json_decode($input, true);

$id = 0;
if (is_array($data) && isset($data['id'])) {
    $id = (int)$data['id'];
} elseif (isset($_POST['id'])) {
    $id = (int)$_POST['id'];
}

if ($id <= 0) {
    echo json_encode(['success' => false, 'message' => 'ID de jornada inválido']);
    exit;
}

try {
    // Verificar existencia
    $stmt = $mysqli->prepare("SELECT COUNT(*) as total FROM jornadas WHERE id_jornada = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res->fetch_assoc();
    $stmt->close();

    if (!$row || $row['total'] == 0) {
        echo json_encode(['success' => false, 'message' => 'Jornada no encontrada']);
        exit;
    }

    // Ejecutar delete
    $stmt = $mysqli->prepare("DELETE FROM jornadas WHERE id_jornada = ?");
    $stmt->bind_param('i', $id);
    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Jornada eliminada correctamente']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Error al eliminar: ' . $stmt->error]);
    }
    $stmt->close();

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Excepción: ' . $e->getMessage()]);
}

?>