<?php
session_start();
require_once '../../../../config/conexion.php';

header('Content-Type: application/json');

try {
    // Validar sesión
    $ses_rol = $_SESSION['usuario_rol'] ?? $_SESSION['rol'] ?? '';
    // Sólo administradores pueden usar este endpoint
    $roles_permitidos = ['admin'];

    if (!isset($_SESSION['usuario_id']) || !in_array($ses_rol, $roles_permitidos)) {
        echo json_encode(['error' => 'Acceso denegado']);
        exit;
    }

    // Permitir filtro opcional por estado de salud (ej: en_tratamiento)
    $filtroEstado = $_GET['estado'] ?? $_POST['estado'] ?? null;

    // Construir WHERE según filtro
    if ($filtroEstado === 'en_tratamiento') {
        // Algunos registros usan la columna `estado` con valor 'tratamiento',
        // y otros usan `estado_salud` con 'en_tratamiento' o 'tratamiento'.
        $where = "(estado = 'tratamiento' OR estado_salud = 'en_tratamiento' OR estado_salud = 'tratamiento')";
    } else {
        // Query base: sólo animales activos/disponibles
        $where = "(estado = 'activo' OR estado = 'disponible')";
    }

        $sql = "SELECT id_animal, nombre, especie, raza, edad_meses AS edad, peso, estado_salud
            FROM animales
            WHERE $where
            ORDER BY nombre";
    
    $result = $conn->query($sql);
    
    $animales = [];
    if ($result) {
        while($row = $result->fetch_assoc()) {
            $animales[] = $row;
        }
    }
    
    echo json_encode($animales);
    
} catch (Exception $e) {
    echo json_encode(['error' => 'Error: ' . $e->getMessage()]);
}

$conn->close();
?>