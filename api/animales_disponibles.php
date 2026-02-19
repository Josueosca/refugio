<?php
// api/animales_disponibles.php
header('Content-Type: application/json; charset=utf-8');

$root_path = __DIR__ . '/..';
$conexion_path = $root_path . '/config/conexion.php';

if (!file_exists($conexion_path)) {
    echo json_encode(['error' => "Archivo de conexión no encontrado: $conexion_path"]);
    exit;
}

require_once $conexion_path;

// Obtener parámetros
$especie = isset($_GET['especie']) ? trim($_GET['especie']) : 'todos';
$estado = isset($_GET['estado']) ? trim($_GET['estado']) : '';

// Normalizar posibles valores mal escritos
if ($estado === 'adoctable') {
    $estado = 'adoptable';
}

try {
    $sql = "SELECT a.id_animal, a.nombre, a.especie, a.raza, a.edad_meses, a.peso, a.estado_salud, a.estado,
                   (SELECT foto_url FROM animal_fotos WHERE id_animal = a.id_animal AND es_principal = 1 LIMIT 1) as foto_principal
            FROM animales a
            WHERE 1=1";

    $params = [];
    $types = '';

    if (!empty($especie) && $especie !== 'todos') {
        $sql .= " AND a.especie = ?";
        $params[] = $especie;
        $types .= 's';
    }

    if (!empty($estado)) {
        $sql .= " AND a.estado = ?";
        $params[] = $estado;
        $types .= 's';
    }

    $sql .= " ORDER BY a.fecha_creacion DESC";

    $stmt = $mysqli->prepare($sql);
    if ($stmt === false) {
        throw new Exception('Error en preparación de consulta: ' . $mysqli->error);
    }

    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }

    $stmt->execute();
    $result = $stmt->get_result();

    $animales = [];
    while ($row = $result->fetch_assoc()) {
        $filename = $row['foto_principal'];
        $public_url = '/proyecto-refugio/public/images/default-animal.jpg';

        if (!empty($filename)) {
            // Rutas candidatas en el servidor (filesystem)
            $candidates = [
                __DIR__ . '/../src/admin/uploads/animales/' . $filename,
                __DIR__ . '/../src/admin/uploads/animales/' . $filename,
                __DIR__ . '/../uploads/animales/' . $filename,
                __DIR__ . '/../public/uploads/mascotas/' . $filename,
                __DIR__ . '/../src/user/assets/uploads/perfil/images/' . $filename,
            ];

            foreach ($candidates as $path) {
                if (file_exists($path)) {
                    // Convertir path a URL pública relativa al proyecto
                    $rel = str_replace(str_replace('\\','/', $_SERVER['DOCUMENT_ROOT']), '', str_replace('\\','/', $path));
                    $public_url = $rel;
                    break;
                }
            }

            // Si no se encontró en disco, asumir que el campo contiene ruta relativa
            if ($public_url === '/proyecto-refugio/public/images/default-animal.jpg') {
                // intentar usar la ruta directametne como filename dentro de src/admin/uploads
                $public_url = '/proyecto-refugio/src/admin/uploads/animales/' . $filename;
            }
        }

        $row['foto'] = $public_url;
        unset($row['foto_principal']);
        $animales[] = $row;
    }

    echo json_encode(['animales' => $animales]);
    $stmt->close();
} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}

?>
