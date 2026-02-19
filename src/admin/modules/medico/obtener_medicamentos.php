<?php
session_start();
require_once '../../../../config/conexion.php';

header('Content-Type: application/json');

try {
    // Validar sesión
    $ses_rol = $_SESSION['usuario_rol'] ?? $_SESSION['rol'] ?? '';
    $roles_permitidos = ['admin', 'veterinario'];
    
    if (!isset($_SESSION['usuario_id']) || !in_array($ses_rol, $roles_permitidos)) {
        echo json_encode(['error' => 'Acceso denegado']);
        exit;
    }

    $sql = "SELECT id_item, nombre, descripcion, cantidad_actual, cantidad_minima, unidad
            FROM inventario 
            WHERE tipo = 'medicamento' AND estado != 'vencido'
            ORDER BY nombre";
    
    $result = $conn->query($sql);
    
    $medicamentos = [];
    if ($result) {
        while($row = $result->fetch_assoc()) {
            $medicamentos[] = $row;
        }
    }
    
    echo json_encode($medicamentos);
    
} catch (Exception $e) {
    echo json_encode(['error' => 'Error: ' . $e->getMessage()]);
}

$conn->close();
?>