<?php
session_start();
require_once '../../../../config/conexion.php';

header('Content-Type: application/json');

try {
    // Verificar conexión
    if (!isset($conn) || $conn === null) {
        throw new Exception('No se pudo conectar a la base de datos. Verifique la configuración de `config/conexion.php`.');
    }
    // Obtener filtros
    $data = json_decode(file_get_contents('php://input'), true);
    $filtros = $data ?: [];
    
    // Construir consulta
    $sql = "SELECT * FROM inventario WHERE 1=1";
    $params = [];
    $types = "";
    
    // Filtro de búsqueda
    if (!empty($filtros['buscar'])) {
        $sql .= " AND (nombre LIKE ? OR descripcion LIKE ? OR proveedor LIKE ?)";
        $searchTerm = "%" . $filtros['buscar'] . "%";
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $types .= "sss";
    }
    
    // Filtro de tipo
    if (!empty($filtros['tipo'])) {
        $sql .= " AND tipo = ?";
        $params[] = $filtros['tipo'];
        $types .= "s";
    }
    
    // Filtro de estado
    if (!empty($filtros['estado'])) {
        switch($filtros['estado']) {
            case 'disponible':
                $sql .= " AND cantidad_actual > cantidad_minima AND cantidad_actual > 0";
                break;
            case 'agotado':
                $sql .= " AND cantidad_actual <= 0";
                break;
            case 'bajo_stock':
                $sql .= " AND cantidad_actual > 0 AND cantidad_actual <= cantidad_minima";
                break;
            case 'vencido':
                $sql .= " AND fecha_vencimiento IS NOT NULL AND fecha_vencimiento < CURDATE()";
                break;
        }
    }
    
    // Ordenar por fecha de registro (más recientes primero)
    $sql .= " ORDER BY fecha_registro DESC";
    
    // Preparar y ejecutar
    $stmt = $conn->prepare($sql);
    if ($stmt === false) {
        throw new Exception('Error preparando la consulta: ' . $conn->error);
    }

    if (!empty($params)) {
        if (!@$stmt->bind_param($types, ...$params)) {
            throw new Exception('Error bind_param: ' . $stmt->error);
        }
    }

    if (!$stmt->execute()) {
        throw new Exception('Error al ejecutar la consulta: ' . $stmt->error);
    }

    $result = $stmt->get_result();
    
    $inventario = [];
    while($row = $result->fetch_assoc()) {
        // Calcular estado basado en cantidad y fecha
        $hoy = new DateTime();
        $estado = 'disponible';
        
        if ($row['cantidad_actual'] <= 0) {
            $estado = 'agotado';
        } elseif ($row['fecha_vencimiento']) {
            $vencimiento = new DateTime($row['fecha_vencimiento']);
            if ($vencimiento < $hoy) {
                $estado = 'vencido';
            } elseif ($row['cantidad_actual'] <= $row['cantidad_minima']) {
                $estado = 'bajo_stock';
            }
        } elseif ($row['cantidad_actual'] <= $row['cantidad_minima']) {
            $estado = 'bajo_stock';
        }
        
        $row['estado_calculado'] = $estado;
        $inventario[] = $row;
    }
    
    echo json_encode($inventario);
    
} catch (Throwable $e) {
    // devolver mensaje claro para el frontend y registrar en log
    error_log('obtener_inventario.php error: ' . $e->getMessage());
    echo json_encode(['error' => 'Error al cargar el inventario: ' . $e->getMessage()]);
}

if (isset($conn) && $conn) {
    $conn->close();
}
?>