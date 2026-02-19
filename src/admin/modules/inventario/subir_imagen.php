<?php
session_start();
require_once '../../../../config/conexion.php';

header('Content-Type: application/json');

try {
    // Validar sesión
    $ses_rol = $_SESSION['usuario_rol'] ?? $_SESSION['rol'] ?? '';
    if (!isset($_SESSION['usuario_id']) || $ses_rol !== 'admin') {
        echo json_encode(['success' => false, 'message' => 'Acceso denegado']);
        exit;
    }

    // Verificar si se subió una imagen
    if (!isset($_FILES['imagen']) || $_FILES['imagen']['error'] !== UPLOAD_ERR_OK) {
        echo json_encode(['success' => false, 'message' => 'No se recibió ninguna imagen']);
        exit;
    }

    $file = $_FILES['imagen'];
    
    // Configurar directorio de subida
    $uploadDir = dirname(__DIR__, 4) . '/public/img/inventario/';
    
    // Crear directorio si no existe
    if (!file_exists($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }
    
    // Validar tipo de archivo
    $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    if (!in_array($file['type'], $allowedTypes)) {
        echo json_encode(['success' => false, 'message' => 'Tipo de archivo no permitido. Use JPEG, PNG, GIF o WebP']);
        exit;
    }
    
    // Validar tamaño (max 5MB)
    $maxSize = 5 * 1024 * 1024; // 5MB
    if ($file['size'] > $maxSize) {
        echo json_encode(['success' => false, 'message' => 'La imagen es demasiado grande (máximo 5MB)']);
        exit;
    }
    
    // Generar nombre único
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $fileName = 'item_' . time() . '_' . uniqid() . '.' . $extension;
    $filePath = $uploadDir . $fileName;
    
    // Mover archivo
    if (move_uploaded_file($file['tmp_name'], $filePath)) {
        // Crear miniatura si es necesario
        crearMiniatura($filePath, $uploadDir . 'thumbs/' . $fileName, 150, 150);
        
        // URL para la base de datos
        $webUrl = '/proyecto-refugio/public/img/inventario/' . $fileName;
        
        echo json_encode([
            'success' => true,
            'message' => 'Imagen subida correctamente',
            'url' => $webUrl,
            'filename' => $fileName,
            'size' => $file['size'],
            'type' => $file['type']
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Error al mover el archivo']);
    }
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}

// Función para crear miniatura
function crearMiniatura($src, $dest, $width, $height) {
    if (!file_exists(dirname($dest))) {
        mkdir(dirname($dest), 0777, true);
    }
    
    $info = getimagesize($src);
    if (!$info) return false;
    
    list($origWidth, $origHeight, $type) = $info;
    
    switch ($type) {
        case IMAGETYPE_JPEG:
            $image = imagecreatefromjpeg($src);
            break;
        case IMAGETYPE_PNG:
            $image = imagecreatefrompng($src);
            break;
        case IMAGETYPE_GIF:
            $image = imagecreatefromgif($src);
            break;
        case IMAGETYPE_WEBP:
            $image = imagecreatefromwebp($src);
            break;
        default:
            return false;
    }
    
    // Calcular nuevas dimensiones manteniendo proporción
    $ratio = $origWidth / $origHeight;
    if ($width / $height > $ratio) {
        $width = $height * $ratio;
    } else {
        $height = $width / $ratio;
    }
    
    $thumb = imagecreatetruecolor($width, $height);
    
    // Preservar transparencia para PNG y GIF
    if ($type == IMAGETYPE_PNG || $type == IMAGETYPE_GIF) {
        imagecolortransparent($thumb, imagecolorallocatealpha($thumb, 0, 0, 0, 127));
        imagealphablending($thumb, false);
        imagesavealpha($thumb, true);
    }
    
    imagecopyresampled($thumb, $image, 0, 0, 0, 0, $width, $height, $origWidth, $origHeight);
    
    // Guardar miniatura
    switch ($type) {
        case IMAGETYPE_JPEG:
            imagejpeg($thumb, $dest, 85);
            break;
        case IMAGETYPE_PNG:
            imagepng($thumb, $dest, 8);
            break;
        case IMAGETYPE_GIF:
            imagegif($thumb, $dest);
            break;
        case IMAGETYPE_WEBP:
            imagewebp($thumb, $dest, 85);
            break;
    }
    
    imagedestroy($image);
    imagedestroy($thumb);
    
    return true;
}
?>