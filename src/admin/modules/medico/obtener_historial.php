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

    // Obtener filtros
    $data = json_decode(file_get_contents('php://input'), true);
    $buscar = $data['buscar'] ?? '';
    $estado = $data['estado'] ?? '';
    $fecha = $data['fecha'] ?? '';

    // Construir consulta SQL con filtros
    $sql = "SELECT hm.*, a.nombre as nombre_animal, a.raza, a.especie
            FROM historial_medico hm
            LEFT JOIN animales a ON hm.id_animal = a.id_animal
            WHERE 1=1";
    
    $params = [];
    $types = '';
    
    if ($buscar) {
        $sql .= " AND (a.nombre LIKE ? OR hm.veterinario LIKE ?)";
        $params[] = "%$buscar%";
        $params[] = "%$buscar%";
        $types .= 'ss';
    }
    
    if ($estado) {
        $sql .= " AND hm.estado_salud = ?";
        $params[] = $estado;
        $types .= 's';
    }
    
    if ($fecha) {
        $hoy = date('Y-m-d');
        switch($fecha) {
            case 'hoy':
                $sql .= " AND DATE(hm.fecha_consulta) = CURDATE()";
                break;
            case 'semana':
                $sql .= " AND YEARWEEK(hm.fecha_consulta, 1) = YEARWEEK(CURDATE(), 1)";
                break;
            case 'mes':
                $sql .= " AND MONTH(hm.fecha_consulta) = MONTH(CURDATE()) AND YEAR(hm.fecha_consulta) = YEAR(CURDATE())";
                break;
        }
    }
    
    $sql .= " ORDER BY hm.fecha_consulta DESC LIMIT 100";
    
    if ($params) {
        $stmt = $conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();
    } else {
        $result = $conn->query($sql);
    }
    
    $historial = [];
    if ($result) {
        while($row = $result->fetch_assoc()) {
            $historial[] = $row;
        }
    }
    
    echo json_encode($historial);
    
} catch (Exception $e) {
    echo json_encode(['error' => 'Error: ' . $e->getMessage()]);
}

$conn->close();
?>