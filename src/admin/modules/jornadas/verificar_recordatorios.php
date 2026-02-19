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
    // Verificar si la tabla jornadas existe
    $sql = "SHOW TABLES LIKE 'jornadas'";
    $result = $mysqli->query($sql);
    
    if ($result->num_rows > 0) {
        echo json_encode([
            'existe_tabla' => true,
            'mensaje' => 'La tabla jornadas existe'
        ]);
    } else {
        // Crear la tabla si no existe
        $sql_crear = "
            CREATE TABLE IF NOT EXISTS jornadas (
                id_jornada INT AUTO_INCREMENT PRIMARY KEY,
                tipo ENUM('esterilizacion', 'vacunacion', 'desparasitacion', 'consulta') DEFAULT 'esterilizacion',
                titulo VARCHAR(200),
                descripcion TEXT,
                fecha DATE,
                hora_inicio TIME,
                hora_fin TIME,
                ubicacion VARCHAR(255),
                direccion TEXT,
                capacidad_maxima INT DEFAULT 0,
                veterinarios_asignados TEXT,
                estado ENUM('programada', 'en_curso', 'completada', 'cancelada') DEFAULT 'programada',
                fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;
        ";
        
        if ($mysqli->query($sql_crear)) {
            echo json_encode([
                'existe_tabla' => false,
                'creada' => true,
                'mensaje' => 'Tabla jornadas creada exitosamente'
            ]);
        } else {
            echo json_encode([
                'existe_tabla' => false,
                'creada' => false,
                'error' => $mysqli->error
            ]);
        }
    }
    
} catch (Exception $e) {
    echo json_encode([
        'error' => $e->getMessage()
    ]);
}
?>