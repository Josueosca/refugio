<?php
// modules/animales/eliminar_animal.php
session_start();
$root_path = dirname(__DIR__, 4); // C:\xampp\htdocs\proyecto-refugio
$conexion_path = $root_path . '/config/conexion.php';

if (!isset($_GET['id'])) {
    header('Location: animales.php');
    exit();
}

$id = intval($_GET['id']);

try {
    // Verificar estado actual: si está adoptado, no permitir eliminar
    $check_sql = "SELECT estado FROM animales WHERE id_animal = ? LIMIT 1";
    $check_stmt = $mysqli->prepare($check_sql);
    if (!$check_stmt) { throw new Exception('Error preparando verificación: ' . $mysqli->error); }
    $check_stmt->bind_param('i', $id);
    $check_stmt->execute();
    $check_res = $check_stmt->get_result();
    $current = $check_res->fetch_assoc();
    $check_stmt->close();
    if ($current && $current['estado'] === 'adoptado') {
        header('Location: animales.php?error=' . urlencode('No se puede eliminar un animal adoptado'));
        exit();
    }

    // Primero eliminar las fotos físicas
    $sql_fotos = "SELECT foto_url FROM animal_fotos WHERE id_animal = ?";
    $stmt_fotos = $mysqli->prepare($sql_fotos);
    $stmt_fotos->bind_param("i", $id);
    $stmt_fotos->execute();
    $result_fotos = $stmt_fotos->get_result();
    
    $upload_dir = '../../uploads/animales/';
    while ($foto = $result_fotos->fetch_assoc()) {
        $ruta_foto = $upload_dir . $foto['foto_url'];
        if (file_exists($ruta_foto)) {
            unlink($ruta_foto);
        }
    }
    $stmt_fotos->close();
    
    // Eliminar de la base de datos (las fotos se eliminan por CASCADE)
    $sql = "DELETE FROM animales WHERE id_animal = ?";
    $stmt = $mysqli->prepare($sql);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();
    
    header('Location: animales.php?mensaje=' . urlencode('Animal eliminado correctamente'));
    
} catch (Exception $e) {
    header('Location: animales.php?error=' . urlencode('Error al eliminar: ' . $e->getMessage()));
}
exit();