<?php
//session_start();
$root_path = dirname(__DIR__, 4); // C:\xampp\htdocs\proyecto-refugio
$conexion_path = $root_path . '/config/conexion.php';

header('Content-Type: application/json');

try {
    // Notificaciones de jornadas próximas (3 días antes)
    $sql = "
        SELECT 
            id_jornada,
            titulo,
            descripcion,
            fecha,
            hora_inicio,
            ubicacion,
            DATE_FORMAT(fecha, '%d/%m/%Y') as fecha_formateada
        FROM jornadas 
        WHERE 
            estado = 'programada' 
            AND fecha >= CURDATE()
            AND DATEDIFF(fecha, CURDATE()) <= 3
        ORDER BY fecha ASC
        LIMIT 5
    ";
    
    $result = $mysqli->query($sql);
    $notificaciones = [];
    
    while ($row = $result->fetch_assoc()) {
        $notificaciones[] = $row;
    }
    
    echo json_encode($notificaciones);
    
} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
?>