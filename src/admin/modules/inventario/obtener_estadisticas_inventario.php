<?php
session_start();
require_once '../../../../config/conexion.php';

header('Content-Type: application/json');

try {
    // Total items
    $sql_total = "SELECT COUNT(*) as total FROM inventario";
    $result_total = $conn->query($sql_total);
    $total = $result_total->fetch_assoc()['total'];
    
    // Bajo stock (cantidad <= mínimo pero > 0)
    $sql_bajo_stock = "SELECT COUNT(*) as bajo_stock FROM inventario 
                      WHERE cantidad_actual > 0 AND cantidad_actual <= cantidad_minima";
    $result_bajo_stock = $conn->query($sql_bajo_stock);
    $bajo_stock = $result_bajo_stock->fetch_assoc()['bajo_stock'];
    
    // Próximos a vencer (en los próximos 7 días)
    $sql_proximo_vencer = "SELECT COUNT(*) as proximo_vencer FROM inventario 
                          WHERE fecha_vencimiento IS NOT NULL 
                          AND fecha_vencimiento >= CURDATE() 
                          AND fecha_vencimiento <= DATE_ADD(CURDATE(), INTERVAL 7 DAY)";
    $result_proximo_vencer = $conn->query($sql_proximo_vencer);
    $proximo_vencer = $result_proximo_vencer->fetch_assoc()['proximo_vencer'];
    
    // Agotados
    $sql_agotados = "SELECT COUNT(*) as agotados FROM inventario 
                    WHERE cantidad_actual <= 0";
    $result_agotados = $conn->query($sql_agotados);
    $agotados = $result_agotados->fetch_assoc()['agotados'];
    
    echo json_encode([
        'total' => $total,
        'bajo_stock' => $bajo_stock,
        'proximo_vencer' => $proximo_vencer,
        'agotados' => $agotados
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'total' => 0,
        'bajo_stock' => 0,
        'proximo_vencer' => 0,
        'agotados' => 0,
        'error' => $e->getMessage()
    ]);
}

$conn->close();
?>