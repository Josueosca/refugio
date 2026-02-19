<?php
// modules/animales/obtener_animal.php
session_start();
$root_path = dirname(__DIR__, 4); // C:\xampp\htdocs\proyecto-refugio
$conexion_path = $root_path . '/config/conexion.php';

header('Content-Type: application/json');

// Incluir conexión
if (!file_exists($conexion_path)) {
    echo json_encode(['error' => "Archivo de conexión no encontrado: $conexion_path"]);
    exit();
}
require_once $conexion_path;

if (!isset($mysqli) || $mysqli === null) {
    echo json_encode(['error' => 'No hay conexión a la base de datos']);
    exit();
}

if (!isset($_GET['id'])) {
    echo json_encode(['error' => 'ID no proporcionado']);
    exit();
}

$id = intval($_GET['id']);

try {
    $sql = "SELECT * FROM animales WHERE id_animal = ?";
    $stmt = $mysqli->prepare($sql);
    if (!$stmt) {
        throw new Exception('Error preparando consulta: ' . $mysqli->error);
    }
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($animal = $result->fetch_assoc()) {
        echo json_encode($animal);
    } else {
        echo json_encode(['error' => 'Animal no encontrado']);
    }
    
    $stmt->close();
} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}