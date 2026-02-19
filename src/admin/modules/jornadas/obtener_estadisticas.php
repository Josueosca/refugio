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
    $estadisticas = [
        'total_jornadas' => 0,
        'programadas' => 0,
        'animales_atendidos' => 0,
        'proxima_fecha' => '--'
    ];
    
    // Verificar si la tabla existe
    $check_table = $mysqli->query("SHOW TABLES LIKE 'jornadas'");
    if ($check_table->num_rows === 0) {
        echo json_encode($estadisticas);
        exit;
    }
    
    // Total de jornadas
    $result = $mysqli->query("SELECT COUNT(*) as total FROM jornadas");
    if ($result && $row = $result->fetch_assoc()) {
        $estadisticas['total_jornadas'] = (int)$row['total'];
    }
    
    // Jornadas programadas
    $result = $mysqli->query("SELECT COUNT(*) as total FROM jornadas WHERE estado = 'programada'");
    if ($result && $row = $result->fetch_assoc()) {
        $estadisticas['programadas'] = (int)$row['total'];
    }
    
    // Próxima jornada
    $result = $mysqli->query("
        SELECT fecha, titulo 
        FROM jornadas 
        WHERE fecha >= CURDATE() AND estado = 'programada' 
        ORDER BY fecha ASC 
        LIMIT 1
    ");
    
    if ($result && $row = $result->fetch_assoc()) {
        $estadisticas['proxima_fecha'] = date('d/m/Y', strtotime($row['fecha'])) . ' - ' . $row['titulo'];
    }
    
    echo json_encode($estadisticas);
    
} catch (Exception $e) {
    error_log("Error en obtener_estadisticas.php: " . $e->getMessage());
    echo json_encode(['error' => $e->getMessage()]);
}
?>