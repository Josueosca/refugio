
<?php
//session_start();

$root_path = dirname(__DIR__, 4); // C:\xampp\htdocs\proyecto-refugio
$conexion_path = $root_path . '/config/conexion.php';

header('Content-Type: application/json');

// Incluir archivo de conexión y validar
if (file_exists($conexion_path)) {
    require_once $conexion_path;
} else {
    echo json_encode(['error' => "Archivo de conexión no encontrado: $conexion_path"]);
    exit;
}

if (!isset($mysqli) || $mysqli === null) {
    echo json_encode(['error' => 'No se pudo establecer conexión con la base de datos']);
    exit;
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0; 

try {
    $stmt = $mysqli->prepare("
        SELECT * FROM jornadas WHERE id_jornada = ?
    ");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($jornada = $result->fetch_assoc()) {
        echo json_encode($jornada);
    } else {
        echo json_encode(['error' => 'Jornada no encontrada']);
    }
    
} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
?>
