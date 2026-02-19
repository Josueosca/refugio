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

    // Consultas hoy
    $sql_hoy = "SELECT COUNT(*) as total FROM historial_medico WHERE DATE(fecha_consulta) = CURDATE()";
    $result_hoy = $conn->query($sql_hoy);
    $consultas_hoy = $result_hoy->fetch_assoc()['total'];
    
    // Tratamientos activos
    $sql_tratamiento = "SELECT COUNT(DISTINCT id_animal) as total FROM historial_medico 
                       WHERE estado_salud = 'en_tratamiento' 
                       AND ((proxima_cita IS NULL AND proximo_control IS NULL) OR (COALESCE(proximo_control, proxima_cita) >= CURDATE()))";
    $result_tratamiento = $conn->query($sql_tratamiento);
    $tratamientos_activos = $result_tratamiento->fetch_assoc()['total'];
    
    // Vacunas pendientes (asumiendo que hay una columna para tipo de consulta)
    $sql_vacunas = "SELECT COUNT(*) as total FROM historial_medico 
                   WHERE (diagnostico LIKE '%vacuna%' OR tratamiento LIKE '%vacuna%')
                   AND (COALESCE(proximo_control, proxima_cita) IS NOT NULL AND COALESCE(proximo_control, proxima_cita) >= CURDATE())";
    $result_vacunas = $conn->query($sql_vacunas);
    $vacunas_pendientes = $result_vacunas->fetch_assoc()['total'];
    
    // Animales sanos
    $sql_sanos = "SELECT COUNT(*) as total FROM animales WHERE estado_salud = 'sano' AND (estado = 'activo' OR estado = 'disponible')";
    $result_sanos = $conn->query($sql_sanos);
    $animales_sanos = $result_sanos->fetch_assoc()['total'];
    
    echo json_encode([
        'consultas_hoy' => $consultas_hoy,
        'tratamientos_activos' => $tratamientos_activos,
        'vacunas_pendientes' => $vacunas_pendientes,
        'animales_sanos' => $animales_sanos
    ]);
    
} catch (Exception $e) {
    echo json_encode(['error' => 'Error: ' . $e->getMessage()]);
}

$conn->close();
?>