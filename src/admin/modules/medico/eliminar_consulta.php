<?php
session_start();
require_once '../../../../config/conexion.php';

header('Content-Type: application/json');

try {
    // Solo admin puede eliminar
    $ses_rol = $_SESSION['usuario_rol'] ?? $_SESSION['rol'] ?? '';
    if (!isset($_SESSION['usuario_id']) || $ses_rol !== 'admin') {
        echo json_encode(['success' => false, 'message' => 'Acceso denegado']);
        exit;
    }

    $data = json_decode(file_get_contents('php://input'), true);
    $id_consulta = isset($data['id']) ? intval($data['id']) : 0;
    
    if ($id_consulta <= 0) {
        echo json_encode(['success' => false, 'message' => 'ID inválido']);
        exit;
    }

    // Verificar que existe
    $sql_check = "SELECT id_consulta FROM historial_medico WHERE id_consulta = ?";
    $stmt_check = $conn->prepare($sql_check);
    $stmt_check->bind_param("i", $id_consulta);
    $stmt_check->execute();
    $result_check = $stmt_check->get_result();
    
    if ($result_check->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'La consulta no existe']);
        exit;
    }
    
    // Eliminar
    $sql = "DELETE FROM historial_medico WHERE id_consulta = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id_consulta);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Consulta eliminada correctamente']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Error al eliminar: ' . $stmt->error]);
    }
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}

$conn->close();
?>