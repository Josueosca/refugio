<?php
session_start();
require_once '../../../../config/conexion.php';

header('Content-Type: application/json');

try {
    // Estadísticas generales
    $stats = [];
    
    // Total items
    $sql_total = "SELECT COUNT(*) as total FROM inventario";
    $result_total = $conn->query($sql_total);
    $stats['total'] = $result_total->fetch_assoc()['total'];
    
    // Por tipo
    $sql_tipo = "SELECT tipo, COUNT(*) as cantidad FROM inventario GROUP BY tipo";
    $result_tipo = $conn->query($sql_tipo);
    $stats['por_tipo'] = [];
    while($row = $result_tipo->fetch_assoc()) {
        $stats['por_tipo'][$row['tipo']] = $row['cantidad'];
    }
    
    // Por categoría animal: omitido (columna no existe en el esquema actual)
    $stats['por_categoria'] = [];
    
    // Bajo stock (cantidad <= mínimo pero > 0)
    $sql_bajo_stock = "SELECT COUNT(*) as bajo_stock FROM inventario 
                      WHERE cantidad_actual > 0 AND cantidad_actual <= cantidad_minima";
    $result_bajo_stock = $conn->query($sql_bajo_stock);
    $stats['bajo_stock'] = $result_bajo_stock->fetch_assoc()['bajo_stock'];
    
    // Próximos a vencer (en los próximos 30 días)
    $sql_proximo_vencer = "SELECT COUNT(*) as proximo_vencer FROM inventario 
                          WHERE fecha_vencimiento IS NOT NULL 
                          AND fecha_vencimiento >= CURDATE() 
                          AND fecha_vencimiento <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)";
    $result_proximo_vencer = $conn->query($sql_proximo_vencer);
    $stats['proximo_vencer'] = $result_proximo_vencer->fetch_assoc()['proximo_vencer'];
    
    // Vencidos
    $sql_vencidos = "SELECT COUNT(*) as vencidos FROM inventario 
                    WHERE fecha_vencimiento IS NOT NULL 
                    AND fecha_vencimiento < CURDATE()";
    $result_vencidos = $conn->query($sql_vencidos);
    $stats['vencidos'] = $result_vencidos->fetch_assoc()['vencidos'];
    
    // Agotados
    $sql_agotados = "SELECT COUNT(*) as agotados FROM inventario 
                    WHERE cantidad_actual <= 0";
    $result_agotados = $conn->query($sql_agotados);
    $stats['agotados'] = $result_agotados->fetch_assoc()['agotados'];
    
    // (Se omite valor_total y sin_imagen porque las columnas precio_unitario/imagen_url no existen)
    $stats['valor_total'] = 0;
    $stats['sin_imagen'] = 0;
    
    echo json_encode($stats);
    
} catch (Exception $e) {
    echo json_encode([
        'error' => $e->getMessage(),
        'total' => 0,
        'bajo_stock' => 0,
        'proximo_vencer' => 0,
        'agotados' => 0,
        'vencidos' => 0
    ]);
}

$conn->close();
?>