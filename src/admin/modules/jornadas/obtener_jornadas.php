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

try {
    // Primero verificar la conexión
    if (!$mysqli) {
        throw new Exception("No hay conexión a la base de datos");
    }
    
    // Verificar si la tabla existe
    $check_table = $mysqli->query("SHOW TABLES LIKE 'jornadas'");
    if ($check_table->num_rows === 0) {
        echo json_encode([]);
        exit;
    }
    
    // Obtener filtros del POST
    $filtros = json_decode(file_get_contents('php://input'), true) ?: [];
    
    // Construir consulta base
    $sql = "SELECT * FROM jornadas WHERE 1=1";
    $params = [];
    $types = "";
    
    // Aplicar filtros
    if (!empty($filtros['estado']) && $filtros['estado'] !== 'todas') {
        $sql .= " AND estado = ?";
        $params[] = $filtros['estado'];
        $types .= "s";
    }

    if (!empty($filtros['busqueda'])) {
        $sql .= " AND (titulo LIKE ? OR ubicacion LIKE ? OR descripcion LIKE ?)";
        $busqueda = "%" . $filtros['busqueda'] . "%";
        $params[] = $busqueda;
        $params[] = $busqueda;
        $params[] = $busqueda;
        $types .= "sss";
    }

    // Filtrar por rango de fechas si se proporciona (desde/hasta esperando formato YYYY-MM-DD)
    if (!empty($filtros['desde'])) {
        $sql .= " AND fecha >= ?";
        $params[] = $filtros['desde'];
        $types .= "s";
    }
    if (!empty($filtros['hasta'])) {
        $sql .= " AND fecha <= ?";
        $params[] = $filtros['hasta'];
        $types .= "s";
    }
    
    // Ordenar por fecha más cercana primero
    $sql .= " ORDER BY fecha ASC, hora_inicio ASC";
    
    // Preparar y ejecutar consulta
    if (count($params) > 0) {
        $stmt = $mysqli->prepare($sql);
        if ($stmt) {
            $stmt->bind_param($types, ...$params);
            $stmt->execute();
            $result = $stmt->get_result();
        } else {
            throw new Exception("Error al preparar consulta: " . $mysqli->error);
        }
    } else {
        $result = $mysqli->query($sql);
    }
    
    $jornadas = [];
    if ($result) {
        // Si se proporcionó límite numérico en filtros, aplicarlo al array resultante
        $limit = isset($filtros['limit']) ? intval($filtros['limit']) : 0;
        $count = 0;
        while ($row = $result->fetch_assoc()) {
            $jornadas[] = $row;
            $count++;
            if ($limit > 0 && $count >= $limit) break;
        }
    }
    
    echo json_encode($jornadas);
    
} catch (Exception $e) {
    error_log("Error en obtener_jornadas.php: " . $e->getMessage());
    echo json_encode(['error' => $e->getMessage()]);
}
?>