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

    $id_consulta = isset($_GET['id']) ? intval($_GET['id']) : 0;
    
    if ($id_consulta <= 0) {
        echo json_encode(['error' => 'ID de consulta inválido']);
        exit;
    }

    $sql = "SELECT hm.*, a.nombre as nombre_animal, a.especie, a.raza, a.edad_meses AS edad
            FROM historial_medico hm
            LEFT JOIN animales a ON hm.id_animal = a.id_animal
            WHERE hm.id_consulta = ?";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id_consulta);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $consulta = $result->fetch_assoc();
        echo json_encode($consulta);
    } else {
        echo json_encode(['error' => 'Consulta no encontrada']);
    }
    
} catch (Exception $e) {
    echo json_encode(['error' => 'Error: ' . $e->getMessage()]);
}

$conn->close();
?>