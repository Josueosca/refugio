<?php
session_start();
require_once '../../../../config/conexion.php';

header('Content-Type: application/json');

try {
    // Construir consulta completa
    $sql = "SELECT 
                id_item,
                tipo,
                nombre,
                descripcion,
                cantidad_actual,
                cantidad_minima,
                unidad,
                proveedor,
                fecha_vencimiento,
                ubicacion,
                estado,
                DATE_FORMAT(fecha_registro, '%Y-%m-%d %H:%i') as fecha_registro,
                DATE_FORMAT(ultima_actualizacion, '%Y-%m-%d %H:%i') as ultima_actualizacion
            FROM inventario 
            WHERE 1=1";
    
    $params = [];
    $types = "";
    
    // Si hay filtros por POST
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $data = json_decode(file_get_contents('php://input'), true);
        $filtros = $data ?: [];
        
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
        if (!empty($filtros['tipo']) && $filtros['tipo'] !== 'todos') {
            $sql .= " AND tipo = ?";
            $params[] = $filtros['tipo'];
            $types .= "s";
        }
        
        // Nota: columna 'categoria_animal' no existe en la tabla; se omite filtro de categoría
        
        // Filtro de estado
        if (!empty($filtros['estado']) && $filtros['estado'] !== 'todos') {
            $hoy = date('Y-m-d');
            
            switch($filtros['estado']) {
                case 'disponible':
                    $sql .= " AND cantidad_actual > cantidad_minima 
                              AND cantidad_actual > 0 
                              AND (fecha_vencimiento IS NULL OR fecha_vencimiento > ?)";
                    $params[] = $hoy;
                    $types .= "s";
                    break;
                case 'agotado':
                    $sql .= " AND cantidad_actual <= 0";
                    break;
                case 'bajo_stock':
                    $sql .= " AND cantidad_actual > 0 
                              AND cantidad_actual <= cantidad_minima
                              AND (fecha_vencimiento IS NULL OR fecha_vencimiento > ?)";
                    $params[] = $hoy;
                    $types .= "s";
                    break;
                case 'vencido':
                    $sql .= " AND fecha_vencimiento IS NOT NULL 
                              AND fecha_vencimiento < ?";
                    $params[] = $hoy;
                    $types .= "s";
                    break;
            }
        }
    }
    
    // Ordenar por tipo y nombre
    $sql .= " ORDER BY tipo, nombre";
    
    // Preparar y ejecutar
    $stmt = $conn->prepare($sql);
    
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    
    $inventario = [];
    while($row = $result->fetch_assoc()) {
        // Calcular días hasta vencimiento
        $row['dias_vencimiento'] = 0;
        if ($row['fecha_vencimiento']) {
            $hoy = new DateTime();
            $vencimiento = new DateTime($row['fecha_vencimiento']);
            $interval = $hoy->diff($vencimiento);
            $row['dias_vencimiento'] = $interval->invert ? -$interval->days : $interval->days;
        }
        
        $inventario[] = $row;
    }
    
    echo json_encode($inventario);
    
} catch (Exception $e) {
    echo json_encode(['error' => 'Error al cargar el inventario: ' . $e->getMessage()]);
}

$conn->close();
?>