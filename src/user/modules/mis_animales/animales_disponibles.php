<?php
// src/user/modules/mis_animales/animales_disponibles.php
header('Content-Type: application/json');

$root_path = dirname(__DIR__, 4); // C:\xampp\htdocs\proyecto-refugio
$conexion_path = $root_path . '/config/conexion.php';

// Recibe valores como 'perros','gatos','tortugas','otros' o 'todos'
// Incluir conexión
if (!file_exists($conexion_path)) {
    echo json_encode(['success' => false, 'message' => "Archivo de conexión no encontrado: $conexion_path", 'animales' => []]);
    exit;
}
require_once $conexion_path;

$especie = isset($_GET['especie']) ? $_GET['especie'] : 'todos';
$estado = isset($_GET['estado']) ? $_GET['estado'] : 'adoptable';

try {
    $sql = "SELECT 
                a.id_animal,
                a.nombre,
                a.especie,
                a.raza,
                a.edad_meses,
                a.peso,
                a.estado_salud,
                a.color,
                af.foto_url as foto
            FROM animales a
            LEFT JOIN animal_fotos af ON a.id_animal = af.id_animal AND af.es_principal = 1
            WHERE a.estado = ?";

    $params = [$estado];

    // Normalizar especies: recibir desde frontend 'perros','gatos','tortugas','otros'
    if ($especie !== 'todos') {
        if ($especie === 'perros' || $especie === 'perro') {
            $sql .= " AND a.especie = ?";
            $params[] = 'caninos';
        } elseif ($especie === 'gatos' || $especie === 'gato') {
            $sql .= " AND a.especie = ?";
            $params[] = 'felinos';
        } elseif ($especie === 'tortugas') {
            $sql .= " AND a.especie = ?";
            $params[] = 'tortugas';
        } elseif ($especie === 'otros') {
            // Excluir las especies conocidas
            $sql .= " AND (a.especie NOT IN ('caninos','felinos','tortugas'))";
        } else {
            // Si viene ya la especie en formato DB
            $sql .= " AND a.especie = ?";
            $params[] = $especie;
        }
    }
    
    $sql .= " ORDER BY a.fecha_creacion DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $animales = $stmt->fetchAll();
    
    $animales_formateados = [];
    foreach ($animales as $animal) {
        // Resolver ruta pública de la foto: las imágenes están en src/admin/uploads/animales/
        $foto_url = null;
        if (!empty($animal['foto'])) {
            $filename = $animal['foto'];
            $candidate = __DIR__ . '/../../../admin/uploads/animales/' . $filename; // desde src/user/modules -> ../.. -> src/admin/uploads
            if (file_exists($candidate)) {
                $foto_url = '/proyecto-refugio/src/admin/uploads/animales/' . $filename;
            } else {
                // Si no existe, usar carpeta pública por defecto
                $foto_url = '/proyecto-refugio/public/images/default-animal.jpg';
            }
        }

        $animales_formateados[] = [
            'id_animal' => $animal['id_animal'],
            'nombre' => $animal['nombre'],
            'especie' => $animal['especie'],
            'raza' => $animal['raza'] ?? 'Mestizo',
            'edad_meses' => $animal['edad_meses'],
            'peso' => $animal['peso'],
            'estado_salud' => $animal['estado_salud'],
            'color' => $animal['color'],
            'foto' => $foto_url
        ];
    }
    
    echo json_encode([
        'success' => true,
        'animales' => $animales_formateados,
        'total' => count($animales_formateados)
    ]);
    
} catch (PDOException $e) {
    error_log("Error en animales_disponibles.php: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error al cargar animales', 'animales' => []]);
}
?>