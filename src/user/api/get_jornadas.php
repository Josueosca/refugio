<?php
// API pública para usuarios: obtener jornadas programadas
header('Content-Type: application/json; charset=utf-8');
// Iniciar sesión si no existe (para comprobar permisos si se desea)
if (session_status() === PHP_SESSION_NONE) session_start();

$root = dirname(__DIR__, 3); // proyecto-refugio/src/user/api -> proyecto-refugio
$conexion = $root . '/config/conexion.php';
if (!file_exists($conexion)) {
    echo json_encode(['error' => 'Archivo de conexión no encontrado']);
    exit;
}
require_once $conexion;

if (!isset($mysqli) || $mysqli === null) {
    echo json_encode(['error' => 'No hay conexión a la base de datos']);
    exit;
}

try {
    // Verificar tabla
    $check = $mysqli->query("SHOW TABLES LIKE 'jornadas'");
    if (!$check || $check->num_rows === 0) {
        echo json_encode([]);
        exit;
    }

    $filtros = json_decode(file_get_contents('php://input'), true) ?: [];

    $sql = "SELECT id_jornada, tipo, titulo, descripcion, fecha, hora_inicio, hora_fin, ubicacion, direccion, estado, capacidad_maxima FROM jornadas WHERE 1=1";
    $params = [];
    $types = '';

    // Por defecto devolver sólo jornadas programadas (para usuarios)
    if (empty($filtros['estado'])) {
        $sql .= " AND estado = 'programada'";
    } elseif ($filtros['estado'] !== 'todas') {
        $sql .= " AND estado = ?";
        $params[] = $filtros['estado'];
        $types .= 's';
    }

    if (!empty($filtros['busqueda'])) {
        $sql .= " AND (titulo LIKE ? OR ubicacion LIKE ? OR descripcion LIKE ? )";
        $bus = '%' . $filtros['busqueda'] . '%';
        $params[] = $bus; $params[] = $bus; $params[] = $bus;
        $types .= 'sss';
    }

    $sql .= " ORDER BY fecha ASC, hora_inicio ASC";

    if (count($params) > 0) {
        $stmt = $mysqli->prepare($sql);
        if (!$stmt) throw new Exception('Error al preparar consulta: ' . $mysqli->error);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $res = $stmt->get_result();
    } else {
        $res = $mysqli->query($sql);
    }

    $out = [];
    while ($row = $res->fetch_assoc()) {
        $out[] = $row;
    }
    // Enviar conteo en header para depuración rápida
    header('X-Jornadas-Count: ' . count($out));
    echo json_encode($out);

} catch (Exception $e) {
    error_log('get_jornadas error: ' . $e->getMessage());
    echo json_encode(['error' => $e->getMessage()]);
}

?>
