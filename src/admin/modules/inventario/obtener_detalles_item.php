<?php
session_start();
require_once '../../../../config/conexion.php';

header('Content-Type: application/json');

try {
    // Validar ID
    if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
        echo json_encode(['error' => 'ID inválido']);
        exit;
    }
    
    $id_item = intval($_GET['id']);
    
    $sql = "SELECT * FROM inventario WHERE id_item = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id_item);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $item = $result->fetch_assoc();
        echo json_encode($item);
    } else {
        echo json_encode(['error' => 'Item no encontrado']);
    }
    
    $stmt->close();
    
} catch (Exception $e) {
    echo json_encode(['error' => 'Error al obtener detalles: ' . $e->getMessage()]);
}

$conn->close();
?>