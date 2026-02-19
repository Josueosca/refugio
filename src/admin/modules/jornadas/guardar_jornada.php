<?php
session_start();

$root_path = dirname(__DIR__, 4); // C:\xampp\htdocs\proyecto-refugio
$conexion_path = $root_path . '/config/conexion.php';

if (file_exists($conexion_path)) {
    require_once $conexion_path;
} else {
    die("Error: No se encontró el archivo de conexión");
}

header('Content-Type: application/json');

try {
    // Verificar si los datos POST están llegando
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception("Método no permitido");
    }
    
    // Depuración: Ver qué datos llegan
    error_log("Datos recibidos: " . print_r($_POST, true));
    
    // Obtener y validar datos
    $datos = [
        'tipo' => $_POST['tipo'] ?? '',
        'titulo' => $_POST['titulo'] ?? '',
        'descripcion' => $_POST['descripcion'] ?? '',
        'fecha' => $_POST['fecha'] ?? '',
        'hora_inicio' => $_POST['hora_inicio'] ?? '',
        'hora_fin' => $_POST['hora_fin'] ?? '',
        'ubicacion' => $_POST['ubicacion'] ?? '',
        'direccion' => $_POST['direccion'] ?? '',
        'capacidad_maxima' => $_POST['capacidad_maxima'] ?? 0,
        'veterinarios_asignados' => $_POST['veterinarios_asignados'] ?? ''
    ];
    
    // Validar datos requeridos
    $required = ['tipo', 'titulo', 'fecha', 'hora_inicio', 'hora_fin', 'ubicacion'];
    $errors = [];
    
    foreach ($required as $field) {
        if (empty($datos[$field])) {
            $errors[] = "El campo '$field' es requerido";
        }
    }
    
    if (!empty($errors)) {
        throw new Exception(implode(", ", $errors));
    }
    
    // Validar que la fecha sea futura
    $fecha_actual = date('Y-m-d');
    if ($datos['fecha'] < $fecha_actual) {
        throw new Exception("La fecha debe ser futura");
    }
    
    // Validar que hora fin sea mayor que hora inicio
    if ($datos['hora_fin'] <= $datos['hora_inicio']) {
        throw new Exception("La hora fin debe ser mayor a la hora inicio");
    }
    
    // Preparar la consulta SQL
    $sql = "INSERT INTO jornadas (
        tipo, 
        titulo, 
        descripcion, 
        fecha, 
        hora_inicio, 
        hora_fin,
        ubicacion, 
        direccion, 
        capacidad_maxima, 
        veterinarios_asignados, 
        estado,
        fecha_creacion
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'programada', NOW())";
    
    // Usar MySQLi (ya que está en tu conexion.php)
    if (!$mysqli) {
        throw new Exception("No hay conexión a la base de datos");
    }
    
    $stmt = $mysqli->prepare($sql);
    
    if (!$stmt) {
        throw new Exception("Error en la preparación de la consulta: " . $mysqli->error);
    }
    
    // Bind parameters
    // Tipos: 8 x strings, 1 x integer (capacidad_maxima), 1 x string
    $param_types = "ssssssssis"; // tipo, titulo, descripcion, fecha, hora_inicio, hora_fin, ubicacion, direccion, capacidad_maxima (i), veterinarios_asignados

    // Forzar tipo entero para capacidad
    $capacidad = (int) $datos['capacidad_maxima'];

    $bind_ok = $stmt->bind_param(
        $param_types,
        $datos['tipo'],
        $datos['titulo'],
        $datos['descripcion'],
        $datos['fecha'],
        $datos['hora_inicio'],
        $datos['hora_fin'],
        $datos['ubicacion'],
        $datos['direccion'],
        $capacidad,
        $datos['veterinarios_asignados']
    );

    if ($bind_ok === false) {
        throw new Exception('Error en bind_param: ' . $stmt->error);
    }

    // Ejecutar
    if ($stmt->execute()) {
        // Obtener id insertado desde la conexión mysqli
        $id_insertado = $mysqli->insert_id;
        
        // Verificar si realmente se insertó
        $sql_verificar = "SELECT COUNT(*) as total FROM jornadas WHERE id_jornada = ?";
        $stmt_verificar = $mysqli->prepare($sql_verificar);
        if (!$stmt_verificar) {
            throw new Exception('Error preparando verificación: ' . $mysqli->error);
        }
        $stmt_verificar->bind_param("i", $id_insertado);
        $stmt_verificar->execute();
        $resultado = $stmt_verificar->get_result();
        $fila = $resultado ? $resultado->fetch_assoc() : null;

        if ($fila && $fila['total'] > 0) {
            echo json_encode([
                'success' => true,
                'message' => 'Jornada guardada exitosamente',
                'id' => $id_insertado,
                'data' => $datos
            ]);
        } else {
            throw new Exception("La jornada no se pudo insertar en la base de datos");
        }
        $stmt_verificar->close();
    } else {
        throw new Exception("Error al ejecutar la consulta: " . $stmt->error);
    }
    
    $stmt->close();
    
} catch (Exception $e) {
    error_log("Error en guardar_jornada.php: " . $e->getMessage());
    
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}
?>